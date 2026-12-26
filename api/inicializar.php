
<?php

// =========================================================
// SESSÃO
// =========================================================

require_once __DIR__ . '/../config/sessao.php';

// =========================================================
// CONEXÃO
// =========================================================

require_once __DIR__ . '/../config/conexao.php';

// =========================================================
// RESPOSTA JSON
// =========================================================

header('Content-Type: application/json; charset=utf-8');

function responder($dados, $status = 200) {

    http_response_code($status);

    echo json_encode(
        $dados,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

// =========================================================
// AUTENTICAÇÃO
// =========================================================

$usuarioId = (int) ($_SESSION['usuario_id'] ?? 0);

if ($usuarioId <= 0) {
    responder([
        'sucesso' => false,
        'mensagem' => 'Sessão expirada. Faça login novamente.'
    ], 401);
}

// =========================================================
// LEITURA DO JSON
// =========================================================

function receberJSON() {

    $conteudo = file_get_contents('php://input');

    $dados = json_decode($conteudo, true);

    if (!is_array($dados)) {
        responder([
            'sucesso' => false,
            'mensagem' => 'Dados enviados inválidos.'
        ], 400);
    }

    return $dados;
}

// =========================================================
// VALIDAÇÃO DE DATA
// =========================================================

function validarData($data) {

    if (!is_string($data)) {
        return false;
    }

    $objeto = DateTime::createFromFormat('!Y-m-d', $data);

    return $objeto && $objeto->format('Y-m-d') === $data;
}

// =========================================================
// CONVERSÃO DE DATA/HORA
// Os horários recebidos em ISO são convertidos para UTC.
// =========================================================

function converterParaUTC($valor) {

    if ($valor === null || $valor === '') {
        return null;
    }

    try {

        $data = new DateTimeImmutable($valor);

        return $data
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');

    } catch (Exception $e) {

        return false;

    }

}

// =========================================================
// TIPOS PERMITIDOS
// =========================================================

function tipoPermitido($tipo) {

    $tipos = [
        'Trabalho',
        'F',
        'FR',
        'L',
        'B',
        'REC',
        'FE',
        'NL',
        'AHP',
        'DE',
        'FJ',
        'FI'
    ];

    return in_array($tipo, $tipos, true);
}

// =========================================================
// FORMATAR HORÁRIO DE PONTO PARA LISBOA
// Os horários armazenados no banco estão em UTC.
// =========================================================

function formatarHorarioLisboa($valor) {

    if (!$valor) {
        return null;
    }

    $data = new DateTimeImmutable(
        $valor,
        new DateTimeZone('UTC')
    );

    return $data
        ->setTimezone(new DateTimeZone('Europe/Lisbon'))
        ->format('H:i');

}
// =========================================================
// PROTEÇÃO CSRF
// Valida operações que modificam dados.
// =========================================================

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (in_array($metodo, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {

    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    if (!validarCSRF($token)) {

        responder([
            'sucesso' => false,
            'mensagem' => 'Solicitação inválida. Atualize a página e tente novamente.'
        ], 403);

    }

}