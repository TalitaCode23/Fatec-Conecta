<?php

session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../pages/login.php");
    exit();
}

$perfisPermitidos = [
    'coordenador',
    'professor'
];

if (
    !isset($_SESSION['usuario_perfil']) ||
    !in_array(
        $_SESSION['usuario_perfil'],
        $perfisPermitidos,
        true
    )
) {
    header("Location: ../pages/dashboard.php");
    exit();
}

require_once "../config/conexao.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pages/coordenador/gerenciar-eventos.php");
    exit();
}

$eventoId = filter_input(
    INPUT_POST,
    'evento_id',
    FILTER_VALIDATE_INT
);

if (!$eventoId) {

    header(
        "Location: ../pages/coordenador/gerenciar-eventos.php?erro=evento"
    );

    exit();
}

try {

    $sql = $pdo->prepare("
        UPDATE inscricoes
        SET
            presenca = 1,
            presenca_registrada_em = NOW(),
            tipo_confirmacao = 'MANUAL'
        WHERE evento_id = ?
    ");

    $sql->execute([
        $eventoId
    ]);

    header(
        "Location: ../pages/coordenador/controle-presenca.php?id="
        . $eventoId
        . "&todos=1"
    );

    exit();

} catch (PDOException $e) {

    header(
        "Location: ../pages/coordenador/controle-presenca.php?id="
        . $eventoId
        . "&erro=1"
    );

    exit();
}