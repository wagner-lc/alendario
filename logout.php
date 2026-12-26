<?php

require_once __DIR__ . '/config/autenticacao.php';

// =========================================================
// VALIDAR MÉTODO HTTP
// =========================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método não permitido.');
}

// =========================================================
// VALIDAR TOKEN CSRF
// =========================================================

$token = $_POST['csrf_token'] ?? '';

if (!validarCSRF($token)) {
    http_response_code(403);
    exit('Solicitação inválida.');
}

// =========================================================
// REVOGAR LOGIN PERSISTENTE E ENCERRAR SESSÃO
// =========================================================

alendarioRevogarTokenLembrar($pdo);

$_SESSION = [];

if (ini_get('session.use_cookies')) {

    $params = session_get_cookie_params();

    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $params['path'],
        'domain' => $params['domain'],
        'secure' => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite'] ?? 'Lax'
    ]);

}

session_destroy();

header('Location: login.php');
exit;
