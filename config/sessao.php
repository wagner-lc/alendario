<?php

// =========================================================
// CONFIGURAÇÃO CENTRALIZADA DA SESSÃO
// =========================================================

if (session_status() !== PHP_SESSION_ACTIVE) {

    // Detecta HTTPS, inclusive em hospedagens atrás de proxy.
    $httpsAtivo = (
        (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') ||
        (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443 ||
        strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $httpsAtivo,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_start();
}

// =========================================================
// TOKEN CSRF
// =========================================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// =========================================================
// VALIDAR TOKEN CSRF
// =========================================================

function validarCSRF($token) {

    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);

}
