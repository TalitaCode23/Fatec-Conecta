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
    header("Location: ../pages/dashboard.php?erro=sem_permissao");
    exit();
}

require_once "../config/conexao.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pages/coordenador/cadastrar-evento.php");
    exit();
}

$nome = trim($_POST['nome'] ?? '');
$descricao = trim($_POST['descricao'] ?? '');
$tipo = trim($_POST['tipo'] ?? '');
$dataEvento = $_POST['data_evento'] ?? '';
$horario = $_POST['horario'] ?? '';
$dataLimite = $_POST['data_limite'] ?? '';
$tipoInscricao = $_POST['tipo_inscricao'] ?? '';
$criadoPor = (int) $_SESSION['usuario_id'];

$erros = [];

if ($nome === '') {
    $erros[] = 'Informe o nome do evento.';
}

if ($tipo === '') {
    $erros[] = 'Selecione o tipo do evento.';
}

if ($dataEvento === '') {
    $erros[] = 'Informe a data do evento.';
}

if ($horario === '') {
    $erros[] = 'Informe o horário do evento.';
}

if ($dataLimite === '') {
    $erros[] = 'Informe a data limite para inscrição.';
}

$tiposInscricaoPermitidos = [
    'Simples',
    'Detalhada'
];

if (
    !in_array(
        $tipoInscricao,
        $tiposInscricaoPermitidos,
        true
    )
) {
    $erros[] = 'Selecione um tipo de inscrição válido.';
}

if (
    $dataEvento !== '' &&
    $dataLimite !== '' &&
    strtotime($dataLimite) > strtotime($dataEvento)
) {
    $erros[] = 'A data limite não pode ser posterior à data do evento.';
}

if (!empty($erros)) {

    $_SESSION['erros_evento'] = $erros;

    $_SESSION['dados_evento'] = [
        'nome' => $nome,
        'descricao' => $descricao,
        'tipo' => $tipo,
        'data_evento' => $dataEvento,
        'horario' => $horario,
        'data_limite' => $dataLimite,
        'tipo_inscricao' => $tipoInscricao
    ];

    header(
        "Location: ../pages/coordenador/cadastrar-evento.php"
    );

    exit();
}

try {

    $sql = $pdo->prepare("
        INSERT INTO eventos (
            nome,
            descricao,
            tipo,
            data_evento,
            horario,
            data_limite,
            tipo_inscricao,
            criado_por
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $sql->execute([
        $nome,
        $descricao !== '' ? $descricao : null,
        $tipo,
        $dataEvento,
        $horario,
        $dataLimite,
        $tipoInscricao,
        $criadoPor
    ]);

    unset($_SESSION['dados_evento']);

    header(
        "Location: ../pages/coordenador/cadastrar-evento.php?sucesso=1"
    );

    exit();

} catch (PDOException $e) {

    $_SESSION['erros_evento'] = [
        'Não foi possível cadastrar o evento.'
    ];

    header(
        "Location: ../pages/coordenador/cadastrar-evento.php"
    );

    exit();
}