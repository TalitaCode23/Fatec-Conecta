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

$inscricaoId = filter_input(
    INPUT_POST,
    'inscricao_id',
    FILTER_VALIDATE_INT
);

$presenca = filter_input(
    INPUT_POST,
    'presenca',
    FILTER_VALIDATE_INT
);

if (
    !$eventoId ||
    !$inscricaoId ||
    !in_array($presenca, [0, 1], true)
) {
    header(
        "Location: ../pages/coordenador/controle-presenca.php?id="
        . $eventoId
        . "&erro=1"
    );

    exit();
}

$sqlInscricao = $pdo->prepare("
    SELECT id
    FROM inscricoes
    WHERE id = ?
      AND evento_id = ?
    LIMIT 1
");

$sqlInscricao->execute([
    $inscricaoId,
    $eventoId
]);

if (!$sqlInscricao->fetch()) {

    header(
        "Location: ../pages/coordenador/controle-presenca.php?id="
        . $eventoId
        . "&erro=1"
    );

    exit();
}

try {

    if ($presenca === 1) {

        $sql = $pdo->prepare("
            UPDATE inscricoes
            SET
                presenca = 1,
                presenca_registrada_em = NOW(),
                tipo_confirmacao = 'MANUAL'
            WHERE id = ?
              AND evento_id = ?
        ");

    } else {

        $sql = $pdo->prepare("
            UPDATE inscricoes
            SET
                presenca = 0,
                presenca_registrada_em = NULL,
                tipo_confirmacao = NULL
            WHERE id = ?
              AND evento_id = ?
        ");
    }

    $sql->execute([
        $inscricaoId,
        $eventoId
    ]);

    header(
        "Location: ../pages/coordenador/controle-presenca.php?id="
        . $eventoId
        . "&sucesso=1"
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