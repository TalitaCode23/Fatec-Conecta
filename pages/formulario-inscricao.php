<?php

session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

require_once "../config/conexao.php";

$usuarioId = (int) $_SESSION['usuario_id'];

$eventoId = filter_input(
    INPUT_GET,
    'evento_id',
    FILTER_VALIDATE_INT
);

$origem = $_GET['origem'] ?? '';

if (!$eventoId) {
    header("Location: eventos.php?erro=evento");
    exit();
}

$sqlEvento = $pdo->prepare("
    SELECT
        id,
        nome,
        descricao,
        tipo,
        data_evento,
        horario,
        data_limite,
        tipo_inscricao
    FROM eventos
    WHERE id = ?
    LIMIT 1
");

$sqlEvento->execute([$eventoId]);

$evento = $sqlEvento->fetch(PDO::FETCH_ASSOC);

if (!$evento) {
    header("Location: eventos.php?erro=evento");
    exit();
}

if (($evento['tipo_inscricao'] ?? '') !== 'Detalhada') {

    header(
        "Location: detalhes-evento.php?id="
        . $eventoId
    );

    exit();
}

$hoje = date('Y-m-d');

if (
    !empty($evento['data_evento']) &&
    $evento['data_evento'] < $hoje
) {

    header(
        "Location: detalhes-evento.php?id="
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
        "Location: detalhes-evento.php?id="
        . $eventoId
        . "&erro=prazo"
    );

    exit();
}

$sqlInscrito = $pdo->prepare("
    SELECT id
    FROM inscricoes
    WHERE usuario_id = ?
      AND evento_id = ?
    LIMIT 1
");

$sqlInscrito->execute([
    $usuarioId,
    $eventoId
]);

if ($sqlInscrito->fetch()) {

    header(
        "Location: detalhes-evento.php?id="
        . $eventoId
        . "&erro=ja_inscrito"
    );

    exit();
}

$sqlUsuario = $pdo->prepare("
    SELECT
        nome,
        email
    FROM usuarios
    WHERE id = ?
    LIMIT 1
");

$sqlUsuario->execute([$usuarioId]);

$usuario = $sqlUsuario->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {

    session_destroy();

    header("Location: login.php");
    exit();
}

$erros = $_SESSION['erros_inscricao'] ?? [];
$dados = $_SESSION['dados_inscricao'] ?? [];

unset($_SESSION['erros_inscricao']);
unset($_SESSION['dados_inscricao']);

$nome = $dados['nome'] ?? $usuario['nome'];
$semestreSelecionado = $dados['semestre'] ?? '';

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Inscrição | FATEC Conecta
    </title>

    <link
        rel="stylesheet"
        href="../assets/css/dashboard.css">

    <link
        rel="stylesheet"
        href="../assets/css/formulario-inscricao.css">

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

</head>

<body>

<div class="layout">

    <?php include("../includes/sidebar.php"); ?>

    <main class="conteudo">

        <?php include("../includes/header.php"); ?>

        <div class="navegacao-voltar">

            <a
                href="detalhes-evento.php?id=<?= $eventoId ?>">

                <i class="bi bi-arrow-left"></i>

                Voltar para o evento

            </a>

        </div>

        <section class="cabecalho-inscricao">

            <span class="pagina-etiqueta">
                Inscrição detalhada
            </span>

            <h1>
                Complete sua inscrição
            </h1>

            <p>
                Preencha os dados solicitados para participar do evento.
            </p>

        </section>

        <?php if (!empty($erros)): ?>

            <div class="mensagem erro">

                <i class="bi bi-exclamation-circle"></i>

                <div>

                    <?php foreach ($erros as $erro): ?>

                        <p>
                            <?= htmlspecialchars($erro) ?>
                        </p>

                    <?php endforeach; ?>

                </div>

            </div>

        <?php endif; ?>

        <section class="inscricao-layout">

            <article class="evento-resumo-card">

                <span class="evento-tipo">

                    <?= htmlspecialchars(
                        $evento['tipo'] ?? 'Evento'
                    ) ?>

                </span>

                <h2>

                    <?= htmlspecialchars($evento['nome']) ?>

                </h2>

                <p>

                    <?= htmlspecialchars(
                        $evento['descricao']
                        ?? 'Evento sem descrição.'
                    ) ?>

                </p>

                <div class="evento-resumo-dados">

                    <div>

                        <i class="bi bi-calendar3"></i>

                        <span>

                            <?= date(
                                'd/m/Y',
                                strtotime($evento['data_evento'])
                            ) ?>

                        </span>

                    </div>

                    <div>

                        <i class="bi bi-clock"></i>

                        <span>

                            <?= date(
                                'H:i',
                                strtotime($evento['horario'])
                            ) ?>

                        </span>

                    </div>

                    <div>

                        <i class="bi bi-calendar-check"></i>

                        <span>

                            Inscrições até

                            <?= date(
                                'd/m/Y',
                                strtotime($evento['data_limite'])
                            ) ?>

                        </span>

                    </div>

                </div>

            </article>

            <form
                action="../actions/finalizar_inscricao.php"
                method="POST"
                class="formulario-inscricao">

                <input
                    type="hidden"
                    name="evento_id"
                    value="<?= $eventoId ?>">

                <input
                    type="hidden"
                    name="origem"
                    value="<?= htmlspecialchars($origem) ?>">

                <div class="formulario-topo">

                    <div class="formulario-icone">

                        <i class="bi bi-person-check"></i>

                    </div>

                    <div>

                        <h2>Dados do participante</h2>

                        <p>
                            Informe seu nome completo e semestre atual.
                        </p>

                    </div>

                </div>

                <div class="campo-formulario">

                    <label for="nome">
                        Nome completo
                    </label>

                    <div class="input-container">

                        <i class="bi bi-person"></i>

                        <input
                            type="text"
                            id="nome"
                            name="nome"
                            maxlength="150"
                            value="<?= htmlspecialchars($nome) ?>"
                            required>

                    </div>

                </div>

                <div class="campo-formulario">

                    <label for="semestre">
                        Semestre
                    </label>

                    <div class="input-container select-container">

                        <i class="bi bi-mortarboard"></i>

                        <select
                            id="semestre"
                            name="semestre"
                            required>

                            <option value="">
                                Selecione seu semestre
                            </option>

                            <?php for ($i = 1; $i <= 6; $i++): ?>

                                <?php
                                $valorSemestre = $i . 'º semestre';
                                ?>

                                <option
                                    value="<?= $valorSemestre ?>"
                                    <?= $semestreSelecionado === $valorSemestre
                                        ? 'selected'
                                        : '' ?>>

                                    <?= $valorSemestre ?>

                                </option>

                            <?php endfor; ?>

                        </select>

                    </div>

                </div>

                <div class="dados-conta">

                    <i class="bi bi-envelope"></i>

                    <div>

                        <span>E-mail institucional</span>

                        <strong>

                            <?= htmlspecialchars($usuario['email']) ?>

                        </strong>

                    </div>

                </div>

                <div class="aviso-inscricao">

                    <i class="bi bi-info-circle"></i>

                    <p>
                        Sua inscrição ficará vinculada à sua conta e poderá ser consultada em Minhas Inscrições.
                    </p>

                </div>

                <div class="formulario-acoes">

                    <a
                        href="detalhes-evento.php?id=<?= $eventoId ?>"
                        class="botao-cancelar">

                        Cancelar

                    </a>

                    <button
                        type="submit"
                        class="botao-confirmar">

                        <i class="bi bi-check-circle"></i>

                        Confirmar inscrição

                    </button>

                </div>

            </form>

        </section>

    </main>

</div>

</body>

</html>