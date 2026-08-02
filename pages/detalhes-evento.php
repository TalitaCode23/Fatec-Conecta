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
    'id',
    FILTER_VALIDATE_INT
);

if (!$eventoId) {
    header("Location: eventos.php?erro=evento");
    exit();
}

$sql = $pdo->prepare("
    SELECT
        eventos.id,
        eventos.nome,
        eventos.descricao,
        eventos.tipo,
        eventos.data_evento,
        eventos.horario,
        eventos.data_limite,
        eventos.tipo_inscricao,
        usuarios.nome AS responsavel,

        (
            SELECT COUNT(*)
            FROM inscricoes
            WHERE inscricoes.evento_id = eventos.id
        ) AS total_inscritos,

        (
            SELECT COUNT(*)
            FROM inscricoes
            WHERE inscricoes.evento_id = eventos.id
              AND inscricoes.usuario_id = ?
        ) AS usuario_inscrito

    FROM eventos

    LEFT JOIN usuarios
        ON usuarios.id = eventos.criado_por

    WHERE eventos.id = ?
    LIMIT 1
");

$sql->execute([
    $usuarioId,
    $eventoId
]);

$evento = $sql->fetch(PDO::FETCH_ASSOC);

if (!$evento) {
    header("Location: eventos.php?erro=evento");
    exit();
}

$dataEvento = new DateTime($evento['data_evento']);
$dataLimite = new DateTime($evento['data_limite']);
$hoje = new DateTime('today');

$prazoEncerrado = $dataLimite < $hoje;
$totalInscritos = (int) $evento['total_inscritos'];
$usuarioInscrito = (int) $evento['usuario_inscrito'] > 0;

$meses = [
    1 => 'janeiro',
    2 => 'fevereiro',
    3 => 'março',
    4 => 'abril',
    5 => 'maio',
    6 => 'junho',
    7 => 'julho',
    8 => 'agosto',
    9 => 'setembro',
    10 => 'outubro',
    11 => 'novembro',
    12 => 'dezembro'
];

$mesEvento = $meses[(int) $dataEvento->format('n')];

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($evento['nome']) ?>
        | FATEC Conecta
    </title>

    <link
        rel="stylesheet"
        href="../assets/css/dashboard.css">

    <link
        rel="stylesheet"
        href="../assets/css/detalhes-evento.css">

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

</head>

<body>

<div class="layout">

    <?php require "../includes/sidebar.php"; ?>

    <main class="conteudo">

        <?php require "../includes/header.php"; ?>

        <div class="navegacao-voltar">

            <a href="eventos.php">

                <i class="bi bi-arrow-left"></i>

                Voltar para eventos

            </a>

        </div>

        <?php if (isset($_GET['sucesso'])): ?>

            <div class="mensagem sucesso">

                <i class="bi bi-check-circle"></i>

                Inscrição realizada com sucesso.

            </div>

        <?php endif; ?>

        <?php if (isset($_GET['cancelado'])): ?>

            <div class="mensagem sucesso">

                <i class="bi bi-check-circle"></i>

                Inscrição cancelada com sucesso.

            </div>

        <?php endif; ?>

        <?php if (isset($_GET['erro'])): ?>

            <div class="mensagem erro">

                <i class="bi bi-exclamation-circle"></i>

                <?php

                switch ($_GET['erro']) {

                    case 'ja_inscrito':
                        echo "Você já está inscrito neste evento.";
                        break;

                    case 'prazo':
                        echo "O prazo de inscrição deste evento terminou.";
                        break;

                    default:
                        echo "Não foi possível realizar a operação.";
                }

                ?>

            </div>

        <?php endif; ?>

        <section class="evento-banner">

            <div class="evento-banner-conteudo">

                <span class="evento-tipo">

                    <?= htmlspecialchars($evento['tipo']) ?>

                </span>

                <h1>

                    <?= htmlspecialchars($evento['nome']) ?>

                </h1>

                <p>

                    <i class="bi bi-calendar3"></i>

                    <?= $dataEvento->format('d') ?>
                    de
                    <?= $mesEvento ?>
                    de
                    <?= $dataEvento->format('Y') ?>

                    às

                    <?= date(
                        'H:i',
                        strtotime($evento['horario'])
                    ) ?>

                </p>

            </div>

            <div class="evento-banner-icone">

                <i class="bi bi-calendar-event"></i>

            </div>

        </section>

        <section class="detalhes-grid">

            <div class="detalhes-principal">

                <article class="painel-evento">

                    <div class="painel-titulo">

                        <i class="bi bi-file-text"></i>

                        <h2>Sobre o evento</h2>

                    </div>

                    <div class="evento-descricao-completa">

                        <?php if (!empty($evento['descricao'])): ?>

                            <?= nl2br(
                                htmlspecialchars($evento['descricao'])
                            ) ?>

                        <?php else: ?>

                            <p>
                                Este evento ainda não possui uma descrição cadastrada.
                            </p>

                        <?php endif; ?>

                    </div>

                </article>

                <article class="painel-evento">

                    <div class="painel-titulo">

                        <i class="bi bi-info-circle"></i>

                        <h2>Informações importantes</h2>

                    </div>

                    <div class="informacoes-grade">

                        <div class="informacao-item">

                            <div class="informacao-icone">
                                <i class="bi bi-calendar3"></i>
                            </div>

                            <div>
                                <span>Data do evento</span>
                                <strong>
                                    <?= date(
                                        'd/m/Y',
                                        strtotime($evento['data_evento'])
                                    ) ?>
                                </strong>
                            </div>

                        </div>

                        <div class="informacao-item">

                            <div class="informacao-icone">
                                <i class="bi bi-clock"></i>
                            </div>

                            <div>
                                <span>Horário</span>
                                <strong>
                                    <?= date(
                                        'H:i',
                                        strtotime($evento['horario'])
                                    ) ?>
                                </strong>
                            </div>

                        </div>

                        <div class="informacao-item">

                            <div class="informacao-icone">
                                <i class="bi bi-calendar-check"></i>
                            </div>

                            <div>
                                <span>Prazo de inscrição</span>
                                <strong>
                                    <?= date(
                                        'd/m/Y',
                                        strtotime($evento['data_limite'])
                                    ) ?>
                                </strong>
                            </div>

                        </div>

                        <div class="informacao-item">

                            <div class="informacao-icone">
                                <i class="bi bi-person-badge"></i>
                            </div>

                            <div>
                                <span>Responsável</span>
                                <strong>
                                    <?= htmlspecialchars(
                                        $evento['responsavel']
                                        ?? 'Não informado'
                                    ) ?>
                                </strong>
                            </div>

                        </div>

                        <div class="informacao-item">

                            <div class="informacao-icone">
                                <i class="bi bi-people"></i>
                            </div>

                            <div>
                                <span>Participantes</span>
                                <strong>
                                    <?= $totalInscritos ?>
                                    <?= $totalInscritos === 1
                                        ? 'inscrito'
                                        : 'inscritos' ?>
                                </strong>
                            </div>

                        </div>

                        <div class="informacao-item">

                            <div class="informacao-icone">
                                <i class="bi bi-ui-checks"></i>
                            </div>

                            <div>
                                <span>Tipo de inscrição</span>
                                <strong>
                                    <?= htmlspecialchars(
                                        $evento['tipo_inscricao']
                                    ) ?>
                                </strong>
                            </div>

                        </div>

                    </div>

                </article>

            </div>

            <aside class="inscricao-card">

                <div class="inscricao-card-topo">

                    <i class="bi bi-ticket-perforated"></i>

                    <div>

                        <span>Inscrição</span>

                        <h2>Participe deste evento</h2>

                    </div>

                </div>

                <div class="vagas-informacao">

                    <div class="vagas-ilimitadas">

                        <i class="bi bi-people"></i>

                        <span>
                            <?= $totalInscritos ?>
                            <?= $totalInscritos === 1
                                ? 'participante inscrito'
                                : 'participantes inscritos' ?>
                        </span>

                    </div>

                </div>

                <div class="inscricao-status">

                    <?php if ($usuarioInscrito): ?>

                        <div class="status-inscrito">

                            <i class="bi bi-check-circle-fill"></i>

                            <div>

                                <strong>Inscrição confirmada</strong>

                                <span>
                                    Você está participando deste evento.
                                </span>

                            </div>

                        </div>

                        <form
                            action="../actions/cancelar_inscricao.php"
                            method="POST">

                            <input
                                type="hidden"
                                name="evento_id"
                                value="<?= (int) $evento['id'] ?>">

                            <input
                                type="hidden"
                                name="origem"
                                value="detalhes">

                            <button
                                type="submit"
                                class="botao-cancelar-inscricao"
                                onclick="return confirm('Deseja realmente cancelar sua inscrição?')">

                                <i class="bi bi-x-circle"></i>

                                Cancelar inscrição

                            </button>

                        </form>

                    <?php elseif ($prazoEncerrado): ?>

                        <div class="status-indisponivel">

                            <i class="bi bi-calendar-x"></i>

                            <div>

                                <strong>Inscrições encerradas</strong>

                                <span>
                                    O prazo deste evento terminou.
                                </span>

                            </div>

                        </div>

                    <?php else: ?>

                        <form
                            action="../actions/inscrever_evento.php"
                            method="POST">

                            <input
                                type="hidden"
                                name="evento_id"
                                value="<?= (int) $evento['id'] ?>">

                            <input
                                type="hidden"
                                name="origem"
                                value="detalhes">

                            <button
                                type="submit"
                                class="botao-confirmar-inscricao">

                                <i class="bi bi-check-circle"></i>

                                Confirmar inscrição

                            </button>

                        </form>

                    <?php endif; ?>

                </div>

                <div class="inscricao-observacao">

                    <i class="bi bi-shield-check"></i>

                    <p>
                        Sua inscrição ficará vinculada à sua conta do FATEC Conecta.
                    </p>

                </div>

            </aside>

        </section>

    </main>

</div>

</body>

</html>