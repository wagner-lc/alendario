
<?php

require_once __DIR__ . '/inicializar.php';

$dados = receberJSON();

$inicio = $dados['inicio'] ?? '';
$fim = $dados['fim'] ?? '';
$tipo = $dados['tipo'] ?? '';

if (
    !validarData($inicio) ||
    !validarData($fim) ||
    $fim < $inicio ||
    !tipoPermitido($tipo) ||
    $tipo === 'Trabalho'
) {

    responder([
        'sucesso' => false,
        'mensagem' => 'Período ou tipo inválido.'
    ], 400);

}

$inicioData = new DateTimeImmutable($inicio);
$fimData = new DateTimeImmutable($fim);

$pdo->beginTransaction();

try {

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

    $periodo = new DatePeriod(
        $inicioData,
        new DateInterval('P1D'),
        $fimData->modify('+1 day')
    );

    $quantidade = 0;
    $ignorados = [];

    foreach ($periodo as $dia) {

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
        'mensagem' => 'Período processado com sucesso.'
    ]);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    responder([
        'sucesso' => false,
        'mensagem' => 'Não foi possível salvar o período.'
    ], 500);

}
