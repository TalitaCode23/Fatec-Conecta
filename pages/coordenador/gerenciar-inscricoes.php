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
    !in_array($_SESSION['usuario_perfil'], $perfisPermitidos, true)
) {
    header("Location: ../dashboard.php?erro=sem_permissao");
    exit();
}

/*
|--------------------------------------------------------------------------
| Validar evento
|--------------------------------------------------------------------------
*/

$eventoId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$eventoId) {
    header("Location: gerenciar-eventos.php?erro=evento");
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
        data_limite,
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
| Filtros
|--------------------------------------------------------------------------
*/

$pesquisa = trim($_GET['pesquisa'] ?? '');
$semestre = trim($_GET['semestre'] ?? '');

$sqlInscritos = "
    SELECT
        i.id AS inscricao_id,
        i.usuario_id,
        i.evento_id,
        i.semestre,
        i.data_inscricao,

        u.nome,
        u.email

    FROM inscricoes AS i

    INNER JOIN usuarios AS u
        ON u.id = i.usuario_id

    WHERE i.evento_id = ?
";

$parametros = [
    $eventoId
];

if ($pesquisa !== '') {

    $sqlInscritos .= "
        AND (
            u.nome LIKE ?
            OR u.email LIKE ?
        )
    ";

    $parametros[] = "%{$pesquisa}%";
    $parametros[] = "%{$pesquisa}%";
}

if ($semestre !== '') {

    $sqlInscritos .= "
        AND i.semestre = ?
    ";

    $parametros[] = $semestre;
}

$sqlInscritos .= "
    ORDER BY i.data_inscricao ASC
";

$stmtInscritos = $pdo->prepare($sqlInscritos);
$stmtInscritos->execute($parametros);

$inscritos = $stmtInscritos->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Estatísticas gerais do evento
|--------------------------------------------------------------------------
*/

$sqlEstatisticas = $pdo->prepare("
    SELECT
        COUNT(*) AS total_inscritos,
        COUNT(
            DISTINCT NULLIF(TRIM(semestre), '')
        ) AS total_semestres

    FROM inscricoes
    WHERE evento_id = ?
");

$sqlEstatisticas->execute([$eventoId]);

$estatisticas = $sqlEstatisticas->fetch(PDO::FETCH_ASSOC);

$totalInscritos = (int) (
    $estatisticas['total_inscritos'] ?? 0
);

$totalSemestres = (int) (
    $estatisticas['total_semestres'] ?? 0
);

/*
|--------------------------------------------------------------------------
| Semestres disponíveis para filtro
|--------------------------------------------------------------------------
*/

$sqlSemestres = $pdo->prepare("
    SELECT DISTINCT semestre
    FROM inscricoes
    WHERE evento_id = ?
      AND semestre IS NOT NULL
      AND TRIM(semestre) <> ''
    ORDER BY
        CAST(
            REPLACE(
                REPLACE(semestre, 'º', ''),
                '°',
                ''
            ) AS UNSIGNED
        ),
        semestre
");

$sqlSemestres->execute([$eventoId]);

$semestresDisponiveis =
    $sqlSemestres->fetchAll(PDO::FETCH_COLUMN);

/*
|--------------------------------------------------------------------------
| Quantidade de inscritos por semestre
|--------------------------------------------------------------------------
*/

$sqlDistribuicao = $pdo->prepare("
    SELECT
        CASE
            WHEN semestre IS NULL
                 OR TRIM(semestre) = ''
            THEN 'Não informado'
            ELSE semestre
        END AS semestre,

        COUNT(*) AS quantidade

    FROM inscricoes
    WHERE evento_id = ?

    GROUP BY
        CASE
            WHEN semestre IS NULL
                 OR TRIM(semestre) = ''
            THEN 'Não informado'
            ELSE semestre
        END

    ORDER BY
        CAST(
            REPLACE(
                REPLACE(semestre, 'º', ''),
                '°',
                ''
            ) AS UNSIGNED
        ),
        semestre
");

$sqlDistribuicao->execute([$eventoId]);

$distribuicaoSemestres =
    $sqlDistribuicao->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Inscritos | FATEC Conecta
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

    <div class="conteudo">

        <?php include("../../includes/header.php"); ?>

        <div class="voltar-pagina">

            <a href="gerenciar-eventos.php">

                <i class="bi bi-arrow-left"></i>

                Voltar para eventos

            </a>

        </div>

        <section class="cabecalho-inscricoes">

            <div>

                <span class="page-subtitle">
                    Gerenciamento
                </span>

                <h1>Inscritos do Evento</h1>

                <p>
                    Consulte os participantes e gere listas organizadas.
                </p>

            </div>

            <button
                type="button"
                id="abrirModalLista"
                class="botao-gerar-lista"
                <?= $totalInscritos === 0 ? 'disabled' : '' ?>>

                <i class="bi bi-file-earmark-text"></i>

                Gerar Lista

            </button>

        </section>

        <section class="resumo-evento">

            <div class="resumo-evento-principal">

                <span class="evento-etiqueta">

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

            </div>

            <div class="resumo-evento-dados">

                <div class="resumo-dado">

                    <i class="bi bi-calendar3"></i>

                    <div>

                        <span>Data</span>

                        <strong>

                            <?= !empty($evento['data_evento'])
                                ? date(
                                    'd/m/Y',
                                    strtotime($evento['data_evento'])
                                )
                                : 'Não informada' ?>

                        </strong>

                    </div>

                </div>

                <div class="resumo-dado">

                    <i class="bi bi-clock"></i>

                    <div>

                        <span>Horário</span>

                        <strong>

                            <?= !empty($evento['horario'])
                                ? date(
                                    'H:i',
                                    strtotime($evento['horario'])
                                )
                                : 'Não informado' ?>

                        </strong>

                    </div>

                </div>

                <div class="resumo-dado">

                    <i class="bi bi-ui-checks"></i>

                    <div>

                        <span>Inscrição</span>

                        <strong>

                            <?= htmlspecialchars(
                                $evento['tipo_inscricao']
                            ) ?>

                        </strong>

                    </div>

                </div>

            </div>

        </section>

        <section class="cards-inscricoes">

            <article class="card-inscricao-resumo">

                <div class="card-inscricao-icone">

                    <i class="bi bi-people"></i>

                </div>

                <div>

                    <span>Total de inscritos</span>

                    <strong>
                        <?= $totalInscritos ?>
                    </strong>

                </div>

            </article>

            <article class="card-inscricao-resumo">

                <div class="card-inscricao-icone">

                    <i class="bi bi-mortarboard"></i>

                </div>

                <div>

                    <span>Semestres participantes</span>

                    <strong>
                        <?= $totalSemestres ?>
                    </strong>

                </div>

            </article>

            <article class="card-inscricao-resumo">

                <div class="card-inscricao-icone">

                    <i class="bi bi-funnel"></i>

                </div>

                <div>

                    <span>Resultado do filtro</span>

                    <strong>
                        <?= count($inscritos) ?>
                    </strong>

                </div>

            </article>

        </section>

        <?php if (!empty($distribuicaoSemestres)): ?>

            <section class="distribuicao-card">

                <div class="distribuicao-titulo">

                    <div>

                        <h2>Distribuição por semestre</h2>

                        <p>
                            Quantidade de participantes em cada semestre.
                        </p>

                    </div>

                </div>

                <div class="distribuicao-lista">

                    <?php foreach (
                        $distribuicaoSemestres as $distribuicao
                    ): ?>

                        <?php

                        $quantidade =
                            (int) $distribuicao['quantidade'];

                        $porcentagem = $totalInscritos > 0
                            ? ($quantidade / $totalInscritos) * 100
                            : 0;

                        ?>

                        <div class="distribuicao-item">

                            <div class="distribuicao-informacao">

                                <span>

                                    <?= htmlspecialchars(
                                        $distribuicao['semestre']
                                    ) ?>

                                </span>

                                <strong>

                                    <?= $quantidade ?>

                                </strong>

                            </div>

                            <div class="distribuicao-barra">

                                <div
                                    class="distribuicao-preenchimento"
                                    style="width:<?= min(
                                        100,
                                        $porcentagem
                                    ) ?>%">
                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            </section>

        <?php endif; ?>

        <section class="filtros-inscricoes">

            <form
                action="gerenciar-inscricoes.php"
                method="GET">

                <input
                    type="hidden"
                    name="id"
                    value="<?= $eventoId ?>">

                <div class="campo-filtro-inscricao">

                    <label for="pesquisa">
                        Pesquisar participante
                    </label>

                    <input
                        type="text"
                        id="pesquisa"
                        name="pesquisa"
                        placeholder="Nome ou e-mail..."
                        value="<?= htmlspecialchars($pesquisa) ?>">

                </div>

                <div class="campo-filtro-inscricao">

                    <label for="semestre">
                        Semestre
                    </label>

                    <select
                        id="semestre"
                        name="semestre">

                        <option value="">
                            Todos os semestres
                        </option>

                        <?php foreach (
                            $semestresDisponiveis as $semestreOpcao
                        ): ?>

                            <option
                                value="<?= htmlspecialchars(
                                    $semestreOpcao
                                ) ?>"
                                <?= $semestre === $semestreOpcao
                                    ? 'selected'
                                    : '' ?>>

                                <?= htmlspecialchars(
                                    $semestreOpcao
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <button
                    type="submit"
                    class="botao-filtrar-inscricoes">

                    <i class="bi bi-funnel"></i>

                    Filtrar

                </button>

                <?php if (
                    $pesquisa !== '' ||
                    $semestre !== ''
                ): ?>

                    <a
                        href="gerenciar-inscricoes.php?id=<?= $eventoId ?>"
                        class="botao-limpar-filtros">

                        Limpar

                    </a>

                <?php endif; ?>

            </form>

        </section>

        <section class="tabela-container">

            <table class="tabela-eventos tabela-inscritos">

                <thead>

                    <tr>

                        <th>Nome</th>

                        <th>E-mail</th>

                        <th>Semestre</th>

                        <th>Data da inscrição</th>

                    </tr>

                </thead>

                <tbody>

                    <?php if (!empty($inscritos)): ?>

                        <?php foreach (
                            $inscritos as $inscrito
                        ): ?>

                            <tr>

                                <td>

                                    <strong class="nome-evento">

                                        <?= htmlspecialchars(
                                            $inscrito['nome']
                                        ) ?>

                                    </strong>

                                </td>

                                <td>

                                    <?= htmlspecialchars(
                                        $inscrito['email']
                                    ) ?>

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

                                    <?= date(
                                        'd/m/Y H:i',
                                        strtotime(
                                            $inscrito['data_inscricao']
                                        )
                                    ) ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td
                                colspan="4"
                                class="tabela-vazia">

                                <div>

                                    <i
                                        class="bi bi-person-x tabela-vazia-bootstrap">
                                    </i>

                                    <strong>
                                        Nenhum inscrito encontrado
                                    </strong>

                                    <p>

                                        <?php if (
                                            $pesquisa !== '' ||
                                            $semestre !== ''
                                        ): ?>

                                            Nenhum participante corresponde aos filtros.

                                        <?php else: ?>

                                            Este evento ainda não possui inscrições.

                                        <?php endif; ?>

                                    </p>

                                </div>

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>

    </div>

</div>

<!-- MODAL GERAR LISTA -->

<div
    id="modalGerarLista"
    class="modal-exclusao"
    aria-hidden="true">

    <div
        class="modal-exclusao-conteudo modal-lista-conteudo"
        role="dialog"
        aria-modal="true"
        aria-labelledby="tituloModalLista">

        <button
            type="button"
            id="fecharModalLista"
            class="modal-fechar"
            aria-label="Fechar">

            &times;

        </button>

        <div class="modal-icone-lista">

            <i class="bi bi-file-earmark-text"></i>

        </div>

        <h2 id="tituloModalLista">
            Gerar Lista de Inscritos
        </h2>

        <p class="modal-texto">
            Escolha como os participantes devem ser organizados.
        </p>

        <form
            action="pre-visualizar-lista.php"
            method="POST"
            id="formGerarLista">

            <input
                type="hidden"
                name="evento_id"
                value="<?= $eventoId ?>">

            <div class="opcoes-organizacao">

                <label class="opcao-organizacao">

                    <input
                        type="radio"
                        name="organizacao"
                        value="inscricao"
                        checked>

                    <span>

                        <strong>
                            Ordem de inscrição
                        </strong>

                        <small>
                            Mantém a sequência original das inscrições.
                        </small>

                    </span>

                </label>

                <label class="opcao-organizacao">

                    <input
                        type="radio"
                        name="organizacao"
                        value="alfabetica">

                    <span>

                        <strong>
                            Ordem alfabética
                        </strong>

                        <small>
                            Organiza os participantes de A a Z.
                        </small>

                    </span>

                </label>

                <label class="opcao-organizacao">

                    <input
                        type="radio"
                        name="organizacao"
                        value="semestre">

                    <span>

                        <strong>
                            Organizar por semestre
                        </strong>

                        <small>
                            Agrupa participantes do mesmo semestre.
                        </small>

                    </span>

                </label>

                <label class="opcao-organizacao destaque">

                    <input
                        type="radio"
                        name="organizacao"
                        value="grupos_mistos">

                    <span>

                        <strong>
                            Grupos mistos
                        </strong>

                        <small>
                            Distribui alunos de semestres diferentes.
                        </small>

                    </span>

                </label>

            </div>

            <div
    id="configuracoesGrupos"
    class="configuracoes-grupos">

    <div class="campo-quantidade-grupo">

        <label for="quantidade_grupo">
            Integrantes por grupo
        </label>

        <select
            id="quantidade_grupo"
            name="quantidade_grupo">

            <option value="3">
                3 integrantes
            </option>

            <option
                value="4"
                selected>

                4 integrantes

            </option>

            <option value="5">
                5 integrantes
            </option>

        </select>

    </div>

    <div class="selecao-salas">

        <div class="selecao-salas-titulo">

            <div>

                <strong>
                    Salas disponíveis
                </strong>

                <small>
                    Selecione uma ou mais salas para distribuir os grupos.
                </small>

            </div>

            <span id="quantidadeSalasSelecionadas">
                0 selecionadas
            </span>

        </div>

        <div class="grade-salas">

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

            <?php foreach ($salasDisponiveis as $sala): ?>

                <label class="sala-opcao">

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

        <p
            id="erroSalas"
            class="erro-salas">

            Selecione pelo menos uma sala.

        </p>

    </div>

    <div
        id="resumoDistribuicao"
        class="resumo-distribuicao">

        <div>

            <span>Inscritos</span>

            <strong>
                <?= $totalInscritos ?>
            </strong>

        </div>

        <div>

            <span>Grupos previstos</span>

            <strong id="totalGruposPrevistos">
                <?= (int) ceil($totalInscritos / 4) ?>
            </strong>

        </div>

        <div>

            <span>Salas</span>

            <strong id="totalSalasResumo">
                0
            </strong>

        </div>

        <div>

            <span>Média por sala</span>

            <strong id="mediaGruposSala">
                —
            </strong>

        </div>

    </div>

</div>
            <div class="modal-acoes">

                <button
                    type="button"
                    id="cancelarModalLista"
                    class="botao-modal-cancelar">

                    Cancelar

                </button>

                <button
                    type="submit"
                    class="botao-modal-gerar">

                    Gerar pré-visualização

                </button>

            </div>

        </form>

    </div>

</div>

<script>

const modalGerarLista =
    document.getElementById('modalGerarLista');

const abrirModalLista =
    document.getElementById('abrirModalLista');

const fecharModalLista =
    document.getElementById('fecharModalLista');

const cancelarModalLista =
    document.getElementById('cancelarModalLista');

const configuracoesGrupos =
    document.getElementById('configuracoesGrupos');

const quantidadeGrupo =
    document.getElementById('quantidade_grupo');

const salasCheckbox =
    document.querySelectorAll('input[name="salas[]"]');

const quantidadeSalasSelecionadas =
    document.getElementById('quantidadeSalasSelecionadas');

const totalGruposPrevistos =
    document.getElementById('totalGruposPrevistos');

const totalSalasResumo =
    document.getElementById('totalSalasResumo');

const mediaGruposSala =
    document.getElementById('mediaGruposSala');

const erroSalas =
    document.getElementById('erroSalas');

const formGerarLista =
    document.getElementById('formGerarLista');

const totalInscritos =
    <?= (int) $totalInscritos ?>;

const opcoesOrganizacao =
    document.querySelectorAll(
        'input[name="organizacao"]'
    );

function abrirModal() {

    modalGerarLista.classList.add('aberto');

    modalGerarLista.setAttribute(
        'aria-hidden',
        'false'
    );

    document.body.classList.add('modal-aberto');
}

function fecharModal() {

    modalGerarLista.classList.remove('aberto');

    modalGerarLista.setAttribute(
        'aria-hidden',
        'true'
    );

    document.body.classList.remove('modal-aberto');
}

function gruposMistosSelecionados() {

    const opcaoSelecionada =
        document.querySelector(
            'input[name="organizacao"]:checked'
        );

    return (
        opcaoSelecionada &&
        opcaoSelecionada.value === 'grupos_mistos'
    );
}

function atualizarConfiguracoesGrupos() {

    if (gruposMistosSelecionados()) {

        configuracoesGrupos.classList.add('visivel');

    } else {

        configuracoesGrupos.classList.remove('visivel');
        erroSalas.classList.remove('visivel');

    }

    atualizarResumoDistribuicao();
}

function obterSalasSelecionadas() {

    return Array.from(salasCheckbox).filter(
        function (checkbox) {
            return checkbox.checked;
        }
    );
}

function atualizarResumoDistribuicao() {

    const integrantesPorGrupo =
        Number(quantidadeGrupo.value);

    const gruposPrevistos =
        Math.ceil(totalInscritos / integrantesPorGrupo);

    const salasSelecionadas =
        obterSalasSelecionadas();

    const totalSalas =
        salasSelecionadas.length;

    totalGruposPrevistos.textContent =
        gruposPrevistos;

    totalSalasResumo.textContent =
        totalSalas;

    quantidadeSalasSelecionadas.textContent =
        totalSalas === 1
            ? '1 selecionada'
            : totalSalas + ' selecionadas';

    if (totalSalas > 0) {

        const media =
            Math.ceil(gruposPrevistos / totalSalas);

        mediaGruposSala.textContent =
            media === 1
                ? '1 grupo'
                : media + ' grupos';

        erroSalas.classList.remove('visivel');

    } else {

        mediaGruposSala.textContent = '—';

    }
}

if (abrirModalLista) {

    abrirModalLista.addEventListener(
        'click',
        abrirModal
    );
}

fecharModalLista.addEventListener(
    'click',
    fecharModal
);

cancelarModalLista.addEventListener(
    'click',
    fecharModal
);

modalGerarLista.addEventListener(
    'click',
    function (evento) {

        if (evento.target === modalGerarLista) {
            fecharModal();
        }

    }
);

document.addEventListener(
    'keydown',
    function (evento) {

        if (
            evento.key === 'Escape' &&
            modalGerarLista.classList.contains('aberto')
        ) {
            fecharModal();
        }

    }
);

opcoesOrganizacao.forEach(function (opcao) {

    opcao.addEventListener(
        'change',
        atualizarConfiguracoesGrupos
    );

});

quantidadeGrupo.addEventListener(
    'change',
    atualizarResumoDistribuicao
);

salasCheckbox.forEach(function (checkbox) {

    checkbox.addEventListener(
        'change',
        atualizarResumoDistribuicao
    );

});

formGerarLista.addEventListener(
    'submit',
    function (evento) {

        if (
            gruposMistosSelecionados() &&
            obterSalasSelecionadas().length === 0
        ) {

            evento.preventDefault();

            erroSalas.classList.add('visivel');

            document.querySelector(
                '.selecao-salas'
            ).scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });

        }

    }
);

atualizarConfiguracoesGrupos();

atualizarQuantidadeGrupo();

</script>

</body>

</html>