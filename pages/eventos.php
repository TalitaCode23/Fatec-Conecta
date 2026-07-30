<?php

session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

require_once "../config/conexao.php";

$busca = trim($_GET['busca'] ?? '');
$tipo = trim($_GET['tipo'] ?? '');

$sql = "
    SELECT
        eventos.id,
        eventos.nome,
        eventos.descricao,
        eventos.tipo,
        eventos.data_evento,
        eventos.horario,
        eventos.data_limite,
        eventos.max_participantes,
        eventos.certificado,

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

    WHERE eventos.data_evento >= CURDATE()
";

$parametros = [
    $_SESSION['usuario_id']
];

if ($busca !== '') {

    $sql .= "
        AND (
            eventos.nome LIKE ?
            OR eventos.descricao LIKE ?
        )
    ";

    $parametros[] = "%{$busca}%";
    $parametros[] = "%{$busca}%";
}

if ($tipo !== '') {

    $sql .= " AND eventos.tipo = ? ";

    $parametros[] = $tipo;
}

$sql .= "
    ORDER BY
        eventos.data_evento ASC,
        eventos.horario ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($parametros);

$eventos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sqlTipos = $pdo->query("
    SELECT DISTINCT tipo
    FROM eventos
    WHERE tipo IS NOT NULL
    AND tipo <> ''
    ORDER BY tipo
");

$tipos = $sqlTipos->fetchAll(PDO::FETCH_COLUMN);

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Eventos | FATEC Conecta</title>

    <link
        rel="stylesheet"
        href="../assets/css/dashboard.css">

    <link
        rel="stylesheet"
        href="../assets/css/eventos.css">

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

</head>

<body>

<div class="layout">

    <?php require "../includes/sidebar.php"; ?>

    <main class="conteudo">

        <?php require "../includes/header.php"; ?>

        <section class="eventos-cabecalho">

            <div>

                <span class="subtitulo">
                    Agenda acadêmica
                </span>

                <h1>Eventos disponíveis</h1>

                <p>
                    Encontre palestras, workshops, oficinas e outros eventos acadêmicos.
                </p>

            </div>

            <?php if (
                isset($_SESSION['usuario_perfil']) &&
                in_array(
                    $_SESSION['usuario_perfil'],
                    ['professor', 'coordenador']
                )
            ): ?>

                <a
                    href="cadastrar-evento.php"
                    class="botao-novo-evento">

                    <i class="bi bi-plus-circle"></i>

                    Novo evento

                </a>

            <?php endif; ?>

        </section>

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
                        echo "O prazo de inscrição para este evento terminou.";
                        break;

                    default:
                        echo "Não foi possível realizar a operação.";
                }

                ?>

            </div>

        <?php endif; ?>

        <form
            action="eventos.php"
            method="GET"
            class="filtros-eventos">

            <div class="campo-pesquisa">

                <i class="bi bi-search"></i>

                <input
                    type="text"
                    name="busca"
                    placeholder="Pesquisar evento..."
                    value="<?= htmlspecialchars($busca) ?>">

            </div>

            <select name="tipo">

                <option value="">
                    Todos os tipos
                </option>

                <?php foreach ($tipos as $tipoEvento): ?>

                    <option
                        value="<?= htmlspecialchars($tipoEvento) ?>"
                        <?= $tipo === $tipoEvento ? 'selected' : '' ?>>

                        <?= htmlspecialchars($tipoEvento) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit">

                <i class="bi bi-funnel"></i>

                Filtrar

            </button>

            <?php if ($busca !== '' || $tipo !== ''): ?>

                <a
                    href="eventos.php"
                    class="limpar-filtro">

                    Limpar filtros

                </a>

            <?php endif; ?>

        </form>

        <section class="grade-eventos">

            <?php if (count($eventos) > 0): ?>

                <?php foreach ($eventos as $evento): ?>

                    <?php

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

                    ?>

                    <article class="evento-card">

                        <div class="evento-card-topo">

                            <span class="evento-tipo">

                                <?= htmlspecialchars($evento['tipo']) ?>

                            </span>

                            <?php if ((int) $evento['certificado'] === 1): ?>

                                <span
                                    class="evento-certificado"
                                    title="Evento com certificado">

                                    <i class="bi bi-award"></i>

                                    Certificado

                                </span>

                            <?php endif; ?>

                        </div>

                        <div class="evento-card-data">

                            <div class="evento-dia">

                                <?= $dataEvento->format('d') ?>

                            </div>

                            <div>

                                <strong>

                                    <?= ucfirst(
                                        strftime(
                                            '%B',
                                            $dataEvento->getTimestamp()
                                        )
                                    ) ?>

                                </strong>

                                <span>

                                    <?= $dataEvento->format('Y') ?>

                                </span>

                            </div>

                        </div>

                        <h2>

                            <?= htmlspecialchars($evento['nome']) ?>

                        </h2>

                        <p class="evento-descricao">

                            <?= htmlspecialchars(
                                mb_strimwidth(
                                    $evento['descricao'] ?? '',
                                    0,
                                    145,
                                    '...'
                                )
                            ) ?>

                        </p>

                        <div class="evento-informacoes">

                            <span>

                                <i class="bi bi-clock"></i>

                                <?= date(
                                    'H:i',
                                    strtotime($evento['horario'])
                                ) ?>

                            </span>

                            <span>

                                <i class="bi bi-people"></i>

                                <?php if ($maxParticipantes > 0): ?>

                                    <?= $totalInscritos ?>
                                    /
                                    <?= $maxParticipantes ?>

                                <?php else: ?>

                                    <?= $totalInscritos ?>
                                    inscritos

                                <?php endif; ?>

                            </span>

                            <span>

                                <i class="bi bi-calendar-check"></i>

                                Inscrições até
                                <?= date(
                                    'd/m/Y',
                                    strtotime($evento['data_limite'])
                                ) ?>

                            </span>

                        </div>

                        <div class="evento-acoes">

                            <a
                                href="detalhes-evento.php?id=<?= (int) $evento['id'] ?>"
                                class="botao-detalhes-evento">

                                Ver detalhes

                            </a>

                            <?php if ($usuarioInscrito): ?>

                                <form
                                    action="../actions/cancelar_inscricao.php"
                                    method="POST">

                                    <input
                                        type="hidden"
                                        name="evento_id"
                                        value="<?= (int) $evento['id'] ?>">

                                    <button
                                        type="submit"
                                        class="botao-cancelar"
                                        onclick="return confirm('Deseja cancelar sua inscrição?')">

                                        Cancelar inscrição

                                    </button>

                                </form>

                            <?php elseif ($prazoEncerrado): ?>

                                <button
                                    class="botao-bloqueado"
                                    disabled>

                                    Inscrições encerradas

                                </button>

                            <?php elseif ($eventoLotado): ?>

                                <button
                                    class="botao-bloqueado"
                                    disabled>

                                    Evento lotado

                                </button>

                            <?php else: ?>

                                <form
                                    action="../actions/inscrever_evento.php"
                                    method="POST">

                                    <input
                                        type="hidden"
                                        name="evento_id"
                                        value="<?= (int) $evento['id'] ?>">

                                    <button
                                        type="submit"
                                        class="botao-inscrever">

                                        Inscrever-se

                                    </button>

                                </form>

                            <?php endif; ?>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="nenhum-evento">

                    <i class="bi bi-calendar-x"></i>

                    <h2>Nenhum evento encontrado</h2>

                    <p>
                        Não existem eventos disponíveis com os filtros informados.
                    </p>

                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

<script src="../assets/js/dashboard.js"></script>

</body>
</html>