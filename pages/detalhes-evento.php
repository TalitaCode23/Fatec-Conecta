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

/*
|--------------------------------------------------------------------------
| Buscar evento
|--------------------------------------------------------------------------
*/

$sql = $pdo->prepare("
    SELECT
        eventos.id,
        eventos.nome,
        eventos.descricao,
        eventos.tipo,
        eventos.data_evento,
        eventos.horario,
        eventos.data_limite,
        eventos.max_participantes,
        eventos.lista_espera,
        eventos.certificado,
        eventos.criado_em,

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

/*
|--------------------------------------------------------------------------
| Informações do evento
|--------------------------------------------------------------------------
*/

$dataEvento = new DateTime($evento['data_evento']);
$dataLimite = new DateTime($evento['data_limite']);

$hoje = new DateTime('today');

$prazoEncerrado = $dataLimite < $hoje;

$totalInscritos = (int) $evento['total_inscritos'];
$maxParticipantes = (int) $evento['max_participantes'];

$eventoLotado =
    $maxParticipantes > 0 &&
    $totalInscritos >= $maxParticipantes;

$usuarioInscrito =
    (int) $evento['usuario_inscrito'] > 0;

$vagasRestantes = null;

if ($maxParticipantes > 0) {
    $vagasRestantes = max(
        0,
        $maxParticipantes - $totalInscritos
    );
}

/*
|--------------------------------------------------------------------------
| Nome do mês em português
|--------------------------------------------------------------------------
*/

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

                    case 'lotado':
                        echo "Este evento atingiu o limite de participantes.";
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

                                    <?php if ($maxParticipantes > 0): ?>

                                        <?= $totalInscritos ?>
                                        de
                                        <?= $maxParticipantes ?>

                                    <?php else: ?>

                                        <?= $totalInscritos ?>
                                        inscritos

                                    <?php endif; ?>

                                </strong>

                            </div>

                        </div>

                        <div class="informacao-item">

                            <div class="informacao-icone">

                                <i class="bi bi-award"></i>

                            </div>

                            <div>

                                <span>Certificado</span>

                                <strong>

                                    <?= (int) $evento['certificado'] === 1
                                        ? 'Disponível'
                                        : 'Não disponível' ?>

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

                    <?php if ($maxParticipantes > 0): ?>

                        <div class="vagas-texto">

                            <span>Vagas preenchidas</span>

                            <strong>

                                <?= $totalInscritos ?>
                                /
                                <?= $maxParticipantes ?>

                            </strong>

                        </div>

                        <?php

                        $porcentagem = 0;

                        if ($maxParticipantes > 0) {

                            $porcentagem =
                                ($totalInscritos / $maxParticipantes) * 100;

                            $porcentagem = min(
                                100,
                                $porcentagem
                            );

                        }

                        ?>

                        <div class="barra-vagas">

                            <div
                                class="barra-vagas-preenchida"
                                style="width:<?= $porcentagem ?>%">
                            </div>

                        </div>

                        <p>

                            <?php if ($vagasRestantes > 0): ?>

                                <?= $vagasRestantes ?>

                                <?= $vagasRestantes === 1
                                    ? 'vaga restante'
                                    : 'vagas restantes' ?>

                            <?php else: ?>

                                Não existem vagas disponíveis.

                            <?php endif; ?>

                        </p>

                    <?php else: ?>

                        <div class="vagas-ilimitadas">

                            <i class="bi bi-infinity"></i>

                            <span>
                                Evento sem limite de participantes
                            </span>

                        </div>

                    <?php endif; ?>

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

                    <?php elseif ($eventoLotado): ?>

                        <div class="status-indisponivel">

                            <i class="bi bi-people-fill"></i>

                            <div>

                                <strong>Evento lotado</strong>

                                <span>
                                    Todas as vagas foram preenchidas.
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