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

$eventoId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$eventoId) {
    header("Location: gerenciar-eventos.php?erro=evento");
    exit();
}

$sql = $pdo->prepare("
    SELECT
    id,
    nome,
    descricao,
    tipo,
    data_evento,
    horario,
    data_limite,
    tipo_inscricao,
    certificado,
    coordenador_certificado_id,
    carga_horaria,
    texto_certificado
    FROM eventos
    WHERE id = ?
    LIMIT 1
");

$sql->execute([$eventoId]);

$evento = $sql->fetch(PDO::FETCH_ASSOC);

if (!$evento) {
    header("Location: gerenciar-eventos.php?erro=evento");
    exit();
}

$erros = $_SESSION['erros_editar_evento'] ?? [];
$dados = $_SESSION['dados_editar_evento'] ?? [];

unset($_SESSION['erros_editar_evento']);
unset($_SESSION['dados_editar_evento']);

if (!empty($dados)) {
    $evento = array_merge($evento, $dados);
}

$tipoInscricaoSelecionado =
    $evento['tipo_inscricao'] ?? 'Simples';

$certificadoSelecionado =
    (int) ($evento['certificado'] ?? 0);

$sqlCoordenadores = $pdo->query("
    SELECT
        u.id,
        u.nome,
        c.nome AS curso_nome

    FROM usuarios u

    LEFT JOIN cursos c
        ON c.id = u.curso_id

    WHERE u.perfil = 'coordenador'

    ORDER BY
        c.nome,
        u.nome
");

$coordenadores =
    $sqlCoordenadores->fetchAll(
        PDO::FETCH_ASSOC
    );

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Editar Evento | FATEC Conecta</title>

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

        <div class="container">

            <div class="page-title">

                <span class="page-subtitle">
                    Gerenciamento
                </span>

                <h2>
                    Editar Evento
                </h2>

                <p>
                    Atualize as informações do evento selecionado.
                </p>

            </div>

            <?php if (!empty($erros)): ?>

                <div class="mensagem erro">

                    <span>⚠</span>

                    <div>

                        <?php foreach ($erros as $erro): ?>

                            <p>
                                <?= htmlspecialchars($erro) ?>
                            </p>

                        <?php endforeach; ?>

                    </div>

                </div>

            <?php endif; ?>

            <form
                action="../../actions/editar-evento.php"
                method="POST"
                class="form-evento">

                <input
                    type="hidden"
                    name="evento_id"
                    value="<?= (int) $evento['id'] ?>">

                <div class="form-group">

                    <label for="nome">
                        Nome do Evento
                    </label>

                    <input
                        type="text"
                        id="nome"
                        name="nome"
                        maxlength="150"
                        value="<?= htmlspecialchars($evento['nome']) ?>"
                        required>

                </div>

                <div class="form-group">

                    <label for="descricao">
                        Descrição
                    </label>

                    <textarea
                        id="descricao"
                        name="descricao"
                        rows="5"><?= htmlspecialchars($evento['descricao'] ?? '') ?></textarea>

                </div>

                <div class="form-group">

                    <label for="tipo">
                        Tipo do Evento
                    </label>

                    <select
                        id="tipo"
                        name="tipo"
                        required>

                        <option value="">
                            Selecione
                        </option>

                        <?php

                        $tipos = [
                            'Palestra',
                            'Workshop',
                            'Maratona de Programação',
                            'Fatec Aberta',
                            'Hackathon',
                            'Outro'
                        ];

                        ?>

                        <?php foreach ($tipos as $tipo): ?>

                            <option
                                value="<?= htmlspecialchars($tipo) ?>"
                                <?= $evento['tipo'] === $tipo
                                    ? 'selected'
                                    : '' ?>>

                                <?= htmlspecialchars($tipo) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="linha">

                    <div class="form-group">

                        <label for="data_evento">
                            Data do Evento
                        </label>

                        <input
                            type="date"
                            id="data_evento"
                            name="data_evento"
                            value="<?= htmlspecialchars($evento['data_evento']) ?>"
                            required>

                    </div>

                    <div class="form-group">

                        <label for="horario">
                            Horário
                        </label>

                        <input
                            type="time"
                            id="horario"
                            name="horario"
                            value="<?= htmlspecialchars(
                                substr($evento['horario'], 0, 5)
                            ) ?>"
                            required>

                    </div>

                </div>

                <div class="form-group">

                    <label for="data_limite">
                        Data Limite para Inscrição
                    </label>

                    <input
                        type="date"
                        id="data_limite"
                        name="data_limite"
                        value="<?= htmlspecialchars($evento['data_limite']) ?>"
                        required>

                    <small>
                        A data limite não pode ser posterior à data do evento.
                    </small>

                </div>
                <div class="form-group">

    <label>
        Emitir certificado?
    </label>

    <div class="radio-group">

        <label class="radio-card">

            <input
                type="radio"
                name="certificado"
                value="1"
                id="certificadoSim"
                <?= $certificadoSelecionado === 1
                    ? 'checked'
                    : '' ?>>

            <span>

                <strong>Sim</strong>

                <small>
                    O evento emitirá certificados.
                </small>

            </span>

        </label>

        <label class="radio-card">

            <input
                type="radio"
                name="certificado"
                value="0"
                id="certificadoNao"
                <?= $certificadoSelecionado === 0
                    ? 'checked'
                    : '' ?>>

            <span>

                <strong>Não</strong>

                <small>
                    O evento não emitirá certificados.
                </small>

            </span>

        </label>

    </div>

</div>


<div
    id="camposCertificado"
    class="campos-certificado">

    <div class="form-group">

        <label for="coordenador_certificado_id">

            Coordenador responsável

        </label>

        <select
            id="coordenador_certificado_id"
            name="coordenador_certificado_id">

            <option value="">

                Selecione

            </option>

            <?php foreach ($coordenadores as $coordenador): ?>

                <option
                    value="<?= (int) $coordenador['id'] ?>"
                    <?= (
                        (string)
                        ($evento['coordenador_certificado_id'] ?? '')
                        ===
                        (string)
                        $coordenador['id']
                    )
                        ? 'selected'
                        : '' ?>>

                    <?= htmlspecialchars(
                        $coordenador['nome']
                    ) ?>

                    <?php if (
                        !empty(
                            $coordenador['curso_nome']
                        )
                    ): ?>

                        —
                        <?= htmlspecialchars(
                            $coordenador['curso_nome']
                        ) ?>

                    <?php endif; ?>

                </option>

            <?php endforeach; ?>

        </select>

    </div>

    <div class="form-group">

        <label for="carga_horaria">

            Carga Horária

        </label>

        <input
            type="number"
            min="1"
            id="carga_horaria"
            name="carga_horaria"
            value="<?= htmlspecialchars(
                $evento['carga_horaria'] ?? ''
            ) ?>">

    </div>

    <div class="form-group">

        <label for="texto_certificado">

            Texto Complementar

        </label>

        <textarea
            id="texto_certificado"
            name="texto_certificado"
            rows="4"><?= htmlspecialchars(
                $evento['texto_certificado'] ?? ''
            ) ?></textarea>

    </div>

