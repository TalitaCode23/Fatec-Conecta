<?php

session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../pages/login.php");
    exit();
}

require_once "../config/conexao.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pages/eventos.php");
    exit();
}

$usuarioId = (int) $_SESSION['usuario_id'];

$eventoId = filter_input(
    INPUT_POST,
    'evento_id',
    FILTER_VALIDATE_INT
);

if (!$eventoId) {
    header("Location: ../pages/eventos.php?erro=1");
    exit();
}

$sql = $pdo->prepare("
    DELETE FROM inscricoes
    WHERE usuario_id = ?
    AND evento_id = ?
");

$sql->execute([
    $usuarioId,
    $eventoId
]);

$origem = $_POST['origem'] ?? '';

if ($origem === 'detalhes') {

    header(
        "Location: ../pages/detalhes-evento.php?id="
        . $eventoId
        . "&cancelado=1"
    );

} elseif ($origem === 'minhas-inscricoes') {

    header(
        "Location: ../pages/minhas-inscricoes.php?cancelado=1"
    );

} else {

    header(
        "Location: ../pages/eventos.php?cancelado=1"
    );

}

exit();