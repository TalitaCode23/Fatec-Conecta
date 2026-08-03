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
    header("Location: ../dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: gerenciar-eventos.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| Receber dados
|--------------------------------------------------------------------------
*/

$eventoId = filter_input(
    INPUT_POST,
    'evento_id',
    FILTER_VALIDATE_INT
);

$organizacao = trim(
    $_POST['organizacao'] ?? 'inscricao'
);

$quantidadeGrupo = filter_input(
    INPUT_POST,
    'quantidade_grupo',
    FILTER_VALIDATE_INT
);

$salasRecebidas = $_POST['salas'] ?? [];

$organizacoesPermitidas = [
    'inscricao',
    'alfabetica',
    'semestre',
    'grupos_mistos'
];

$salasPermitidas = [
    'Sala 10',
    'Sala 11',
    'Lab 1',
    'Lab 2',
    'Lab 8',
    'Lab 9',
    'Anfiteatro'
];

if (
    !$eventoId ||
    !in_array(
        $organizacao,
        $organizacoesPermitidas,
        true
    )
) {
    header("Location: gerenciar-eventos.php?erro=evento");
    exit();
}

if (
    !$quantidadeGrupo ||
    !in_array($quantidadeGrupo, [3, 4, 5], true)
) {
    $quantidadeGrupo = 4;
}

/*
|--------------------------------------------------------------------------
| Validar salas
|--------------------------------------------------------------------------
*/

$salasSelecionadas = [];

if (is_array($salasRecebidas)) {

    foreach ($salasRecebidas as $sala) {

        $sala = trim((string) $sala);

        if (
            in_array($sala, $salasPermitidas, true) &&
            !in_array($sala, $salasSelecionadas, true)
        ) {
            $salasSelecionadas[] = $sala;
        }
    }
}

if (
    $organizacao === 'grupos_mistos' &&
    empty($salasSelecionadas)
) {
    header(
        "Location: gerenciar-inscricoes.php?id="
        . $eventoId
        . "&erro=salas"
    );

    exit();
}

/*
|--------------------------------------------------------------------------
| Buscar evento
|--------------------------------------------------------------------------
*/

$sqlEvento = $pdo->prepare("
    SELECT
        id,
        nome,
        descricao,
        tipo,
        data_evento,
        horario,
        tipo_inscricao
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

/*
|--------------------------------------------------------------------------
| Buscar inscritos
|--------------------------------------------------------------------------
*/

$sqlInscritos = $pdo->prepare("
    SELECT
        i.id AS inscricao_id,
        i.usuario_id,
        i.semestre,
        i.data_inscricao,

        u.nome,
        u.email

    FROM inscricoes AS i

    INNER JOIN usuarios AS u
        ON u.id = i.usuario_id

    WHERE i.evento_id = ?

    ORDER BY i.data_inscricao ASC
");

$sqlInscritos->execute([$eventoId]);

$inscritos = $sqlInscritos->fetchAll(PDO::FETCH_ASSOC);

if (empty($inscritos)) {

    header(
        "Location: gerenciar-inscricoes.php?id="
        . $eventoId
        . "&erro=sem_inscritos"
    );

    exit();
}

/*
|--------------------------------------------------------------------------
| Funções auxiliares
|--------------------------------------------------------------------------
*/

function normalizarSemestre(?string $semestre): string
{
    $semestre = trim((string) $semestre);

    if ($semestre === '') {
        return 'Não informado';
    }

    return $semestre;
}

function obterNumeroSemestre(?string $semestre): int
{
    $semestre = normalizarSemestre($semestre);

    if ($semestre === 'Não informado') {
        return 999;
    }

    preg_match('/\d+/', $semestre, $resultado);

    return isset($resultado[0])
        ? (int) $resultado[0]
        : 998;
}

function obterNomeOrganizacao(string $organizacao): string
{
    return match ($organizacao) {
        'alfabetica' => 'Ordem alfabética',
        'semestre' => 'Organização por semestre',
        'grupos_mistos' => 'Grupos mistos',
        default => 'Ordem de inscrição'
    };
}

/*
|--------------------------------------------------------------------------
| Gerar grupos mistos
|--------------------------------------------------------------------------
*/

function gerarGruposMistos(
    array $inscritos,
    int $quantidadePorGrupo
): array {

    $alunosPorSemestre = [];

    foreach ($inscritos as $inscrito) {

        $semestre = normalizarSemestre(
            $inscrito['semestre'] ?? null
        );

        $inscrito['semestre'] = $semestre;

        $alunosPorSemestre[$semestre][] = $inscrito;
    }

    foreach ($alunosPorSemestre as &$alunos) {
        shuffle($alunos);
    }

    unset($alunos);

    /*
    Semestres com maior quantidade são distribuídos primeiro.
    */

    uasort(
        $alunosPorSemestre,
        function (array $a, array $b): int {
            return count($b) <=> count($a);
        }
    );

    $totalAlunos = count($inscritos);

    $totalGrupos = (int) ceil(
        $totalAlunos / $quantidadePorGrupo
    );

    $grupos = [];

    for ($indice = 0; $indice < $totalGrupos; $indice++) {

        $grupos[$indice] = [
            'integrantes' => [],
            'semestres' => [],
            'sala' => null
        ];
    }

    foreach ($alunosPorSemestre as $semestre => $alunos) {

        foreach ($alunos as $aluno) {

            $gruposPossiveis = [];

            /*
            Prioridade:
            grupo com espaço e sem aluno daquele semestre.
            */

            foreach ($grupos as $indice => $grupo) {

                $temEspaco =
                    count($grupo['integrantes'])
                    < $quantidadePorGrupo;

                $jaTemSemestre =
                    in_array(
                        $semestre,
                        $grupo['semestres'],
                        true
                    );

                if ($temEspaco && !$jaTemSemestre) {

                    $gruposPossiveis[$indice] =
                        count($grupo['integrantes']);
                }
            }

            /*
            Caso todos já tenham esse semestre,
            utiliza qualquer grupo com espaço.
            */

            if (empty($gruposPossiveis)) {

                foreach ($grupos as $indice => $grupo) {

                    if (
                        count($grupo['integrantes'])
                        < $quantidadePorGrupo
                    ) {
                        $gruposPossiveis[$indice] =
                            count($grupo['integrantes']);
                    }
                }
            }

            if (empty($gruposPossiveis)) {
                continue;
            }

            asort($gruposPossiveis);

            $menorQuantidade = reset($gruposPossiveis);

            $gruposMenores = [];

            foreach (
                $gruposPossiveis as $indice => $quantidade
            ) {

                if ($quantidade === $menorQuantidade) {
                    $gruposMenores[] = $indice;
                }
            }

            $indiceEscolhido =
                $gruposMenores[
                    array_rand($gruposMenores)
                ];

            $grupos[$indiceEscolhido]['integrantes'][] =
                $aluno;

            if (
                !in_array(
                    $semestre,
                    $grupos[$indiceEscolhido]['semestres'],
                    true
                )
            ) {
                $grupos[$indiceEscolhido]['semestres'][] =
                    $semestre;
            }
        }
    }

    return $grupos;
}

/*
|--------------------------------------------------------------------------
| Aplicar organização
|--------------------------------------------------------------------------
*/

$listaOrganizada = $inscritos;
$grupos = [];

if ($organizacao === 'alfabetica') {

    usort(
        $listaOrganizada,
        function (array $a, array $b): int {

            return strcasecmp(
                $a['nome'],
                $b['nome']
            );
        }
    );

} elseif ($organizacao === 'semestre') {

    usort(
        $listaOrganizada,
        function (array $a, array $b): int {

            $comparacaoSemestre =
                obterNumeroSemestre($a['semestre'])
                <=>
                obterNumeroSemestre($b['semestre']);

            if ($comparacaoSemestre !== 0) {
                return $comparacaoSemestre;
            }

            return strcasecmp(
                $a['nome'],
                $b['nome']
            );
        }
    );

} elseif ($organizacao === 'grupos_mistos') {

    $grupos = gerarGruposMistos(
        $inscritos,
        $quantidadeGrupo
    );
}

/*
|--------------------------------------------------------------------------
| Distribuir grupos entre as salas
|--------------------------------------------------------------------------
*/

$totalInscritos = count($inscritos);
$totalGrupos = count($grupos);

if (
    $organizacao === 'grupos_mistos' &&
    $totalGrupos > 0
) {

    $quantidadeSalas = count($salasSelecionadas);

    foreach ($grupos as $indice => &$grupo) {

        $indiceSala = (int) floor(
            $indice * $quantidadeSalas / $totalGrupos
        );

        $indiceSala = min(
            $indiceSala,
            $quantidadeSalas - 1
        );

        $grupo['sala'] =
            $salasSelecionadas[$indiceSala];
    }

    unset($grupo);
}

$nomeOrganizacao =
    obterNomeOrganizacao($organizacao);

$dataGeracao =
    date('d/m/Y H:i');

$tokenPdf = bin2hex(random_bytes(16));

$_SESSION['listas_pdf'][$tokenPdf] = [
    'evento' => $evento,
    'organizacao' => $organizacao,
    'nome_organizacao' => $nomeOrganizacao,
    'quantidade_grupo' => $quantidadeGrupo,
    'salas_selecionadas' => $salasSelecionadas,
    'grupos' => $grupos,
    'lista_organizada' => $listaOrganizada,
    'total_inscritos' => $totalInscritos,
    'total_grupos' => $totalGrupos,
    'data_geracao' => $dataGeracao
];

if (count($_SESSION['listas_pdf']) > 10) {

    $_SESSION['listas_pdf'] = array_slice(
        $_SESSION['listas_pdf'],
        -10,
        null,
        true
    );
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Pré-visualização | FATEC Conecta
    </title>

    <link
        rel="stylesheet"
        href="../../assets/css/dashboard.css">

    <link
        rel="stylesheet"
        href="../../assets/css/pre-visualizar-lista.css">

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

</head>

<body>

<div class="layout">

    <?php include("../../includes/sidebar.php"); ?>

    <main class="conteudo">

        <?php include("../../includes/header.php"); ?>

        <section class="acoes-preview">

            <a
                href="gerenciar-inscricoes.php?id=<?= $eventoId ?>"
                class="botao-voltar">

                <i class="bi bi-arrow-left"></i>

                Voltar

            </a>

            <div class="acoes-preview-botoes">

                <?php if (
                    $organizacao === 'grupos_mistos'
                ): ?>

                    <form
                        action="pre-visualizar-lista.php"
                        method="POST">

                        <input
                            type="hidden"
                            name="evento_id"
                            value="<?= $eventoId ?>">

                        <input
                            type="hidden"
                            name="organizacao"
                            value="grupos_mistos">

                        <input
                            type="hidden"
                            name="quantidade_grupo"
                            value="<?= $quantidadeGrupo ?>">

                        <?php foreach (
                            $salasSelecionadas as $sala
                        ): ?>

                            <input
                                type="hidden"
                                name="salas[]"
                                value="<?= htmlspecialchars($sala) ?>">

                        <?php endforeach; ?>

                        <button
                            type="submit"
                            class="botao-secundario">

                            <i class="bi bi-arrow-repeat"></i>

                            Gerar novamente

                        </button>

                    </form>

                <?php endif; ?>

                <button
                    type="button"
                    class="botao-imprimir"
                    id="botaoImprimir">

                    <i class="bi bi-printer"></i>

                    Imprimir

                </button>

                <a
                   href="../../actions/gerar-pdf-lista.php?token=<?= urlencode($tokenPdf) ?>"
                   class="botao-pdf">

                   <i class="bi bi-file-earmark-pdf"></i>

                Baixar PDF

                </a>

            </div>

        </section>

        <section class="folha-preview">

            <header class="cabecalho-documento">

                <div class="cabecalho-logo">

                    <img
                        src="/fatec-conecta/assets/img/logo (2).png"
                        alt="FATEC Conecta">

                </div>

                <div class="cabecalho-evento">

                    <h1>

                        <?= htmlspecialchars($evento['nome']) ?>

                    </h1>

                    <div class="informacoes-cabecalho">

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

                        <span>

                            <i class="bi bi-people"></i>

                            <?= htmlspecialchars(
                                $nomeOrganizacao
                            ) ?>

                        </span>

                        <?php if (
                            $organizacao === 'grupos_mistos'
                        ): ?>

                            <span>

                                Até <?= $quantidadeGrupo ?>
                                integrantes por grupo

                            </span>

                        <?php endif; ?>

                    </div>

                </div>

            </header>

            <?php if (
                $organizacao === 'grupos_mistos'
            ): ?>

                <section class="tabela-scroll">

                    <table class="tabela-grupos">

                        <thead>

                            <tr>

                                <th class="coluna-grupo">
                                    Grupo
                                </th>

                                <th class="coluna-sala">
                                    Sala
                                </th>

                                <?php for (
                                    $posicao = 1;
                                    $posicao <= $quantidadeGrupo;
                                    $posicao++
                                ): ?>

                                    <th>

                                        <?= $posicao ?>º integrante

                                    </th>

                                <?php endfor; ?>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $grupos as $indice => $grupo
                            ): ?>

                                <tr>

                                    <td class="grupo-numero">

                                        Grupo <?= $indice + 1 ?>

                                    </td>

                                    <td class="grupo-sala">

                                        <?= htmlspecialchars(
                                            $grupo['sala']
                                            ?? 'Não definida'
                                        ) ?>

                                    </td>

                                    <?php for (
                                        $posicao = 0;
                                        $posicao < $quantidadeGrupo;
                                        $posicao++
                                    ): ?>

                                        <td>

                                            <?php if (
                                                isset(
                                                    $grupo['integrantes'][$posicao]
                                                )
                                            ): ?>

                                                <?php

                                                $integrante =
                                                    $grupo['integrantes'][$posicao];

                                                ?>

                                                <div class="integrante">

                                                    <span class="integrante-nome">

                                                        <?= htmlspecialchars(
                                                            $integrante['nome']
                                                        ) ?>

                                                    </span>

                                                    <span class="integrante-semestre">

                                                        <?= htmlspecialchars(
                                                            normalizarSemestre(
                                                                $integrante['semestre']
                                                            )
                                                        ) ?>

                                                    </span>

                                                </div>

                                            <?php else: ?>

                                                <span class="sem-integrante">
                                                    —
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                    <?php endfor; ?>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </section>

            <?php else: ?>

                <section class="tabela-scroll">

                    <table class="tabela-grupos tabela-lista">

                        <thead>

                            <tr>

                                <th class="coluna-numero">
                                    Nº
                                </th>

                                <th>Nome</th>

                                <th>E-mail</th>

                                <th>Semestre</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $listaOrganizada as $indice => $aluno
                            ): ?>

                                <tr>

                                    <td class="numero-lista">

                                        <?= $indice + 1 ?>

                                    </td>

                                    <td>

                                        <?= htmlspecialchars(
                                            $aluno['nome']
                                        ) ?>

                                    </td>

                                    <td>

                                        <?= htmlspecialchars(
                                            $aluno['email']
                                        ) ?>

                                    </td>

                                    <td>

                                        <span class="integrante-semestre">

                                            <?= htmlspecialchars(
                                                normalizarSemestre(
                                                    $aluno['semestre']
                                                )
                                            ) ?>

                                        </span>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </section>

            <?php endif; ?>

            <footer class="rodape-documento">

                <span>

                    Total de inscritos:
                    <strong><?= $totalInscritos ?></strong>

                </span>

                <?php if (
                    $organizacao === 'grupos_mistos'
                ): ?>

                    <span>

                        Total de grupos:
                        <strong><?= $totalGrupos ?></strong>

                    </span>

                    <span>

                        Salas utilizadas:
                        <strong>
                            <?= count($salasSelecionadas) ?>
                        </strong>

                    </span>

                <?php endif; ?>

                <span>

                    Gerado em:
                    <strong><?= $dataGeracao ?></strong>

                </span>

            </footer>

        </section>

    </main>

</div>

<script>

const botaoImprimir =
    document.getElementById('botaoImprimir');

botaoImprimir.addEventListener(
    'click',
    function () {
        window.print();
    }
);

</script>

</body>

</html>