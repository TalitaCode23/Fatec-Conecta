<?php

session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/conexao.php";

$usuarioId = (int) $_SESSION['usuario_id'];

/*
|--------------------------------------------------------------------------
| Buscar inscrições do usuário
|--------------------------------------------------------------------------
*/

$sql = $pdo->prepare("
    SELECT
        i.id AS inscricao_id,
        i.evento_id,
        i.data_inscricao,

        e.nome,
        e.descricao,
        e.tipo,
        e.local,
        e.data_evento,
        e.horario,
        e.data_limite,
        e.certificado,
        e.imagem

    FROM inscricoes AS i

    INNER JOIN eventos AS e
        ON e.id = i.evento_id

    WHERE i.usuario_id = ?

    ORDER BY
        CASE
            WHEN e.data_evento >= CURDATE() THEN 0
            ELSE 1
        END,
        e.data_evento ASC,
        e.horario ASC
");

$sql->execute([$usuarioId]);

$inscricoes = $sql->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Estatísticas
|--------------------------------------------------------------------------
*/

$totalInscricoes = count($inscricoes);
$totalFuturos = 0;
$totalConcluidos = 0;
$totalCertificados = 0;

$hoje = new DateTime('today');

foreach ($inscricoes as $inscricao) {

    $dataEvento = new DateTime($inscricao['data_evento']);

    if ($dataEvento >= $hoje) {
        $totalFuturos++;
    } else {
        $totalConcluidos++;
    }

    if (
        $dataEvento < $hoje &&
        (int) $inscricao['certificado'] === 1
    ) {
        $totalCertificados++;
    }
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Minhas Inscrições | FATEC Conecta</title>

    <link
        rel="stylesheet"
        href="../assets/css/dashboard.css">

    <link
        rel="stylesheet"
        href="../assets/css/minhas-inscricoes.css">

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

</head>

<body>

<div class="layout">

    <?php require "../includes/sidebar.php"; ?>

    <main class="conteudo">

        <?php require "../includes/header.php"; ?>

        <section class="cabecalho-pagina">

            <div>

                <span class="pagina-etiqueta">
                    Área do aluno
                </span>

                <h1>Minhas Inscrições</h1>

                <p>
                    Acompanhe os eventos em que você está inscrito.
                </p>

            </div>

        </section>

        <?php if (isset($_GET['cancelado'])): ?>

            <div class="mensagem sucesso">

                <i class="bi bi-check-circle"></i>

                Inscrição cancelada com sucesso.

            </div>

        <?php endif; ?>

        <?php if (isset($_GET['erro'])): ?>

            <div class="mensagem erro">

                <i class="bi bi-exclamation-circle"></i>

                Não foi possível realizar a operação.

            </div>

        <?php endif; ?>

        <section class="resumo-inscricoes">

            <article class="resumo-card">

                <div class="resumo-icone">

                    <i class="bi bi-ticket-perforated"></i>

                </div>

                <div>

                    <span>Total de inscrições</span>

                    <strong>
                        <?= $totalInscricoes ?>
                    </strong>

                </div>

            </article>

            <article class="resumo-card">

                <div class="resumo-icone">

                    <i class="bi bi-calendar-check"></i>

                </div>

                <div>

                    <span>Próximos eventos</span>

                    <strong>
                        <?= $totalFuturos ?>
                    </strong>

                </div>

            </article>

            <article class="resumo-card">

                <div class="resumo-icone">

                    <i class="bi bi-check2-circle"></i>

                </div>

                <div>

                    <span>Eventos concluídos</span>

                    <strong>
                        <?= $totalConcluidos ?>
                    </strong>

                </div>

            </article>

            <article class="resumo-card">

                <div class="resumo-icone">

                    <i class="bi bi-award"></i>

                </div>

                <div>

                    <span>Certificados</span>

                    <strong>
                        <?= $totalCertificados ?>
                    </strong>

                </div>

            </article>

        </section>

        <?php if (empty($inscricoes)): ?>

            <section class="estado-vazio">

                <div class="estado-vazio-icone">

                    <i class="bi bi-calendar2-x"></i>

                </div>

                <h2>Você ainda não possui inscrições</h2>

                <p>
                    Explore os eventos disponíveis e faça sua primeira inscrição.
                </p>

                <a
                    href="eventos.php"
                    class="botao-explorar">

                    <i class="bi bi-search"></i>

                    Explorar eventos

                </a>

            </section>

        <?php else: ?>

            <section class="lista-inscricoes">

                <?php foreach ($inscricoes as $inscricao): ?>

                    <?php

                    $dataEvento = new DateTime(
                        $inscricao['data_evento']
                    );

                    $eventoFinalizado =
                        $dataEvento < $hoje;

                    $podeCancelar =
                        !$eventoFinalizado;

                    $imagemEvento =
                        !empty($inscricao['imagem'])
                        ? "../uploads/eventos/"
                            . htmlspecialchars($inscricao['imagem'])
                        : null;

                    ?>

                    <article class="inscricao-evento-card">

                        <div class="evento-imagem">

                            <?php if ($imagemEvento): ?>

                                <img
                                    src="<?= $imagemEvento ?>"
                                    alt="<?= htmlspecialchars($inscricao['nome']) ?>">

                            <?php else: ?>

                                <div class="evento-sem-imagem">

                                    <i class="bi bi-calendar-event"></i>

                                </div>

                            <?php endif; ?>

                            <span class="evento-tipo">

                                <?= htmlspecialchars($inscricao['tipo']) ?>

                            </span>

                        </div>

                        <div class="evento-card-conteudo">

                            <div class="evento-card-topo">

                                <div>

                                    <h2>

                                        <?= htmlspecialchars(
                                            $inscricao['nome']
                                        ) ?>

                                    </h2>

                                    <span class="data-inscricao">

                                        Inscrição realizada em

                                        <?= !empty($inscricao['data_inscricao'])
                                            ? date(
                                                'd/m/Y',
                                                strtotime(
                                                    $inscricao['data_inscricao']
                                                )
                                            )
                                            : 'data não informada' ?>

                                    </span>

                                </div>

                                <?php if ($eventoFinalizado): ?>

                                    <span class="status-evento finalizado">

                                        <i class="bi bi-check-circle"></i>

                                        Finalizado

                                    </span>

                                <?php else: ?>

                                    <span class="status-evento confirmado">

                                        <i class="bi bi-check-circle-fill"></i>

                                        Confirmada

                                    </span>

                                <?php endif; ?>

                            </div>

                            <div class="evento-informacoes">

                                <div class="evento-informacao">

                                    <i class="bi bi-calendar3"></i>

                                    <div>

                                        <span>Data</span>

                                        <strong>

                                            <?= date(
                                                'd/m/Y',
                                                strtotime(
                                                    $inscricao['data_evento']
                                                )
                                            ) ?>

                                        </strong>

                                    </div>

                                </div>

                                <div class="evento-informacao">

                                    <i class="bi bi-clock"></i>

                                    <div>

                                        <span>Horário</span>

                                        <strong>

                                            <?= date(
                                                'H:i',
                                                strtotime(
                                                    $inscricao['horario']
                                                )
                                            ) ?>

                                        </strong>

                                    </div>

                                </div>

                                <div class="evento-informacao">

                                    <i class="bi bi-geo-alt"></i>

                                    <div>

                                        <span>Local</span>

                                        <strong>

                                            <?= htmlspecialchars(
                                                $inscricao['local']
                                                ?? 'Não informado'
                                            ) ?>

                                        </strong>

                                    </div>

                                </div>

                                <div class="evento-informacao">

                                    <i class="bi bi-award"></i>

                                    <div>

                                        <span>Certificado</span>

                                        <strong>

                                            <?= (int) $inscricao['certificado'] === 1
                                                ? 'Disponível'
                                                : 'Não disponível' ?>

                                        </strong>

                                    </div>

                                </div>

                            </div>

                            <div class="evento-card-acoes">

                                <a
                                    href="detalhes-evento.php?id=<?= (int) $inscricao['evento_id'] ?>"
                                    class="botao-detalhes">

                                    <i class="bi bi-eye"></i>

                                    Ver detalhes

                                </a>

                                <?php if ($podeCancelar): ?>

                                    <form
                                        action="../actions/cancelar_inscricao.php"
                                        method="POST">

                                        <input
                                            type="hidden"
                                            name="evento_id"
                                            value="<?= (int) $inscricao['evento_id'] ?>">

                                        <input
                                            type="hidden"
                                            name="origem"
                                            value="minhas-inscricoes">

                                        <button
                                            type="submit"
                                            class="botao-cancelar"
                                            onclick="return confirm('Deseja realmente cancelar esta inscrição?')">

                                            <i class="bi bi-x-circle"></i>

                                            Cancelar inscrição

                                        </button>

                                    </form>

                                <?php elseif (
                                    (int) $inscricao['certificado'] === 1
                                ): ?>

                                    <button
                                        type="button"
                                        class="botao-certificado"
                                        disabled>

                                        <i class="bi bi-award"></i>

                                        Certificado em breve

                                    </button>

                                <?php endif; ?>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </section>

        <?php endif; ?>

    </main>

</div>

</body>

</html>