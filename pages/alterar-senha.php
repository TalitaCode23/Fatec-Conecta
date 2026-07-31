<?php

session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/conexao.php";

$usuarioId = (int) $_SESSION['usuario_id'];

$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $senhaAtual = $_POST['senha_atual'] ?? '';
    $novaSenha = $_POST['nova_senha'] ?? '';
    $confirmarSenha = $_POST['confirmar_senha'] ?? '';

    if ($senhaAtual === '') {
        $erros[] = 'Informe sua senha atual.';
    }

    if ($novaSenha === '') {
        $erros[] = 'Informe a nova senha.';
    } elseif (strlen($novaSenha) < 6) {
        $erros[] = 'A nova senha deve ter pelo menos 6 caracteres.';
    }

    if ($confirmarSenha === '') {
        $erros[] = 'Confirme a nova senha.';
    } elseif ($novaSenha !== $confirmarSenha) {
        $erros[] = 'A confirmação da senha não corresponde à nova senha.';
    }

    if (empty($erros)) {

        $sql = $pdo->prepare("
            SELECT senha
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

        if (!password_verify($senhaAtual, $usuario['senha'])) {
            $erros[] = 'A senha atual está incorreta.';
        }
    }

    if (empty($erros)) {

        $novaSenhaHash = password_hash(
            $novaSenha,
            PASSWORD_DEFAULT
        );

        $atualizar = $pdo->prepare("
            UPDATE usuarios
            SET senha = ?
            WHERE id = ?
        ");

        $atualizar->execute([
            $novaSenhaHash,
            $usuarioId
        ]);

        header("Location: perfil.php?senha_alterada=1");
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

    <title>Alterar Senha | FATEC Conecta</title>

    <link
        rel="stylesheet"
        href="../assets/css/dashboard.css">

    <link
        rel="stylesheet"
        href="../assets/css/alterar-senha.css">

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
                Segurança
            </span>

            <h1>Alterar Senha</h1>

            <p>
                Atualize sua senha de acesso ao sistema.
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

                    <i class="bi bi-shield-lock"></i>

                </div>

                <div>

                    <h2>Segurança da conta</h2>

                    <p>
                        Use uma senha segura e diferente das anteriores.
                    </p>

                </div>

            </div>

            <form method="POST">

                <div class="campo-formulario">

                    <label for="senha_atual">
                        Senha atual
                    </label>

                    <div class="input-container">

                        <i class="bi bi-lock"></i>

                        <input
                            type="password"
                            id="senha_atual"
                            name="senha_atual"
                            autocomplete="current-password"
                            required>

                        <button
                            type="button"
                            class="botao-ver-senha"
                            data-alvo="senha_atual"
                            aria-label="Mostrar senha atual">

                            <i class="bi bi-eye"></i>

                        </button>

                    </div>

                </div>

                <div class="campo-formulario">

                    <label for="nova_senha">
                        Nova senha
                    </label>

                    <div class="input-container">

                        <i class="bi bi-key"></i>

                        <input
                            type="password"
                            id="nova_senha"
                            name="nova_senha"
                            minlength="6"
                            autocomplete="new-password"
                            required>

                        <button
                            type="button"
                            class="botao-ver-senha"
                            data-alvo="nova_senha"
                            aria-label="Mostrar nova senha">

                            <i class="bi bi-eye"></i>

                        </button>

                    </div>

                    <small>
                        A senha deve ter pelo menos 6 caracteres.
                    </small>

                </div>

                <div class="campo-formulario">

                    <label for="confirmar_senha">
                        Confirmar nova senha
                    </label>

                    <div class="input-container">

                        <i class="bi bi-check2-circle"></i>

                        <input
                            type="password"
                            id="confirmar_senha"
                            name="confirmar_senha"
                            minlength="6"
                            autocomplete="new-password"
                            required>

                        <button
                            type="button"
                            class="botao-ver-senha"
                            data-alvo="confirmar_senha"
                            aria-label="Mostrar confirmação da senha">

                            <i class="bi bi-eye"></i>

                        </button>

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

                        <i class="bi bi-shield-check"></i>

                        Alterar senha

                    </button>

                </div>

            </form>

        </section>

    </main>

</div>

<script>

document.querySelectorAll('.botao-ver-senha').forEach(function(botao) {

    botao.addEventListener('click', function() {

        const campoId = this.dataset.alvo;
        const campo = document.getElementById(campoId);
        const icone = this.querySelector('i');

        if (campo.type === 'password') {

            campo.type = 'text';

            icone.classList.remove('bi-eye');
            icone.classList.add('bi-eye-slash');

        } else {

            campo.type = 'password';

            icone.classList.remove('bi-eye-slash');
            icone.classList.add('bi-eye');

        }

    });

});

</script>

</body>

</html>