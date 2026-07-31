<?php

session_start();
require_once '../../config/database.php';
require_once '../../backend/verifica-login.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION['usuario_perfil'] != 'coordenador') {
    header("Location: ../dashboard.php");
    exit();
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <title>Cadastrar Evento | FATEC Conecta</title>

    <link rel="stylesheet" href="../../assets/css/coordenador.css">

</head>

<body>

<div class="layout">

    <?php include("../../includes/sidebar.php"); ?>

    <div class="conteudo">

        <?php include("../../includes/header.php"); ?>

        <div class="container">

            <div class="page-title">

                <h2>Cadastrar Evento</h2>

                <p>Preencha os dados do evento.</p>

            </div>

            <form action="../../actions/cadastrar-evento.php" method="POST" class="form-evento">

                <div class="form-group">
                    <label>Nome do Evento</label>
                    <input type="text" name="nome" required>
                </div>

                <div class="form-group">
                    <label>Descrição</label>
                    <textarea name="descricao" rows="5"></textarea>
                </div>

                <div class="form-group">
                    <label>Tipo do Evento</label>

                    <select name="tipo" required>
                        <option value="">Selecione</option>
                        <option>Palestra</option>
                        <option>Workshop</option>
                        <option>Mini Curso</option>
                        <option>Mesa Redonda</option>
                        <option>Oficina</option>
                        <option>Outro</option>
                    </select>
                </div>

                <div class="linha">

                    <div class="form-group">
                        <label>Data do Evento</label>
                        <input type="date" name="data_evento" required>
                    </div>

                    <div class="form-group">
                        <label>Horário</label>
                        <input type="time" name="horario" required>
                    </div>

                </div>

                <div class="form-group">
                    <label>Data Limite para Inscrição</label>
                    <input type="date" name="data_limite" required>
                </div>

                <div class="form-group">

                    <label>Tipo de Inscrição</label>

                    <div class="radio-group">

                        <label>
                            <input type="radio" name="tipo_inscricao" value="Simples" checked>
                            Simples
                        </label>

                        <label>
                            <input type="radio" name="tipo_inscricao" value="Detalhada">
                            Detalhada
                        </label>

                    </div>

                </div>

                <button type="submit" class="btn-salvar">
                    Cadastrar Evento
                </button>

            </form>

        </div>

    </div>

</div>

</body>
</html>