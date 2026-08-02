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
    !in_array($_SESSION['usuario_perfil'], $perfisPermitidos, true)
) {
    header("Location: ../pages/dashboard.php?erro=sem_permissao");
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

$sqlEvento = $pdo->prepare("
    SELECT id
    FROM eventos
    WHERE id = ?
    LIMIT 1
");

$sqlEvento->execute([$eventoId]);

if (!$sqlEvento->fetch()) {

    header(
        "Location: ../pages/coordenador/gerenciar-eventos.php?erro=evento"
    );

    exit();
}

try {

    $pdo->beginTransaction();

    /*
    Remove primeiro as inscrições relacionadas.
    Isso evita erro caso a chave estrangeira não tenha ON DELETE CASCADE.
    */

    $excluirInscricoes = $pdo->prepare("
        DELETE FROM inscricoes
        WHERE evento_id = ?
    ");

    $excluirInscricoes->execute([$eventoId]);

    $excluirEvento = $pdo->prepare("
        DELETE FROM eventos
        WHERE id = ?
    ");

    $excluirEvento->execute([$eventoId]);

    $pdo->commit();

    header(
        "Location: ../pages/coordenador/gerenciar-eventos.php?excluido=1"
    );

    exit();

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    header(
        "Location: ../pages/coordenador/gerenciar-eventos.php?erro=excluir"
    );

    exit();
}