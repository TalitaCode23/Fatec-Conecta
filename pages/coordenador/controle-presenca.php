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
$sqlQrSalas = $pdo->prepare("
    SELECT
        id,
        sala,
        ativa,
        token_expira_em
    FROM presenca_qr_salas
    WHERE evento_id = ?
    ORDER BY
        CASE sala
            WHEN 'Sala 10' THEN 1
            WHEN 'Sala 11' THEN 2
            WHEN 'Lab 1' THEN 3
            WHEN 'Lab 2' THEN 4
            WHEN 'Lab 8' THEN 5
            WHEN 'Lab 9' THEN 6
            WHEN 'Anfiteatro' THEN 7
            ELSE 8
        END
");

$sqlQrSalas->execute([
    $eventoId
]);

$qrSalas = $sqlQrSalas->fetchAll(
    PDO::FETCH_ASSOC
);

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

        <?php if (isset($_GET['qr_ativado'])): ?>

    <div class="mensagem sucesso">

        <i class="bi bi-check-circle"></i>

        QrCodes ativados com sucesso.

    </div>

<?php endif; ?>

<?php if (
    isset($_GET['erro_qr']) &&
    $_GET['erro_qr'] === 'salas'
): ?>

    <div class="mensagem erro">

        <i class="bi bi-exclamation-circle"></i>

        Selecione pelo menos uma sala.

    </div>

<?php elseif (isset($_GET['erro_qr'])): ?>

    <div class="mensagem erro">

        <i class="bi bi-exclamation-circle"></i>

        Não foi possível ativar os QR Codes.

    </div>

<?php endif; ?>

<?php if (isset($_GET['qr_encerrado'])): ?>

    <div class="mensagem sucesso">

        <i class="bi bi-check-circle"></i>

        QrCodes encerrados com sucesso.

    </div>

<?php endif; ?>

<?php if (isset($_GET['certificados'])): ?>

    <div class="mensagem sucesso">

        <i class="bi bi-award"></i>

        Certificados gerados com sucesso.

    </div>

<?php endif; ?>

<?php if (
    isset($_GET['erro_certificado']) &&
    $_GET['erro_certificado'] === 'sem_presentes'
): ?>

    <div class="mensagem erro">

        <i class="bi bi-exclamation-circle"></i>

        Nenhum aluno possui presença confirmada.

    </div>

<?php elseif (isset($_GET['erro_certificado'])): ?>

    <div class="mensagem erro">

        <i class="bi bi-exclamation-circle"></i>

        Não foi possível gerar os certificados.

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
                <a
                   href="lista-chamada.php?id=<?= $eventoId ?>"
                   class="botao-lista-chamada">

                   <i class="bi bi-printer"></i>

                   Lista de Chamada

                </a>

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
            </div>

        <?php endif; ?>

        <?php if (
    (int) $evento['certificado'] === 1 &&
    $totalPresentes > 0
): ?>

    <form
        action="../../actions/gerar-certificados.php"
        method="POST">

        <input
            type="hidden"
            name="evento_id"
            value="<?= $eventoId ?>">

        <button
            type="submit"
            class="botao-gerar-certificados"
            onclick="return confirm('Deseja gerar os certificados dos alunos presentes?')">

            <i class="bi bi-award"></i>

            Gerar Certificados

        </button>

    </form>

<?php endif; ?>

<section class="qr-presenca-container">

    <div class="qr-presenca-cabecalho">

        <div class="qr-presenca-titulo">

            <div class="qr-presenca-icone">

                <i class="bi bi-qr-code"></i>

            </div>

            <div>

                <h2>
                    Presença por QR Code
                </h2>

                <p>
                    Selecione as salas onde o QR Code
                    será disponibilizado.
                </p>

            </div>

        </div>

    </div>


    <form
        action="../../actions/ativar-qr-presenca.php"
        method="POST"
        id="formQrPresenca">

        <input
            type="hidden"
            name="evento_id"
            value="<?= $eventoId ?>">


        <div class="qr-salas-titulo">

            <div>

                <strong>
                    Salas disponíveis
                </strong>

                <small>
                    Você pode selecionar mais de uma sala.
                </small>

            </div>

            <span>
                QR dinâmico • 120 segundos
            </span>

        </div>


        <div class="grade-salas-qr">

            <?php

            $salasDisponiveis = [
                'Sala 10',
                'Sala 11',
                'Lab 1',
                'Lab 2',
                'Lab 8',
                'Lab 9',
                'Anfiteatro'
            ];

            ?>

            <?php foreach (
                $salasDisponiveis as $sala
            ): ?>

                <label class="sala-qr-opcao">

                    <input
                        type="checkbox"
                        name="salas[]"
                        value="<?= htmlspecialchars($sala) ?>">

                    <span>

                        <i class="bi bi-door-open"></i>

                        <?= htmlspecialchars($sala) ?>

                    </span>

                </label>

            <?php endforeach; ?>

        </div>

        <div
            class="erro-qr-salas"
            id="erroQrSalas">

            Selecione pelo menos uma sala.

        </div>

        <div class="qr-presenca-acoes">

            <button
                type="submit"
                class="botao-ativar-qr">

                <i class="bi bi-qr-code-scan"></i>

                Ativar QrCodes

            </button>

        </div>

    </form>

    <?php if (!empty($qrSalas)): ?>

    <form
        action="../../actions/encerrar-qr-presenca.php"
        method="POST"
        class="form-encerrar-qr">

        <input
            type="hidden"
            name="evento_id"
            value="<?= $eventoId ?>">

        <button
            type="submit"
            class="botao-encerrar-qr"
            onclick="return confirm('Deseja encerrar todos os QR Codes deste evento?')">

            <i class="bi bi-stop-circle"></i>

            Encerrar QrCodes

        </button>

    </form>

<?php endif; ?>

    <?php if (!empty($qrSalas)): ?>

    <div class="qr-ativos-container">

        <div class="qr-ativos-titulo">

            <div>
                <strong>
                    QrCodes das salas
                </strong>

                <small>
                    Abra o QR correspondente em cada sala.
                </small>
            </div>

        </div>


        <div class="lista-qr-salas">

            <?php foreach ($qrSalas as $qrSala): ?>

                <?php
                    $estaAtivo =
                        (int) $qrSala['ativa'] === 1;
                ?>

                <div class="qr-sala-card">

                    <div class="qr-sala-info">

                        <div class="qr-sala-icone">
                            <i class="bi bi-display"></i>
                        </div>

                        <div>

                            <strong>
                                <?= htmlspecialchars(
                                    $qrSala['sala']
                                ) ?>
                            </strong>

                            <?php if ($estaAtivo): ?>

                                <span class="status-qr ativo">
                                    <i class="bi bi-circle-fill"></i>
                                    Ativo
                                </span>

                            <?php else: ?>

                                <span class="status-qr inativo">
                                    Inativo
                                </span>

                            <?php endif; ?>

                        </div>

                    </div>


                    <?php if ($estaAtivo): ?>

                        <a
                            href="exibir-qr-presenca.php?id=<?= (int) $qrSala['id'] ?>"
                            target="_blank"
                            class="botao-exibir-qr">

                            <i class="bi bi-qr-code"></i>

                            Exibir QR

                        </a>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        </div>

    </div>

<?php endif; ?>

</section>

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
<script>

const formQrPresenca =
    document.getElementById('formQrPresenca');

const erroQrSalas =
    document.getElementById('erroQrSalas');


formQrPresenca.addEventListener(
    'submit',
    function(event) {

        const salasSelecionadas =
            document.querySelectorAll(
                'input[name="salas[]"]:checked'
            );

        if (salasSelecionadas.length === 0) {

            event.preventDefault();

            erroQrSalas.classList.add('visivel');

            return;

        }

        erroQrSalas.classList.remove('visivel');

    }
);

</script>

</body>

</html>