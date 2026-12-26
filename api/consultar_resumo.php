
<?php

require_once __DIR__ . '/inicializar.php';

$ano = filter_input(INPUT_GET, 'ano', FILTER_VALIDATE_INT);
$mes = filter_input(INPUT_GET, 'mes', FILTER_VALIDATE_INT);

if (!$ano || !$mes || $mes < 1 || $mes > 12) {
    responder([
        'sucesso' => false,
        'mensagem' => 'Mês ou ano inválido.'
    ], 400);
}

$inicio = sprintf('%04d-%02d-01', $ano, $mes);
$fim = date('Y-m-t', strtotime($inicio));

$sql = "
    SELECT
        data,
        tipo,
        entrada_prevista,
        saida_prevista,
        pausa_minutos,
        entrada_real,
        saida_real
    FROM dias
    WHERE usuario_id = :usuario_id
      AND data BETWEEN :inicio AND :fim
    ORDER BY data
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':usuario_id' => $usuarioId,
    ':inicio' => $inicio,
    ':fim' => $fim
]);

$registros = [];

while ($row = $stmt->fetch()) {

    $registros[] = [
        'date' => $row['data'],
        'type' => $row['tipo'],
        'plannedIn' => substr($row['entrada_prevista'], 0, 5),
        'plannedOut' => substr($row['saida_prevista'], 0, 5),
        'breakMinutes' => (int) $row['pausa_minutos'],
        'punchIn' => $row['entrada_real']
            ? gmdate('Y-m-d\TH:i:s\Z', strtotime($row['entrada_real'] . ' UTC'))
            : null,
        'punchOut' => $row['saida_real']
            ? gmdate('Y-m-d\TH:i:s\Z', strtotime($row['saida_real'] . ' UTC'))
            : null
    ];

}

responder([
    'sucesso' => true,
    'registros' => $registros
]);
