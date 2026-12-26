
<?php

require_once __DIR__ . '/inicializar.php';

$dados = receberJSON();

$inicio = $dados['inicio'] ?? '';
$fim = $dados['fim'] ?? '';
$tipo = $dados['tipo'] ?? '';
$diasSemana = $dados['diasSemana'] ?? [];

if (
    !validarData($inicio) ||
    !validarData($fim) ||
    $fim < $inicio ||
    !tipoPermitido($tipo) ||
    $tipo === 'Trabalho' ||
    !is_array($diasSemana) ||
    empty($diasSemana)
) {

    responder([
        'sucesso' => false,
        'mensagem' => 'Dados da recorrência inválidos.'
    ], 400);

}

// =========================================================
// VALIDAR DIAS DA SEMANA
// =========================================================

// Não converter antes de validar.
// Isso evita que valores inválidos sejam transformados em 0.

foreach ($diasSemana as $dia) {

    if (
        !is_int($dia) ||
        $dia < 0 ||
        $dia > 6
    ) {

        responder([
            'sucesso' => false,
            'mensagem' => 'Dia da semana inválido.'
        ], 400);

    }

}

$diasSemana = array_values(array_unique($diasSemana));

// =========================================================
// PREPARAR GRAVAÇÃO
// =========================================================

$sqlAtual = "
    SELECT entrada_real, saida_real
    FROM dias
    WHERE usuario_id = :usuario_id
      AND data = :data
    LIMIT 1
    FOR UPDATE
";

$stmtAtual = $pdo->prepare($sqlAtual);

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
        '09:00:00',
        '17:30:00',
        30,
        NULL,
        NULL,
        NULL
    )
    ON DUPLICATE KEY UPDATE
        tipo = VALUES(tipo)
";

$stmt = $pdo->prepare($sql);

$inicioData = new DateTimeImmutable($inicio);
$fimData = new DateTimeImmutable($fim);

$periodo = new DatePeriod(
    $inicioData,
    new DateInterval('P1D'),
    $fimData->modify('+1 day')
);

$quantidade = 0;
$ignorados = [];

$pdo->beginTransaction();

try {

    foreach ($periodo as $dia) {

        if (!in_array((int) $dia->format('w'), $diasSemana, true)) {
            continue;
        }

        $dataAtual = $dia->format('Y-m-d');

        // Verifica se já existem pontos registrados.
        $stmtAtual->execute([
            ':usuario_id' => $usuarioId,
            ':data' => $dataAtual
        ]);

        $atual = $stmtAtual->fetch();

        $punchIn = $atual['entrada_real'] ?? null;
        $punchOut = $atual['saida_real'] ?? null;

        if ($punchIn !== null || $punchOut !== null) {

            $ignorados[] = [
                'data' => $dataAtual,
                'entrada' => formatarHorarioLisboa($punchIn),
                'saida' => formatarHorarioLisboa($punchOut)
            ];

            continue;

        }

        $stmt->execute([
            ':usuario_id' => $usuarioId,
            ':data' => $dataAtual,
            ':tipo' => $tipo
        ]);

        $quantidade++;

    }

    $pdo->commit();

    responder([
        'sucesso' => true,
        'quantidade' => $quantidade,
        'ignorados' => $ignorados,
        'mensagem' => 'Recorrência processada com sucesso.'
    ]);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    responder([
        'sucesso' => false,
        'mensagem' => 'Não foi possível salvar a recorrência.'
    ], 500);

}
