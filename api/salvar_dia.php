
<?php

require_once __DIR__ . '/inicializar.php';

$dados = receberJSON();

// =========================================================
// DADOS
// =========================================================

$data = $dados['date'] ?? '';
$tipo = $dados['type'] ?? '';

$entrada = $dados['plannedIn'] ?? '09:00';
$saida = $dados['plannedOut'] ?? '17:30';
$pausa = filter_var(
    $dados['breakMinutes'] ?? 30,
    FILTER_VALIDATE_INT
);

$observacoes = trim($dados['note'] ?? '');

if (!validarData($data) || !tipoPermitido($tipo)) {

    responder([
        'sucesso' => false,
        'mensagem' => 'Data ou tipo inválido.'
    ], 400);

}

if (
    !is_string($entrada) ||
    !is_string($saida) ||
    !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $entrada) ||
    !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $saida)
) {

    responder([
        'sucesso' => false,
        'mensagem' => 'Horário inválido.'
    ], 400);

}

if ($pausa === false || $pausa < 0 || $pausa > 1440) {

    responder([
        'sucesso' => false,
        'mensagem' => 'Intervalo inválido.'
    ], 400);

}

if (!is_string($observacoes) || strlen($observacoes) > 5000) {

    responder([
        'sucesso' => false,
        'mensagem' => 'Observação inválida ou muito longa.'
    ], 400);

}

// =========================================================
// PRESERVAR PONTOS EXISTENTES
// =========================================================

try {

    $pdo->beginTransaction();

    $sqlAtual = "
        SELECT entrada_real, saida_real
        FROM dias
        WHERE usuario_id = :usuario_id
          AND data = :data
        LIMIT 1
        FOR UPDATE
    ";

    $stmtAtual = $pdo->prepare($sqlAtual);

    $stmtAtual->execute([
        ':usuario_id' => $usuarioId,
        ':data' => $data
    ]);

    $atual = $stmtAtual->fetch();

    $punchIn = $atual['entrada_real'] ?? null;
    $punchOut = $atual['saida_real'] ?? null;

    // Não permite transformar em ausência um dia com ponto.
    if (
        $tipo !== 'Trabalho' &&
        ($punchIn !== null || $punchOut !== null)
    ) {

        $pdo->rollBack();

        $entradaFormatada = formatarHorarioLisboa($punchIn);
        $saidaFormatada = formatarHorarioLisboa($punchOut);

        $detalhes = [];

        if ($entradaFormatada) {
            $detalhes[] = 'Entrada: ' . $entradaFormatada;
        }

        if ($saidaFormatada) {
            $detalhes[] = 'Saída: ' . $saidaFormatada;
        }

        responder([
            'sucesso' => false,
            'mensagem' => 'Esta data já possui registro de trabalho. A alteração não foi aplicada.',
            'detalhes' => $detalhes
        ], 409);

    }

    // =====================================================
    // GRAVAÇÃO
    // =====================================================

    $sql = "
        INSERT INTO dias (
            usuario_id,
            data,
            tipo,
            entrada_prevista,
            saida_prevista,
            pausa_minutos,
            observacoes,
            entrada_real,
            saida_real
        )
        VALUES (
            :usuario_id,
            :data,
            :tipo,
            :entrada,
            :saida,
            :pausa,
            :observacoes,
            :punch_in,
            :punch_out
        )
        ON DUPLICATE KEY UPDATE
            tipo = VALUES(tipo),
            entrada_prevista = VALUES(entrada_prevista),
            saida_prevista = VALUES(saida_prevista),
            pausa_minutos = VALUES(pausa_minutos),
            observacoes = VALUES(observacoes)
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':usuario_id' => $usuarioId,
        ':data' => $data,
        ':tipo' => $tipo,
        ':entrada' => $entrada . ':00',
        ':saida' => $saida . ':00',
        ':pausa' => $pausa,
        ':observacoes' => $observacoes !== '' ? $observacoes : null,
        ':punch_in' => $punchIn,
        ':punch_out' => $punchOut
    ]);

    $pdo->commit();

    responder([
        'sucesso' => true,
        'mensagem' => 'Dia salvo com sucesso.'
    ]);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    responder([
        'sucesso' => false,
        'mensagem' => 'Não foi possível salvar o dia.'
    ], 500);

}
