<?php

session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

require_once "../config/conexao.php";

$usuarioId = (int) $_SESSION['usuario_id'];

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

$sqlProximosEventos = $pdo->prepare("
    SELECT COUNT(*)
    FROM inscricoes AS i

    INNER JOIN eventos AS e
        ON e.id = i.evento_id

    WHERE i.usuario_id = ?
      AND e.data_evento >= CURDATE()
");

$sqlProximosEventos->execute([
    $usuarioId
]);

$totalProximosEventos =
    (int) $sqlProximosEventos->fetchColumn();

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

            <div class="card">

                <h3>Próximos Eventos</h3>

                <span>
                    <?= $totalProximosEventos ?>
                </span>

            </div>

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