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
        horario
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
        i.semestre,
        u.nome

    FROM inscricoes AS i

    INNER JOIN usuarios AS u
        ON u.id = i.usuario_id

    WHERE i.evento_id = ?

    ORDER BY
        CAST(
            REPLACE(
                REPLACE(i.semestre, 'º semestre', ''),
                'º',
                ''
            ) AS UNSIGNED
        ),
        u.nome ASC
");

$sqlInscritos->execute([$eventoId]);

$inscritos = $sqlInscritos->fetchAll(PDO::FETCH_ASSOC);

$inscritosPorSemestre = [];

foreach ($inscritos as $inscrito) {

    $semestre = trim(
        (string) ($inscrito['semestre'] ?? '')
    );

    if ($semestre === '') {
        $semestre = 'Não informado';
    }

    $inscritosPorSemestre[$semestre][] = $inscrito;
}

uksort(
    $inscritosPorSemestre,
    function ($a, $b) {

        preg_match('/\d+/', $a, $numeroA);
        preg_match('/\d+/', $b, $numeroB);

        $valorA = isset($numeroA[0])
            ? (int) $numeroA[0]
            : 999;

        $valorB = isset($numeroB[0])
            ? (int) $numeroB[0]
            : 999;

        return $valorA <=> $valorB;
    }
);

$totalInscritos = count($inscritos);

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Lista de Chamada | FATEC Conecta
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

        <section class="acoes-lista-chamada">

            <a
                href="controle-presenca.php?id=<?= $eventoId ?>"
                class="botao-voltar-lista">

                <i class="bi bi-arrow-left"></i>

                Voltar

            </a>

            <button
                type="button"
                id="imprimirLista"
                class="botao-imprimir-lista">

                <i class="bi bi-printer"></i>

                Imprimir Lista

            </button>

        </section>

        <section class="folha-lista-chamada">

            <header class="cabecalho-lista-chamada">

                <span class="lista-instituicao">
                    FATEC Conecta
                </span>

                <h1>
                    Lista de Chamada
                </h1>

                <h2>
                    <?= htmlspecialchars($evento['nome']) ?>
                </h2>

                <div class="dados-lista-evento">

                    <span>

                        <strong>Data:</strong>

                        <?= date(
                            'd/m/Y',
                            strtotime($evento['data_evento'])
                        ) ?>

                    </span>

                    <span>

                        <strong>Horário:</strong>

                        <?= date(
                            'H:i',
                            strtotime($evento['horario'])
                        ) ?>

                    </span>

                    <span>

                        <strong>Total de inscritos:</strong>

                        <?= $totalInscritos ?>

                    </span>

                </div>

            </header>

            <?php if (!empty($inscritosPorSemestre)): ?>

                <?php foreach (
                    $inscritosPorSemestre as $semestre => $alunos
                ): ?>

                    <section class="bloco-semestre-chamada">

                        <div class="titulo-semestre-chamada">

                            <h3>
                                <?= htmlspecialchars($semestre) ?>
                            </h3>

                            <span>

                                <?= count($alunos) ?>

                                <?= count($alunos) === 1
                                    ? 'aluno'
                                    : 'alunos' ?>

                            </span>

                        </div>

                        <table class="tabela-lista-chamada">

                            <thead>

                                <tr>

                                    <th class="coluna-numero-chamada">
                                        Nº
                                    </th>

                                    <th>
                                        Nome completo
                                    </th>

                                    <th class="coluna-semestre-chamada">
                                        Semestre
                                    </th>

                                    <th class="coluna-assinatura-chamada">
                                        Presença / Assinatura
                                    </th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach (
                                    $alunos as $indice => $aluno
                                ): ?>

                                    <tr>

                                        <td class="numero-chamada">

                                            <?= $indice + 1 ?>

                                        </td>

                                        <td>

                                            <?= htmlspecialchars(
                                                $aluno['nome']
                                            ) ?>

                                        </td>

                                        <td class="semestre-chamada">

                                            <?= htmlspecialchars(
                                                $semestre
                                            ) ?>

                                        </td>

                                        <td class="campo-assinatura-chamada">

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </section>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="lista-chamada-vazia">

                    <i class="bi bi-person-x"></i>

                    <strong>
                        Nenhum aluno inscrito
                    </strong>

                    <p>
                        Este evento ainda não possui participantes.
                    </p>

                </div>

            <?php endif; ?>

            <footer class="rodape-lista-chamada">

                <span>
                    Lista gerada em
                    <?= date('d/m/Y H:i') ?>
                </span>

            </footer>

        </section>

    </main>

</div>

<script>

const imprimirLista =
    document.getElementById('imprimirLista');

imprimirLista.addEventListener(
    'click',
    function () {
        window.print();
    }
);

</script>

</body>

</html>