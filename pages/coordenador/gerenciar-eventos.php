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

$pesquisa = trim($_GET['pesquisa'] ?? '');

if ($pesquisa !== '') {

    $sql = $pdo->prepare("
        SELECT *
        FROM eventos
        WHERE nome LIKE ?
        ORDER BY data_evento DESC, horario DESC
    ");

    $sql->execute([
        "%{$pesquisa}%"
    ]);

} else {

    $sql = $pdo->query("
        SELECT *
        FROM eventos
        ORDER BY data_evento DESC, horario DESC
    ");
}

$eventos = $sql->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Gerenciar Eventos | FATEC Conecta
    </title>

    <link
        rel="stylesheet"
        href="../../assets/css/dashboard.css">

    <link
        rel="stylesheet"
        href="../../assets/css/coordenador.css">

</head>

<body>

<div class="layout">

    <?php include("../../includes/sidebar.php"); ?>

    <div class="conteudo">

        <?php include("../../includes/header.php"); ?>

        <div class="page-title">

            <span class="page-subtitle">
                Gerenciamento
            </span>

            <h2>
                Gerenciar Eventos
            </h2>

            <p>
                Todos os eventos cadastrados no sistema.
            </p>

        </div>

        <?php if (isset($_GET['atualizado'])): ?>

            <div class="mensagem sucesso">

                <span>✓</span>

                Evento atualizado com sucesso!

            </div>

        <?php endif; ?>

        <?php if (isset($_GET['excluido'])): ?>

            <div class="mensagem sucesso">

                <span>✓</span>

                Evento excluído com sucesso!

            </div>

        <?php endif; ?>

        <?php if (isset($_GET['erro'])): ?>

            <div class="mensagem erro">

                <span>⚠</span>

                <?php

                switch ($_GET['erro']) {

                    case 'evento':
                        echo 'O evento informado não foi encontrado.';
                        break;

                    case 'excluir':
                        echo 'Não foi possível excluir o evento.';
                        break;

                    default:
                        echo 'Não foi possível realizar a operação.';
                }

                ?>

            </div>

        <?php endif; ?>

        <div class="topo-tabela">

            <a
                href="cadastrar-evento.php"
                class="btn-salvar">

                + Novo Evento

            </a>

        </div>

        <div class="barra-filtros">

            <div class="campo-pesquisa">

                <input
                    type="text"
                    id="pesquisaEvento"
                    placeholder="Pesquisar evento..."
                    value="<?= htmlspecialchars($pesquisa) ?>">

            </div>

            <?php if ($pesquisa !== ''): ?>

                <a
                    href="gerenciar-eventos.php"
                    class="limpar-pesquisa">

                    Limpar pesquisa

                </a>

            <?php endif; ?>

        </div>

        <div class="tabela-container">

            <table class="tabela-eventos">

                <thead>

                    <tr>

                        <th>Evento</th>

                        <th>Tipo</th>

                        <th>Data</th>

                        <th>Status</th>

                        <th>Inscrição</th>

                        <th>Ações</th>

                    </tr>

                </thead>

                <tbody>

                    <?php if (!empty($eventos)): ?>

                        <?php foreach ($eventos as $evento): ?>

                            <?php

                            $inscricoesAbertas =
                                strtotime($evento['data_limite']) >=
                                strtotime(date('Y-m-d'));

                            ?>

                            <tr>

                                <td>

                                    <strong class="nome-evento">

                                        <?= htmlspecialchars($evento['nome']) ?>

                                    </strong>

                                </td>

                                <td>

                                    <?= htmlspecialchars(
                                        $evento['tipo'] ?? 'Não informado'
                                    ) ?>

                                </td>

                                <td>

                                    <?= !empty($evento['data_evento'])
                                        ? date(
                                            'd/m/Y',
                                            strtotime($evento['data_evento'])
                                        )
                                        : 'Não informada' ?>

                                </td>

                                <td>

                                    <?php if ($inscricoesAbertas): ?>

                                        <span class="status aberto">
                                            Aberto
                                        </span>

                                    <?php else: ?>

                                        <span class="status fechado">
                                            Encerrado
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <span class="tipo-inscricao">

                                        <?= htmlspecialchars(
                                            $evento['tipo_inscricao']
                                        ) ?>

                                    </span>

                                </td>

                                <td class="acoes">

                                    <a
                                        href="editar-evento.php?id=<?= (int) $evento['id'] ?>"
                                        class="acao editar"
                                        title="Editar evento"
                                        aria-label="Editar evento">

                                        ✏️

                                    </a>

                                    <button
                                        type="button"
                                        class="acao excluir abrir-modal-exclusao"
                                        title="Excluir evento"
                                        aria-label="Excluir evento"
                                        data-id="<?= (int) $evento['id'] ?>"
                                        data-nome="<?= htmlspecialchars(
                                            $evento['nome'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>">

                                        🗑️

                                    </button>

                                    <a
                                        href="gerenciar-inscricoes.php?id=<?= (int) $evento['id'] ?>"
                                        class="acao inscritos"
                                        title="Ver inscritos"
                                        aria-label="Ver inscritos">

                                        👥

                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td
                                colspan="6"
                                class="tabela-vazia">

                                <div>

                                    <span class="tabela-vazia-icone">
                                        📅
                                    </span>

                                    <strong>
                                        Nenhum evento encontrado
                                    </strong>

                                    <p>
                                        Não existem eventos correspondentes à pesquisa.
                                    </p>

                                </div>

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<!-- MODAL DE EXCLUSÃO -->

<div
    id="modalExclusao"
    class="modal-exclusao"
    aria-hidden="true">

    <div
        class="modal-exclusao-conteudo"
        role="dialog"
        aria-modal="true"
        aria-labelledby="tituloModalExclusao">

        <button
            type="button"
            id="fecharModalExclusao"
            class="modal-fechar"
            aria-label="Fechar modal">

            &times;

        </button>

        <div class="modal-icone-exclusao">

            🗑️

        </div>

        <h2 id="tituloModalExclusao">
            Excluir Evento
        </h2>

        <p class="modal-texto">

            Tem certeza de que deseja excluir este evento?

        </p>

        <strong
            id="nomeEventoExclusao"
            class="modal-nome-evento">
        </strong>

        <div class="modal-alerta">

            <span>⚠</span>

            Esta ação não poderá ser desfeita.

        </div>

        <form
            action="../../actions/excluir-evento.php"
            method="POST"
            class="modal-acoes">

            <input
                type="hidden"
                id="eventoIdExclusao"
                name="evento_id">

            <button
                type="button"
                id="cancelarExclusao"
                class="botao-modal-cancelar">

                Cancelar

            </button>

            <button
                type="submit"
                class="botao-modal-excluir">

                Excluir

            </button>

        </form>

    </div>

</div>

<script>

const campoPesquisa =
    document.getElementById('pesquisaEvento');

let temporizadorPesquisa;

if (campoPesquisa) {

    campoPesquisa.addEventListener('input', function () {

        clearTimeout(temporizadorPesquisa);

        temporizadorPesquisa = setTimeout(function () {

            const valor = campoPesquisa.value.trim();
            const url = new URL(window.location.href);

            if (valor !== '') {

                url.searchParams.set('pesquisa', valor);

            } else {

                url.searchParams.delete('pesquisa');

            }

            url.searchParams.delete('atualizado');
            url.searchParams.delete('excluido');
            url.searchParams.delete('erro');

            window.location.href = url.toString();

        }, 500);

    });
}

/*
|--------------------------------------------------------------------------
| Modal de exclusão
|--------------------------------------------------------------------------
*/

const modalExclusao =
    document.getElementById('modalExclusao');

const eventoIdExclusao =
    document.getElementById('eventoIdExclusao');

const nomeEventoExclusao =
    document.getElementById('nomeEventoExclusao');

const fecharModalExclusao =
    document.getElementById('fecharModalExclusao');

const cancelarExclusao =
    document.getElementById('cancelarExclusao');

const botoesExcluir =
    document.querySelectorAll('.abrir-modal-exclusao');

function abrirModalExclusao(id, nome) {

    eventoIdExclusao.value = id;
    nomeEventoExclusao.textContent = nome;

    modalExclusao.classList.add('aberto');
    modalExclusao.setAttribute('aria-hidden', 'false');

    document.body.classList.add('modal-aberto');
}

function fecharModal() {

    modalExclusao.classList.remove('aberto');
    modalExclusao.setAttribute('aria-hidden', 'true');

    eventoIdExclusao.value = '';
    nomeEventoExclusao.textContent = '';

    document.body.classList.remove('modal-aberto');
}

botoesExcluir.forEach(function (botao) {

    botao.addEventListener('click', function () {

        abrirModalExclusao(
            this.dataset.id,
            this.dataset.nome
        );

    });
});

fecharModalExclusao.addEventListener(
    'click',
    fecharModal
);

cancelarExclusao.addEventListener(
    'click',
    fecharModal
);

modalExclusao.addEventListener('click', function (evento) {

    if (evento.target === modalExclusao) {
        fecharModal();
    }

});

document.addEventListener('keydown', function (evento) {

    if (
        evento.key === 'Escape' &&
        modalExclusao.classList.contains('aberto')
    ) {
        fecharModal();
    }

});

</script>

</body>
</html>