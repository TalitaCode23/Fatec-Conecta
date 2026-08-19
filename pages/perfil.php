<?php

session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/conexao.php";

$usuarioId = (int) $_SESSION['usuario_id'];

$sql = $pdo->prepare("
    SELECT
        u.id,
        u.nome,
        u.email,
        u.perfil,
        u.criado_em,
        u.curso_id,
        c.nome AS curso_nome

    FROM usuarios AS u

    LEFT JOIN cursos AS c
        ON c.id = u.curso_id

    WHERE u.id = ?

    LIMIT 1
");

$sql->execute([
    $usuarioId
]);

$usuario = $sql->fetch(
    PDO::FETCH_ASSOC
);

if (!$usuario) {

    session_destroy();

    header("Location: ../login.php");

    exit();
}

$iniciais = '';

$partesNome = array_filter(
    explode(
        ' ',
        trim($usuario['nome'])
    )
);

if (!empty($partesNome)) {

    $iniciais .= mb_strtoupper(
        mb_substr(
            reset($partesNome),
            0,
            1
        )
    );

    if (count($partesNome) > 1) {

        $iniciais .= mb_strtoupper(
            mb_substr(
                end($partesNome),
                0,
                1
            )
        );
    }
}

$nomePerfil = match ($usuario['perfil']) {

    'professor' =>
        'Professor',

    'coordenador' =>
        'Coordenador',

    default =>
        'Aluno'

};

$cargoCompleto = $nomePerfil;

if (
    in_array(
        $usuario['perfil'],
        ['professor', 'coordenador'],
        true
    ) &&
    !empty($usuario['curso_nome'])
) {

    if (
        $usuario['perfil'] === 'coordenador'
    ) {

        $cargoCompleto =
            'Coordenador do curso de '
            . $usuario['curso_nome'];

    } else {

        $cargoCompleto =
            'Professor do curso de '
            . $usuario['curso_nome'];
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

    <title>
        Meu Perfil | FATEC Conecta
    </title>

    <link
        rel="stylesheet"
        href="../assets/css/dashboard.css">

    <link
        rel="stylesheet"
        href="../assets/css/perfil.css">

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

            <h1>
                Meu Perfil
            </h1>

            <p>
                Consulte e gerencie as informações da sua conta.
            </p>

        </section>


        <?php if (
            isset($_GET['atualizado'])
        ): ?>

            <div class="mensagem sucesso">

                <i class="bi bi-check-circle"></i>

                Dados atualizados com sucesso.

            </div>

        <?php endif; ?>


        <?php if (
            isset($_GET['senha_alterada'])
        ): ?>

            <div class="mensagem sucesso">

                <i class="bi bi-shield-check"></i>

                Senha alterada com sucesso.

            </div>

        <?php endif; ?>


        <section class="perfil-container">

            <aside class="perfil-resumo">

                <div class="perfil-avatar">

                    <?= htmlspecialchars(
                        $iniciais
                    ) ?>

                </div>


                <h2>

                    <?= htmlspecialchars(
                        $usuario['nome']
                    ) ?>

                </h2>


                <span class="perfil-tipo">

                    <?= htmlspecialchars(
                        $cargoCompleto
                    ) ?>

                </span>


                <p>

                    <?= htmlspecialchars(
                        $usuario['email']
                    ) ?>

                </p>


                <div class="perfil-desde">

                    <i class="bi bi-calendar-check"></i>

                    Membro desde

                    <strong>

                        <?= date(
                            'd/m/Y',
                            strtotime(
                                $usuario['criado_em']
                            )
                        ) ?>

                    </strong>

                </div>

            </aside>


            <div class="perfil-conteudo">


                <section class="perfil-card">

                    <div class="perfil-card-topo">

                        <div>

                            <h2>
                                Informações pessoais
                            </h2>

                            <p>
                                Dados cadastrados na sua conta.
                            </p>

                        </div>


                        <a
                            href="editar-perfil.php"
                            class="botao-editar">

                            <i class="bi bi-pencil-square"></i>

                            Editar dados

                        </a>

                    </div>


                    <div class="dados-grid">


                        <div class="campo-dado">

                            <span>
                                Nome completo
                            </span>

                            <strong>

                                <?= htmlspecialchars(
                                    $usuario['nome']
                                ) ?>

                            </strong>

                        </div>


                        <div class="campo-dado">

                            <span>
                                E-mail
                            </span>

                            <strong>

                                <?= htmlspecialchars(
                                    $usuario['email']
                                ) ?>

                            </strong>

                        </div>


                        <div class="campo-dado">

                            <span>
                                Cargo
                            </span>

                            <strong>

                                <?= htmlspecialchars(
                                    $cargoCompleto
                                ) ?>

                            </strong>

                        </div>


                        <?php if (
                            in_array(
                                $usuario['perfil'],
                                ['professor', 'coordenador'],
                                true
                            )
                        ): ?>

                            <div class="campo-dado">

                                <span>
                                    Curso
                                </span>

                                <strong>

                                    <?= !empty(
                                        $usuario['curso_nome']
                                    )
                                        ? htmlspecialchars(
                                            $usuario['curso_nome']
                                        )
                                        : 'Não informado'
                                    ?>

                                </strong>

                            </div>

                        <?php endif; ?>


                        <div class="campo-dado">

                            <span>
                                Data de cadastro
                            </span>

                            <strong>

                                <?= date(
                                    'd/m/Y H:i',
                                    strtotime(
                                        $usuario['criado_em']
                                    )
                                ) ?>

                            </strong>

                        </div>


                    </div>

                </section>


                <section class="perfil-card seguranca-card">

                    <div>

                        <div class="seguranca-icone">

                            <i class="bi bi-shield-lock"></i>

                        </div>

                        <div>

                            <h2>
                                Segurança
                            </h2>

                            <p>
                                Mantenha sua senha atualizada
                                para proteger sua conta.
                            </p>

                        </div>

                    </div>


                    <a
                        href="alterar-senha.php"
                        class="botao-senha">

                        <i class="bi bi-key"></i>

                        Alterar senha

                    </a>

                </section>

            </div>

        </section>

    </main>

</div>

</body>

</html>