<?php

session_start();

if(!isset($_SESSION['usuario_id'])){
    header("Location: login.php");
    exit();
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <title>Dashboard | FATEC Conecta</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <link
    href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.18/index.global.min.css"
    rel="stylesheet">

</head>

<body>

<div class="layout">

    <?php include("../includes/sidebar.php"); ?>

    <div class="conteudo">

        <?php include("../includes/header.php"); ?>

        <div class="cards">

            <div class="card">

                <h3>Eventos Disponíveis</h3>

                <span>12</span>

            </div>

            <div class="card">

                <h3>Minhas Inscrições</h3>

                <span>3</span>

            </div>

            <div class="card">

                <h3>Próximos Eventos</h3>

                <span>5</span>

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