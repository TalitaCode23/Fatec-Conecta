<?php

session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/conexao.php";

$usuarioId = (int) $_SESSION['usuario_id'];

$erros = [];
$nome = '';
$email = '';

$sql = $pdo->prepare("
    SELECT nome, email
    FROM usuarios
    WHERE id = ?
    LIMIT 1
");

$sql->execute([$usuarioId]);

$usuario = $sql->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    session_destroy();
    header("Location: ../login.php");
    exit();
}

$nome = $usuario['nome'];
$email = $usuario['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($nome === '') {
        $erros[] = 'Informe o nome completo.';
    }

    if ($email === '') {
        $erros[] = 'Informe o e-mail.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'Informe um e-mail válido.';
    }

    if (empty($erros)) {

        $verificaEmail = $pdo->prepare("
            SELECT id
            FROM usuarios
            WHERE email = ?
            AND id <> ?
            LIMIT 1
        ");

        $verificaEmail->execute([
            $email,
            $usuarioId
        ]);

        if ($verificaEmail->fetch()) {
            $erros[] = 'Este e-mail já está cadastrado.';
        }
    }

    if (empty($erros)) {

        $atualizar = $pdo->prepare("
            UPDATE usuarios
            SET nome = ?, email = ?
            WHERE id = ?
        ");

        $atualizar->execute([
            $nome,
            $email,
            $usuarioId
        ]);

        $_SESSION['usuario_nome'] = $nome;
        $_SESSION['usuario_email'] = $email;

        header("Location: perfil.php?atualizado=1");
        exit();
    }
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Editar Perfil | FATEC Conecta</title>

    <link
        rel="stylesheet"
        href="../assets/css/dashboard.css">

    <link
        rel="stylesheet"
        href="../assets/css/editar-perfil.css">

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

</head>

<body>

<div class="layout">

    <?php require "../includes/sidebar.php"; ?>

    <main class="conteudo">

        <?php require "../includes/header.php"; ?>

        <section class="cabecalho-pagina">

            <span class="pagina-etiqueta">
                Minha conta
            </span>

            <h1>Editar Perfil</h1>

            <p>
                Atualize as informações cadastradas na sua conta.
            </p>

        </section>

        <?php if (!empty($erros)): ?>

            <div class="mensagem erro">

                <i class="bi bi-exclamation-circle"></i>

                <div>

                    <?php foreach ($erros as $erro): ?>

                        <p>
                            <?= htmlspecialchars($erro) ?>
                        </p>

                    <?php endforeach; ?>

                </div>

            </div>

        <?php endif; ?>

        <section class="formulario-card">

            <div class="formulario-topo">

                <div class="formulario-icone">

                    <i class="bi bi-person-gear"></i>

                </div>

                <div>

                    <h2>Informações pessoais</h2>

                    <p>
                        Altere seu nome ou e-mail institucional.
                    </p>

                </div>

            </div>

            <form method="POST">

                <div class="campo-formulario">

                    <label for="nome">
                        Nome completo
                    </label>

                    <div class="input-container">

                        <i class="bi bi-person"></i>

                        <input
                            type="text"
                            id="nome"
                            name="nome"
                            value="<?= htmlspecialchars($nome) ?>"
                            maxlength="150"
                            required>

                    </div>

                </div>

                <div class="campo-formulario">

                    <label for="email">
                        E-mail
                    </label>

                    <div class="input-container">

                        <i class="bi bi-envelope"></i>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= htmlspecialchars($email) ?>"
                            maxlength="150"
                            required>

                    </div>

                </div>

                <div class="formulario-acoes">

                    <a
                        href="perfil.php"
                        class="botao-cancelar">

                        <i class="bi bi-arrow-left"></i>

                        Cancelar

                    </a>

                    <button
                        type="submit"
                        class="botao-salvar">

                        <i class="bi bi-check-circle"></i>

                        Salvar alterações

                    </button>

                </div>

            </form>

        </section>

    </main>

</div>

</body>

</html>