</div>

                <div class="form-group">

                    <label>
                        Tipo de Inscrição
                    </label>

                    <div class="radio-group">

                        <label class="radio-card">

                            <input
                                type="radio"
                                name="tipo_inscricao"
                                value="Simples"
                                <?= $tipoInscricaoSelecionado === 'Simples'
                                    ? 'checked'
                                    : '' ?>>

                            <span>

                                <strong>Simples</strong>

                                <small>
                                    O aluno confirma a inscrição diretamente.
                                </small>

                            </span>

                        </label>

                        <label class="radio-card">

                            <input
                                type="radio"
                                name="tipo_inscricao"
                                value="Detalhada"
                                <?= $tipoInscricaoSelecionado === 'Detalhada'
                                    ? 'checked'
                                    : '' ?>>

                            <span>

                                <strong>Detalhada</strong>

                                <small>
                                    O aluno informa nome completo e semestre.
                                </small>

                            </span>

                        </label>

                    </div>

                </div>

                <div class="form-actions">

                    <a
                        href="gerenciar-eventos.php"
                        class="btn-cancelar">

                        Cancelar

                    </a>

                    <button
                        type="submit"
                        class="btn-salvar">

                        Salvar Alterações

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<script>

const dataEvento =
document.getElementById('data_evento');

const dataLimite =
document.getElementById('data_limite');

function atualizarDataLimite() {

    if (!dataEvento.value) {
        dataLimite.removeAttribute('max');
        return;
    }

    dataLimite.max = dataEvento.value;

    if (
        dataLimite.value &&
        dataLimite.value > dataEvento.value
    ) {
        dataLimite.value = '';
    }
}

dataEvento.addEventListener('change',atualizarDataLimite);

atualizarDataLimite();

const certificadoSim =
document.getElementById('certificadoSim');

const certificadoNao =
document.getElementById('certificadoNao');

const camposCertificado =
document.getElementById('camposCertificado');

const cargaHoraria =
document.getElementById('carga_horaria');

const coordenadorCertificado =
document.getElementById('coordenador_certificado_id');


function atualizarCamposCertificado() {

    if (certificadoSim.checked) {

        camposCertificado.style.display =
            'block';

        cargaHoraria.required = true;

        coordenadorCertificado.required = true;

    } else {

        camposCertificado.style.display =
            'none';

        cargaHoraria.required = false;

        coordenadorCertificado.required = false;
    }
}

certificadoSim.addEventListener('change',atualizarCamposCertificado);

certificadoNao.addEventListener('change',atualizarCamposCertificado);

atualizarCamposCertificado();

</script>

</body>
</html>