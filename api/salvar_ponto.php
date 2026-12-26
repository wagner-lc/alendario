
<?php

require_once __DIR__ . '/inicializar.php';

$dados = receberJSON();

$data = $dados['date'] ?? '';
$acao = $dados['acao'] ?? '';

if (!validarData($data) || !in_array($acao, ['entrada', 'saida'], true)) {
    responder([
        'sucesso' => false,
        'mensagem' => 'Dados do ponto inválidos.'
    ], 400);
}

// =========================================================
// HORA ATUAL DO SERVIDOR EM UTC
// =========================================================

$agora = new DateTimeImmutable('now', new DateTimeZone('UTC'));

$horario = $agora->format('Y-m-d H:i:s');

// =========================================================
// CRIAR O DIA SE AINDA NÃO EXISTIR
// =========================================================

$sql = "
    INSERT IGNORE INTO dias (
        usuario_id,
        data,
        tipo
    )
    VALUES (
        :usuario_id,
        :data,
        'Trabalho'
    )
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':usuario_id' => $usuarioId,
    ':data' => $data
]);

// =========================================================
// VALIDAR REGISTRO
// =========================================================

$sql = "
    SELECT tipo, entrada_real, saida_real
    FROM dias
    WHERE usuario_id = :usuario_id
      AND data = :data
    LIMIT 1
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':usuario_id' => $usuarioId,
    ':data' => $data
]);

$dia = $stmt->fetch();

if (!$dia || $dia['tipo'] !== 'Trabalho') {
    responder([
        'sucesso' => false,
        'mensagem' => 'Este dia não está marcado como trabalho.'
    ], 400);
}

// =========================================================
// REGISTRAR ENTRADA
// =========================================================

if ($acao === 'entrada') {

    if ($dia['entrada_real'] !== null) {
        responder([
            'sucesso' => false,
            'mensagem' => 'A entrada já foi registrada.'
        ], 409);
    }

    $sql = "
        UPDATE dias
        SET entrada_real = :horario
        WHERE usuario_id = :usuario_id
          AND data = :data
          AND entrada_real IS NULL
    ";

} else {

    // =====================================================
    // REGISTRAR SAÍDA
    // =====================================================

    if ($dia['entrada_real'] === null) {
        responder([
            'sucesso' => false,
            'mensagem' => 'Registre a entrada antes da saída.'
        ], 400);
    }

    if ($dia['saida_real'] !== null) {
        responder([
            'sucesso' => false,
            'mensagem' => 'A saída já foi registrada.'
        ], 409);
    }

    $sql = "
        UPDATE dias
        SET saida_real = :horario
        WHERE usuario_id = :usuario_id
          AND data = :data
          AND entrada_real IS NOT NULL
          AND saida_real IS NULL
    ";

}

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':horario' => $horario,
    ':usuario_id' => $usuarioId,
    ':data' => $data
]);

if ($stmt->rowCount() !== 1) {
    responder([
        'sucesso' => false,
        'mensagem' => 'Não foi possível registrar o ponto.'
    ], 409);
}

responder([
    'sucesso' => true,
    'mensagem' => $acao === 'entrada'
        ? 'Entrada registrada com sucesso!'
        : 'Saída registrada com sucesso!'
]);
