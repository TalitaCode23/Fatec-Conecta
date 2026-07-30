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

$origem = $_POST['origem'] ?? '';

function redirecionar(
    int $eventoId,
    string $origem,
    string $parametro
): void {

    if ($origem === 'detalhes') {

        header(
            "Location: ../pages/detalhes-evento.php?id="
            . $eventoId
            . "&"
            . $parametro
        );

    } else {

        header(
            "Location: ../pages/eventos.php?"
            . $parametro
        );

    }

    exit();
}

if (!$eventoId) {

    header("Location: ../pages/eventos.php?erro=evento");
    exit();

}

$sqlEvento = $pdo->prepare("
    SELECT
        id,
        data_evento,
        data_limite,
        max_participantes
    FROM eventos
    WHERE id = ?
");

$sqlEvento->execute([$eventoId]);

$evento = $sqlEvento->fetch(PDO::FETCH_ASSOC);

if (!$evento) {

    header("Location: ../pages/eventos.php?erro=evento");
    exit();

}

if (
    strtotime($evento['data_evento']) <
    strtotime(date('Y-m-d'))
) {

    redirecionar(
        $eventoId,
        $origem,
        'erro=evento_encerrado'
    );

}

if (
    strtotime($evento['data_limite']) <
    strtotime(date('Y-m-d'))
) {

    redirecionar(
        $eventoId,
        $origem,
        'erro=prazo'
    );

}

$sqlJaInscrito = $pdo->prepare("
    SELECT id
    FROM inscricoes
    WHERE usuario_id = ?
    AND evento_id = ?
");

$sqlJaInscrito->execute([
    $usuarioId,
    $eventoId
]);

if ($sqlJaInscrito->fetch()) {

    redirecionar(
        $eventoId,
        $origem,
        'erro=ja_inscrito'
    );

}


$sqlTotal = $pdo->prepare("
    SELECT COUNT(*)
    FROM inscricoes
    WHERE evento_id = ?
");

$sqlTotal->execute([$eventoId]);

$totalInscritos = (int) $sqlTotal->fetchColumn();

$maxParticipantes =
    (int) $evento['max_participantes'];

if (
    $maxParticipantes > 0 &&
    $totalInscritos >= $maxParticipantes
) {

    redirecionar(
        $eventoId,
        $origem,
        'erro=lotado'
    );

}

try {

    $sqlInscricao = $pdo->prepare("
        INSERT INTO inscricoes (
            usuario_id,
            evento_id
        )
        VALUES (?, ?)
    ");

    $sqlInscricao->execute([
        $usuarioId,
        $eventoId
    ]);

    redirecionar(
        $eventoId,
        $origem,
        'sucesso=1'
    );

} catch (PDOException $e) {

    /*
    O código 23000 indica violação de chave única,como uma inscrição duplicada.
    */

    if ($e->getCode() === '23000') {

        redirecionar(
            $eventoId,
            $origem,
            'erro=ja_inscrito'
        );

    }

    redirecionar(
        $eventoId,
        $origem,
        'erro=1'
    );

}