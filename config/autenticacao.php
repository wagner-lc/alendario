<?php

// =========================================================
// AUTENTICAÇÃO E LOGIN PERSISTENTE DO ALENDÁRIO
// =========================================================

require_once __DIR__ . '/sessao.php';
require_once __DIR__ . '/conexao.php';

const ALENDARIO_COOKIE_LEMBRAR = 'alendario_remember';
const ALENDARIO_DIAS_LEMBRAR = 30;

function alendarioCookieSeguro() {

    return (
        (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') ||
        (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443 ||
        strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
    );

}

function alendarioDefinirCookieLembrar($valor, $expiraEm) {

    setcookie(ALENDARIO_COOKIE_LEMBRAR, $valor, [
        'expires' => $expiraEm,
        'path' => '/',
        'secure' => alendarioCookieSeguro(),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    $_COOKIE[ALENDARIO_COOKIE_LEMBRAR] = $valor;

}

function alendarioApagarCookieLembrar() {

    setcookie(ALENDARIO_COOKIE_LEMBRAR, '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => alendarioCookieSeguro(),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    unset($_COOKIE[ALENDARIO_COOKIE_LEMBRAR]);

}

function alendarioSepararTokenLembrar($valor) {

    if (!is_string($valor) || strpos($valor, ':') === false) {
        return false;
    }

    [$selector, $validator] = explode(':', $valor, 2);

    if (
        !preg_match('/^[a-f0-9]{24}$/', $selector) ||
        !preg_match('/^[a-f0-9]{64}$/', $validator)
    ) {
        return false;
    }

    return [
        'selector' => $selector,
        'validator' => $validator
    ];

}

function alendarioRevogarTokenLembrar(PDO $pdo) {

    $selector = $_SESSION['remember_selector'] ?? null;

    if (!$selector) {
        $token = alendarioSepararTokenLembrar(
            $_COOKIE[ALENDARIO_COOKIE_LEMBRAR] ?? ''
        );

        $selector = $token['selector'] ?? null;
    }

    if ($selector) {
        $stmt = $pdo->prepare(
            'DELETE FROM alendario_tokens_login WHERE selector = :selector'
        );

        $stmt->execute([':selector' => $selector]);
    }

    alendarioApagarCookieLembrar();
    unset($_SESSION['remember_selector']);

}

function alendarioCriarTokenLembrar(PDO $pdo, $usuarioId) {

    // Remove eventual token anterior deste navegador.
    alendarioRevogarTokenLembrar($pdo);

    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $expiraTimestamp = time() + (ALENDARIO_DIAS_LEMBRAR * 86400);
    $expiraEm = date('Y-m-d H:i:s', $expiraTimestamp);

    $stmt = $pdo->prepare('
        INSERT INTO alendario_tokens_login
            (usuario_id, selector, validator_hash, expira_em, criado_em)
        VALUES
            (:usuario_id, :selector, :validator_hash, :expira_em, :criado_em)
    ');

    $agora = date('Y-m-d H:i:s');

    $stmt->execute([
        ':usuario_id' => (int) $usuarioId,
        ':selector' => $selector,
        ':validator_hash' => hash('sha256', $validator),
        ':expira_em' => $expiraEm,
        ':criado_em' => $agora
    ]);

    alendarioDefinirCookieLembrar(
        $selector . ':' . $validator,
        $expiraTimestamp
    );

    $_SESSION['remember_selector'] = $selector;

}

function alendarioRestaurarLoginPersistente(PDO $pdo) {

    // Uma sessão já autenticada não precisa ser restaurada.
    if (!empty($_SESSION['usuario_id'])) {
        return;
    }

    $valorCookie = $_COOKIE[ALENDARIO_COOKIE_LEMBRAR] ?? '';

    if ($valorCookie === '') {
        return;
    }

    $token = alendarioSepararTokenLembrar($valorCookie);

    if (!$token) {
        alendarioApagarCookieLembrar();
        return;
    }

    $stmt = $pdo->prepare('
        SELECT
            t.usuario_id,
            t.validator_hash,
            t.expira_em,
            u.nome
        FROM alendario_tokens_login t
        INNER JOIN usuarios u ON u.id = t.usuario_id
        WHERE t.selector = :selector
          AND u.ativo = 1
        LIMIT 1
    ');

    $stmt->execute([
        ':selector' => $token['selector']
    ]);

    $registro = $stmt->fetch(PDO::FETCH_ASSOC);

    $tokenValido = (
        $registro &&
        strtotime($registro['expira_em']) > time() &&
        hash_equals(
            $registro['validator_hash'],
            hash('sha256', $token['validator'])
        )
    );

    if (!$tokenValido) {

        $remover = $pdo->prepare(
            'DELETE FROM alendario_tokens_login WHERE selector = :selector'
        );

        $remover->execute([
            ':selector' => $token['selector']
        ]);

        alendarioApagarCookieLembrar();
        return;

    }

    // Cria uma nova sessão PHP a partir do token válido.
    session_regenerate_id(true);

    $_SESSION['usuario_id'] = (int) $registro['usuario_id'];
    $_SESSION['usuario_nome'] = $registro['nome'];
    $_SESSION['remember_selector'] = $token['selector'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    // Renova a validade por mais 30 dias a cada novo acesso.
    $novaExpiracao = time() + (ALENDARIO_DIAS_LEMBRAR * 86400);
    $novaExpiracaoSql = date('Y-m-d H:i:s', $novaExpiracao);

    $renovar = $pdo->prepare('
        UPDATE alendario_tokens_login
        SET expira_em = :expira_em
        WHERE selector = :selector
    ');

    $renovar->execute([
        ':expira_em' => $novaExpiracaoSql,
        ':selector' => $token['selector']
    ]);

    alendarioDefinirCookieLembrar(
        $token['selector'] . ':' . $token['validator'],
        $novaExpiracao
    );

}

// Restaura automaticamente o usuário quando a sessão PHP já terminou.
alendarioRestaurarLoginPersistente($pdo);
