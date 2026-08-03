<?php

session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

require_once "../config/conexao.php";

$usuarioId = (int) $_SESSION['usuario_id'];
$perfilUsuario = $_SESSION['usuario_perfil'] ?? 'aluno';

$sqlEventosDisponiveis = $pdo->query("
    SELECT COUNT(*)
    FROM eventos
    WHERE data_evento >= CURDATE()
");

$totalEventosDisponiveis =
    (int) $sqlEventosDisponiveis->fetchColumn();

$sqlMinhasInscricoes = $pdo->prepare("
    SELECT COUNT(*)
    FROM inscricoes
    WHERE usuario_id = ?
");

$sqlMinhasInscricoes->execute([
    $usuarioId
]);

$totalMinhasInscricoes =
    (int) $sqlMinhasInscricoes->fetchColumn();

$totalEventosCadastrados = 0;
$totalInscritosGeral = 0;
$totalEventosAbertos = 0;

if (in_array($perfilUsuario, ['coordenador', 'professor'], true)) {

    $sqlEventosCadastrados = $pdo->query("
        SELECT COUNT(*)
        FROM eventos
    ");

    $totalEventosCadastrados =
        (int) $sqlEventosCadastrados->fetchColumn();

    $sqlTotalInscritos = $pdo->query("
        SELECT COUNT(*)
        FROM inscricoes
    ");

    $totalInscritosGeral =
        (int) $sqlTotalInscritos->fetchColumn();

    $sqlEventosAbertos = $pdo->query("
        SELECT COUNT(*)
        FROM eventos
        WHERE data_limite >= CURDATE()
          AND data_evento >= CURDATE()
    ");

    $totalEventosAbertos =
        (int) $sqlEventosAbertos->fetchColumn();
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Dashboard | FATEC Conecta</title>

    <link
        rel="stylesheet"
        href="../assets/css/dashboard.css">

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.18/index.global.min.css">

</head>

<body>

<div class="layout">

    <?php include("../includes/sidebar.php"); ?>

    <div class="conteudo">

        <?php include("../includes/header.php"); ?>

        <div class="cards">

    <?php if (
        in_array(
            $perfilUsuario,
            ['coordenador', 'professor'],
            true
        )
    ): ?>

        <div class="card">

            <h3>Eventos Cadastrados</h3>

            <span>
                <?= $totalEventosCadastrados ?>
            </span>

        </div>

        <div class="card">

            <h3>Total de Inscritos</h3>

            <span>
                <?= $totalInscritosGeral ?>
            </span>

        </div>

        <div class="card">

            <h3>Inscrições Abertas</h3>

            <span>
                <?= $totalEventosAbertos ?>
            </span>

        </div>

    <?php else: ?>

        <div class="card">

            <h3>Eventos Disponíveis</h3>

            <span>
                <?= $totalEventosDisponiveis ?>
            </span>

        </div>

        <div class="card">

            <h3>Minhas Inscrições</h3>

            <span>
                <?= $totalMinhasInscricoes ?>
            </span>

        </div>

    <?php endif; ?>

</div>

        <div class="calendario">

            <div id="calendar"></div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.18/index.global.min.js"></script>

<script src="../assets/js/dashboard.js"></script>

</body>

</html>