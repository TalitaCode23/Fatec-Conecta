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

$nome = trim($_POST['nome'] ?? '');
$semestre = trim($_POST['semestre'] ?? '');
$origem = $_POST['origem'] ?? '';

function voltarFormulario(
    int $eventoId,
    string $origem
): void {

    header(
        "Location: ../pages/formulario-inscricao.php?evento_id="
        . $eventoId
        . "&origem="
        . urlencode($origem)
    );

    exit();
}

if (!$eventoId) {
    header("Location: ../pages/eventos.php?erro=evento");
    exit();
}

$erros = [];

if ($nome === '') {
    $erros[] = 'Informe seu nome completo.';
}

if ($semestre === '') {
    $erros[] = 'Selecione seu semestre.';
}

$semestresPermitidos = [
    '1º semestre',
    '2º semestre',
    '3º semestre',
    '4º semestre',
    '5º semestre',
    '6º semestre'
];

if (
    $semestre !== '' &&
    !in_array(
        $semestre,
        $semestresPermitidos,
        true
    )
) {
    $erros[] = 'Selecione um semestre válido.';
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

if (($evento['tipo_inscricao'] ?? '') !== 'Detalhada') {
    header(
        "Location: ../pages/detalhes-evento.php?id="
        . $eventoId
        . "&erro=tipo_inscricao"
    );
    exit();
}

$hoje = date('Y-m-d');

if (
    !empty($evento['data_evento']) &&
    $evento['data_evento'] < $hoje
) {
    header(
        "Location: ../pages/detalhes-evento.php?id="
        . $eventoId
        . "&erro=evento_encerrado"
    );
    exit();
}

if (
    !empty($evento['data_limite']) &&
    $evento['data_limite'] < $hoje
) {
    header(
        "Location: ../pages/detalhes-evento.php?id="
        . $eventoId
        . "&erro=prazo"
    );
    exit();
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

    header(
        "Location: ../pages/detalhes-evento.php?id="
        . $eventoId
        . "&erro=ja_inscrito"
    );

    exit();
}

if (!empty($erros)) {

    $_SESSION['erros_inscricao'] = $erros;

    $_SESSION['dados_inscricao'] = [
        'nome' => $nome,
        'semestre' => $semestre
    ];

    voltarFormulario(
        $eventoId,
        $origem
    );
}

try {

    $pdo->beginTransaction();

    $atualizarUsuario = $pdo->prepare("
        UPDATE usuarios
        SET nome = ?
        WHERE id = ?
    ");

    $atualizarUsuario->execute([
        $nome,
        $usuarioId
    ]);

    $sqlInscricao = $pdo->prepare("
        INSERT INTO inscricoes (
            usuario_id,
            evento_id,
            semestre
        )
        VALUES (?, ?, ?)
    ");

    $sqlInscricao->execute([
        $usuarioId,
        $eventoId,
        $semestre
    ]);

    $pdo->commit();

    $_SESSION['usuario_nome'] = $nome;

    unset($_SESSION['dados_inscricao']);

    if ($origem === 'detalhes') {

        header(
            "Location: ../pages/detalhes-evento.php?id="
            . $eventoId
            . "&sucesso=1"
        );

    } else {

        header(
            "Location: ../pages/eventos.php?sucesso=1"
        );
    }

    exit();

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($e->getCode() === '23000') {

        header(
            "Location: ../pages/detalhes-evento.php?id="
            . $eventoId
            . "&erro=ja_inscrito"
        );

        exit();
    }

    $_SESSION['erros_inscricao'] = [
        'Não foi possível concluir sua inscrição.'
    ];

    $_SESSION['dados_inscricao'] = [
        'nome' => $nome,
        'semestre' => $semestre
    ];

    voltarFormulario(
        $eventoId,
        $origem
    );
}