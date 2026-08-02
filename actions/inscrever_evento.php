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
        tipo_inscricao
    FROM eventos
    WHERE id = ?
    LIMIT 1
");

$sqlEvento->execute([$eventoId]);

$evento = $sqlEvento->fetch(PDO::FETCH_ASSOC);

if (!$evento) {

    header("Location: ../pages/eventos.php?erro=evento");
    exit();
}

$hoje = date('Y-m-d');

if (
    !empty($evento['data_evento']) &&
    $evento['data_evento'] < $hoje
) {

    redirecionar(
        $eventoId,
        $origem,
        'erro=evento_encerrado'
    );
}

if (
    !empty($evento['data_limite']) &&
    $evento['data_limite'] < $hoje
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
    LIMIT 1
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

$tipoInscricao = $evento['tipo_inscricao'] ?? 'Simples';

if ($tipoInscricao === 'Detalhada') {

    header(
        "Location: ../pages/formulario-inscricao.php?evento_id="
        . $eventoId
        . "&origem="
        . urlencode($origem)
    );

    exit();
}

try {

    $sqlInscricao = $pdo->prepare("
        INSERT INTO inscricoes (
            usuario_id,
            evento_id,
            semestre
        )
        VALUES (?, ?, NULL)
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