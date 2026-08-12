<?php

session_start();

require_once "../../config/conexao.php";

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../login.php");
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
    header("Location: ../dashboard.php?erro=sem_permissao");
    exit();
}

$eventoId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$eventoId) {
    header("Location: gerenciar-eventos.php?erro=evento");
    exit();
}

$sqlEvento = $pdo->prepare("
    SELECT
        id,
        nome,
        tipo,
        data_evento,
        horario,
        certificado
    FROM eventos
    WHERE id = ?
    LIMIT 1
");

$sqlEvento->execute([$eventoId]);

$evento = $sqlEvento->fetch(PDO::FETCH_ASSOC);

if (!$evento) {
    header("Location: gerenciar-eventos.php?erro=evento");
    exit();
}

$sqlInscritos = $pdo->prepare("
    SELECT
        i.id AS inscricao_id,
        i.usuario_id,
        i.semestre,
        i.presenca,
        i.presenca_registrada_em,
        i.tipo_confirmacao,

        u.nome,
        u.email

    FROM inscricoes AS i

    INNER JOIN usuarios AS u
        ON u.id = i.usuario_id

    WHERE i.evento_id = ?

    ORDER BY u.nome ASC
");

$sqlInscritos->execute([$eventoId]);

$inscritos = $sqlInscritos->fetchAll(PDO::FETCH_ASSOC);

$totalInscritos = count($inscritos);

$totalPresentes = 0;

foreach ($inscritos as $inscrito) {

    if ((int) $inscrito['presenca'] === 1) {
        $totalPresentes++;
    }
}

$totalPendentes =
    $totalInscritos - $totalPresentes;

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Controle de Presença | FATEC Conecta
    </title>

    <link
        rel="stylesheet"
        href="../../assets/css/dashboard.css">

    <link
        rel="stylesheet"
        href="../../assets/css/coordenador.css">

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

</head>

<body>

<div class="layout">

    <?php include("../../includes/sidebar.php"); ?>

    <main class="conteudo">

        <?php include("../../includes/header.php"); ?>

        <div class="voltar-pagina">

            <a
                href="gerenciar-inscricoes.php?id=<?= $eventoId ?>">

                <i class="bi bi-arrow-left"></i>

                Voltar para inscritos

            </a>

        </div>

        <section class="presenca-cabecalho">

            <div>

                <span class="page-subtitle">
                    Controle do evento
                </span>

                <h1>
                    Controle de Presença
                </h1>

                <p>
                    Registre manualmente a presença dos participantes.
                </p>

            </div>

        </section>

        <?php if (isset($_GET['sucesso'])): ?>

            <div class="mensagem sucesso">

                <i class="bi bi-check-circle"></i>

                Presença atualizada com sucesso.

            </div>

        <?php endif; ?>

        <?php if (isset($_GET['todos'])): ?>

            <div class="mensagem sucesso">

                <i class="bi bi-check-circle"></i>

                Todos os participantes foram marcados como presentes.

            </div>

        <?php endif; ?>

        <?php if (isset($_GET['erro'])): ?>

            <div class="mensagem erro">

                <i class="bi bi-exclamation-circle"></i>

                Não foi possível atualizar a presença.

            </div>

        <?php endif; ?>

        <section class="presenca-evento">

            <div>

                <span class="evento-etiqueta">

                    <?= htmlspecialchars(
                        $evento['tipo'] ?? 'Evento'
                    ) ?>

                </span>

                <h2>

                    <?= htmlspecialchars(
                        $evento['nome']
                    ) ?>

                </h2>

            </div>

            <div class="presenca-evento-dados">

                <span>

                    <i class="bi bi-calendar3"></i>

                    <?= date(
                        'd/m/Y',
                        strtotime($evento['data_evento'])
                    ) ?>

                </span>

                <span>

                    <i class="bi bi-clock"></i>

                    <?= date(
                        'H:i',
                        strtotime($evento['horario'])
                    ) ?>

                </span>

                <?php if (
                    (int) $evento['certificado'] === 1
                ): ?>

                    <span class="evento-com-certificado">

                        <i class="bi bi-award"></i>

                        Evento com certificado

                    </span>

                <?php endif; ?>

            </div>

        </section>

        <section class="cards-presenca">

            <article class="card-presenca">

                <span>Inscritos</span>

                <strong>
                    <?= $totalInscritos ?>
                </strong>

            </article>

            <article class="card-presenca">

                <span>Presentes</span>

                <strong>
                    <?= $totalPresentes ?>
                </strong>

            </article>

            <article class="card-presenca">

                <span>Pendentes</span>

                <strong>
                    <?= $totalPendentes ?>
                </strong>

            </article>

        </section>

        <?php if ($totalInscritos > 0): ?>

            <div class="acoes-presenca">

                <form
                    action="../../actions/marcar-todos-presentes.php"
                    method="POST">

                    <input
                        type="hidden"
                        name="evento_id"
                        value="<?= $eventoId ?>">

                    <button
                        type="submit"
                        class="botao-marcar-todos"
                        onclick="return confirm('Deseja marcar todos os inscritos como presentes?')">

                        <i class="bi bi-check2-all"></i>

                        Marcar todos como presentes

                    </button>

                </form>
                <a
                   href="lista-chamada.php?id=<?= $eventoId ?>"
                   class="botao-lista-chamada">

                     <i class="bi bi-printer"></i>

                   Imprimir Lista de Chamada
                </a>
            </div>

        <?php endif; ?>

        <section class="tabela-container">

            <table class="tabela-eventos tabela-presenca">

                <thead>

                    <tr>

                        <th>Aluno</th>

                        <th>Semestre</th>

                        <th>Status</th>

                        <th>Registro</th>

                        <th>Ação</th>

                    </tr>

                </thead>

                <tbody>

                <?php if (!empty($inscritos)): ?>

                    <?php foreach (
                        $inscritos as $inscrito
                    ): ?>

                        <?php

                        $presente =
                            (int) $inscrito['presenca'] === 1;

                        ?>

                        <tr>

                            <td>

                                <div class="aluno-presenca">

                                    <strong>

                                        <?= htmlspecialchars(
                                            $inscrito['nome']
                                        ) ?>

                                    </strong>

                                    <span>

                                        <?= htmlspecialchars(
                                            $inscrito['email']
                                        ) ?>

                                    </span>

                                </div>

                            </td>

                            <td>

                                <?php if (
                                    !empty($inscrito['semestre'])
                                ): ?>

                                    <span class="semestre-badge">

                                        <?= htmlspecialchars(
                                            $inscrito['semestre']
                                        ) ?>

                                    </span>

                                <?php else: ?>

                                    <span class="semestre-nao-informado">

                                        Não informado

                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <?php if ($presente): ?>

                                    <span class="status-presenca presente">

                                        <i class="bi bi-check-circle-fill"></i>

                                        Presente

                                    </span>

                                <?php else: ?>

                                    <span class="status-presenca ausente">

                                        <i class="bi bi-circle"></i>

                                        Pendente

                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <?php if (
                                    !empty(
                                        $inscrito['presenca_registrada_em']
                                    )
                                ): ?>

                                    <div class="registro-presenca">

                                        <span>

                                            <?= date(
                                                'd/m/Y H:i',
                                                strtotime(
                                                    $inscrito['presenca_registrada_em']
                                                )
                                            ) ?>

                                        </span>

                                        <?php if (
                                            !empty(
                                                $inscrito['tipo_confirmacao']
                                            )
                                        ): ?>

                                            <small>

                                                <?= $inscrito['tipo_confirmacao'] === 'QR_CODE'
                                                    ? 'QR Code'
                                                    : 'Manual' ?>

                                            </small>

                                        <?php endif; ?>

                                    </div>

                                <?php else: ?>

                                    <span class="sem-registro">
                                        —
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <form
                                    action="../../actions/atualizar-presenca.php"
                                    method="POST">

                                    <input
                                        type="hidden"
                                        name="evento_id"
                                        value="<?= $eventoId ?>">

                                    <input
                                        type="hidden"
                                        name="inscricao_id"
                                        value="<?= (int) $inscrito['inscricao_id'] ?>">

                                    <input
                                        type="hidden"
                                        name="presenca"
                                        value="<?= $presente ? 0 : 1 ?>">

                                    <?php if ($presente): ?>

                                        <button
                                            type="submit"
                                            class="botao-remover-presenca"
                                            title="Remover presença">

                                            <i class="bi bi-x-lg"></i>

                                        </button>

                                    <?php else: ?>

                                        <button
                                            type="submit"
                                            class="botao-confirmar-presenca"
                                            title="Marcar presença">

                                            <i class="bi bi-check-lg"></i>

                                        </button>

                                    <?php endif; ?>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td
                            colspan="5"
                            class="tabela-vazia">

                            <div>

                                <i
                                    class="bi bi-person-x tabela-vazia-bootstrap">
                                </i>

                                <strong>
                                    Nenhum inscrito
                                </strong>

                                <p>
                                    Este evento ainda não possui participantes.
                                </p>

                            </div>

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </section>

    </main>

</div>

</body>

</html>