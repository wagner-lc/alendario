<?php

require_once __DIR__ . '/config/autenticacao.php';

// Se já estiver autenticado, abre o calendário.
if (!empty($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$erro = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!validarCSRF($token)) {

        http_response_code(403);
        $erro = 'Solicitação inválida. Atualize a página e tente novamente.';

    } else {

        $email = trim($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';
        $manterConectado = isset($_POST['lembrar']) && $_POST['lembrar'] === '1';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $senha === '') {

            $erro = 'Informe um e-mail e uma senha válidos.';

        } else {

            try {

                $sql = '
                    SELECT id, nome, email, senha
                    FROM usuarios
                    WHERE email = :email
                      AND ativo = 1
                    LIMIT 1
                ';

                $stmt = $pdo->prepare($sql);
                $stmt->execute([':email' => $email]);
                $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($usuario && password_verify($senha, $usuario['senha'])) {

                    session_regenerate_id(true);

                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    $_SESSION['usuario_id'] = (int) $usuario['id'];
                    $_SESSION['usuario_nome'] = $usuario['nome'];

                    if ($manterConectado) {

                        try {
                            alendarioCriarTokenLembrar($pdo, $usuario['id']);
                        } catch (Throwable $e) {
                            error_log('Alendário - erro ao criar login persistente: ' . $e->getMessage());
                        }

                    } else {

                        alendarioRevogarTokenLembrar($pdo);

                    }

                    header('Location: index.php');
                    exit;

                }

                $erro = 'E-mail ou senha incorretos.';

            } catch (Throwable $e) {

                error_log('Alendário - erro no login: ' . $e->getMessage());
                $erro = 'Não foi possível entrar agora. Tente novamente.';

            }

        }

    }

}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#16794b">
    <title>Entrar - Alendário</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body class="login-page">

    <main class="login-layout">

        <section class="login-brand-panel">
            <div class="login-brand">
                <div class="login-brand-icon">
                    <i class="fa-regular fa-calendar-check"></i>
                </div>
                <div>
                    <strong>Alendário</strong>
                    <span>Jornada pessoal</span>
                </div>
            </div>

            <div class="login-brand-message">
                <span class="login-eyebrow">SUA ROTINA, ORGANIZADA</span>
                <h1>Seu trabalho.<br>Sua jornada.<br>Seu tempo.</h1>
                <p>Registre seus horários, acompanhe seu saldo e organize seus dias em um só lugar.</p>
            </div>

            <div class="login-brand-footer">Seu calendário pessoal de trabalho.</div>
        </section>

        <section class="login-form-panel">
            <div class="login-card">

                <div class="login-mobile-brand">
                    <div class="login-brand-icon">
                        <i class="fa-regular fa-calendar-check"></i>
                    </div>
                    <strong>Alendário</strong>
                </div>

                <span class="login-eyebrow">BEM-VINDO DE VOLTA</span>
                <h2>Acesse sua conta</h2>
                <p class="login-description">Entre para continuar acompanhando sua jornada.</p>

                <?php if ($erro): ?>
                    <div class="login-error" role="alert">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" class="login-form" autocomplete="on">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <label class="login-field">
                        <span>E-mail</span>
                        <div class="login-input-wrap">
                            <i class="fa-regular fa-envelope"></i>
                            <input
                                type="email"
                                name="email"
                                value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="seuemail@exemplo.com"
                                autocomplete="username"
                                inputmode="email"
                                required
                                autofocus
                            >
                        </div>
                    </label>

                    <label class="login-field">
                        <span>Senha</span>
                        <div class="login-input-wrap">
                            <i class="fa-solid fa-lock"></i>
                            <input
                                type="password"
                                name="senha"
                                id="loginPassword"
                                placeholder="Digite sua senha"
                                autocomplete="current-password"
                                required
                            >
                            <button type="button" class="login-password-toggle" id="togglePassword" aria-label="Mostrar senha">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </label>

                    <label class="login-remember">
                        <input type="checkbox" name="lembrar" value="1" checked>
                        <span class="login-checkmark"></span>
                        <span>Manter conectado neste dispositivo</span>
                    </label>

                    <button type="submit" class="login-submit">
                        <span>Entrar</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>

                </form>

                <div class="login-secure-note">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span>Seu acesso é protegido.</span>
                </div>

            </div>
        </section>

    </main>

    <script>
        const campoSenha = document.getElementById('loginPassword');
        const botaoSenha = document.getElementById('togglePassword');

        botaoSenha.addEventListener('click', () => {
            const mostrar = campoSenha.type === 'password';
            campoSenha.type = mostrar ? 'text' : 'password';
            botaoSenha.innerHTML = mostrar
                ? '<i class="fa-regular fa-eye-slash"></i>'
                : '<i class="fa-regular fa-eye"></i>';
            botaoSenha.setAttribute('aria-label', mostrar ? 'Ocultar senha' : 'Mostrar senha');
        });
    </script>

</body>
</html>
