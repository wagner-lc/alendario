
<?php

require_once __DIR__ . '/config/conexao.php';

$mensagem = '';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($nome === '' || $email === '' || $senha === '') {

        $erro = 'Preencha todos os campos.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $erro = 'Informe um e-mail válido.';

    } elseif (strlen($senha) < 10) {

        $erro = 'A senha precisa ter pelo menos 10 caracteres.';

    } else {

        try {

            $consulta = $pdo->query(
                "SELECT COUNT(*) FROM usuarios"
            );

            if ((int) $consulta->fetchColumn() > 0) {

                $erro = 'O usuário inicial já foi criado.';

            } else {

                $hash = password_hash($senha, PASSWORD_DEFAULT);

                $pdo->beginTransaction();

                $sql = "
                    INSERT INTO usuarios (nome, email, senha)
                    VALUES (:nome, :email, :senha)
                ";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    ':nome' => $nome,
                    ':email' => $email,
                    ':senha' => $hash
                ]);

                $usuarioId = (int) $pdo->lastInsertId();

                $sqlConfig = "
                    INSERT INTO configuracoes (usuario_id)
                    VALUES (:usuario_id)
                ";

                $stmtConfig = $pdo->prepare($sqlConfig);

                $stmtConfig->execute([
                    ':usuario_id' => $usuarioId
                ]);

                $pdo->commit();

                $mensagem = 'Usuário criado com sucesso!';

            }

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());

            $erro = 'Não foi possível criar o usuário.';

        }

    }

}

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar usuário - Alendário</title>
</head>
<body>

    <h1>Criar usuário inicial</h1>

    <?php if ($mensagem): ?>
        <p><?= htmlspecialchars($mensagem) ?></p>
        <p><a href="login.php">Ir para o login</a></p>
    <?php endif; ?>

    <?php if ($erro): ?>
        <p><?= htmlspecialchars($erro) ?></p>
    <?php endif; ?>

    <?php if (!$mensagem): ?>

        <form method="POST">

            <label>
                Nome
                <input type="text" name="nome" required>
            </label>

            <br><br>

            <label>
                E-mail
                <input type="email" name="email" required>
            </label>

            <br><br>

            <label>
                Senha
                <input type="password" name="senha" minlength="10" required>
            </label>

            <br><br>

            <button type="submit">Criar usuário</button>

        </form>

    <?php endif; ?>

</body>
</html>
