<?php

require_once __DIR__ . '/inicializar.php';

$dados = receberJSON();
$data = $dados['date'] ?? '';
$acao = $dados['acao'] ?? '';
$hora = $dados['hora'] ?? '';
$fuso = $dados['timezone'] ?? '';

if (!validarData($data) || !in_array($acao, ['entrada', 'saida'], true)
    || !is_string($hora) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $hora)
    || !is_string($fuso) || !in_array($fuso, DateTimeZone::listIdentifiers(), true)) {
    responder(['sucesso' => false, 'mensagem' => 'Dados do horário inválidos.'], 400);
}

try {
    $utc = new DateTimeZone('UTC');
    $local = new DateTimeZone($fuso);
    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        'SELECT entrada_real, saida_real FROM dias
         WHERE usuario_id = :usuario_id AND data = :data FOR UPDATE'
    );
    $stmt->execute([':usuario_id' => $usuarioId, ':data' => $data]);
    $dia = $stmt->fetch();
    $campo = $acao === 'entrada' ? 'entrada_real' : 'saida_real';

    if (!$dia || !$dia[$campo]) {
        $pdo->rollBack();
        responder(['sucesso' => false, 'mensagem' => 'Registro de ponto não encontrado.'], 404);
    }

    // Mantém a data local do registro, inclusive em jornadas que passam da meia-noite.
    $anterior = (new DateTimeImmutable($dia[$campo], $utc))->setTimezone($local);
    $diaLocal = $anterior->format('Y-m-d');
    $novo = DateTimeImmutable::createFromFormat('!Y-m-d H:i', "$diaLocal $hora", $local);
    if (!$novo || $novo->format('Y-m-d H:i') !== "$diaLocal $hora") {
        $pdo->rollBack();
        responder(['sucesso' => false, 'mensagem' => 'Horário local inválido.'], 400);
    }
    $valor = $novo->setTimezone($utc)->format('Y-m-d H:i:s');
    $entrada = $acao === 'entrada' ? $valor : $dia['entrada_real'];
    $saida = $acao === 'saida' ? $valor : $dia['saida_real'];
    if ($entrada && $saida && $saida <= $entrada) {
        $pdo->rollBack();
        responder(['sucesso' => false, 'mensagem' => 'A saída deve ser posterior à entrada.'], 400);
    }

    $stmt = $pdo->prepare("UPDATE dias SET $campo = :horario WHERE usuario_id = :usuario_id AND data = :data");
    $stmt->execute([':horario' => $valor, ':usuario_id' => $usuarioId, ':data' => $data]);
    $pdo->commit();
    $iso = static function ($valor) use ($utc) {
        return $valor ? (new DateTimeImmutable($valor, $utc))->format('Y-m-d\TH:i:s\Z') : null;
    };
    responder(['sucesso' => true, 'punchIn' => $iso($entrada), 'punchOut' => $iso($saida)]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    responder(['sucesso' => false, 'mensagem' => 'Não foi possível editar o horário.'], 500);
}
