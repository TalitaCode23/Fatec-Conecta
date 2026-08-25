<?php

session_start();

require_once '../../config/conexao.php';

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

$erros = $_SESSION['erros_evento'] ?? [];
$dados = $_SESSION['dados_evento'] ?? [];

unset($_SESSION['erros_evento']);
unset($_SESSION['dados_evento']);

$tipoInscricaoSelecionado =
    $dados['tipo_inscricao'] ?? 'Simples';

$sqlCoordenadores = $pdo->query("
    SELECT
        u.id,
        u.nome,
        c.nome AS curso_nome

    FROM usuarios AS u

    LEFT JOIN cursos AS c
        ON c.id = u.curso_id

    WHERE u.perfil = 'coordenador'

    ORDER BY
        c.nome,
        u.nome
");

$coordenadores = $sqlCoordenadores->fetchAll(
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

    <title>
        Cadastrar Evento | FATEC Conecta
    </title>

    <link rel="stylesheet" href="../../assets/css/dashboard.css">

    <link rel="stylesheet" href="../../assets/css/coordenador.css">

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
                    Cadastrar Evento
                </h2>

                <p>
                    Preencha as informações básicas do evento acadêmico.
                </p>

            </div>

            <?php if (isset($_GET['sucesso'])): ?>

                <div class="mensagem sucesso">

                    <span>
                        ✓
                    </span>

                    Evento cadastrado com sucesso!

                </div>

            <?php endif; ?>

            <?php if (!empty($erros)): ?>

                <div class="mensagem erro">

                    <span>
                        ⚠
                    </span>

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
                action="../../actions/cadastrar-evento.php"
                method="POST"
                class="form-evento">

                <div class="form-group">

                    <label for="nome">
                        Nome do Evento
                    </label>

                    <input
                        type="text"
                        id="nome"
                        name="nome"
                        maxlength="150"
                        value="<?= htmlspecialchars($dados['nome'] ?? '') ?>"
                        placeholder="Ex.: Semana da Tecnologia"
                        required>

                </div>

                <div class="form-group">

                    <label for="descricao">
                        Descrição
                    </label>

                    <textarea
                        id="descricao"
                        name="descricao"
                        rows="5"
                        placeholder="Descreva brevemente o evento..."><?= htmlspecialchars($dados['descricao'] ?? '') ?></textarea>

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

                        <option
                            value="Palestra"
                            <?= ($dados['tipo'] ?? '') === 'Palestra'
                                ? 'selected'
                                : '' ?>>

                            Palestra

                        </option>

                        <option
                            value="Workshop"
                            <?= ($dados['tipo'] ?? '') === 'Workshop'
                                ? 'selected'
                                : '' ?>>

                            Workshop

                        </option>

                        <option
                            value="Maratona de Programação"
                            <?= ($dados['tipo'] ?? '') === 'Maratona de Programação'
                                ? 'selected'
                                : '' ?>>

                            Maratona de Programação

                        </option>

                        <option
                            value="Fatec Aberta"
                            <?= ($dados['tipo'] ?? '') === 'Fatec Aberta'
                                ? 'selected'
                                : '' ?>>

                            Fatec Aberta

                        </option>

                        <option
                            value="Hackathon"
                            <?= ($dados['tipo'] ?? '') === 'Hackathon'
                                ? 'selected'
                                : '' ?>>

                            Hackathon

                        </option>

                        <option
                            value="Outro"
                            <?= ($dados['tipo'] ?? '') === 'Outro'
                                ? 'selected'
                                : '' ?>>

                            Outro

                        </option>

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
                            value="<?= htmlspecialchars($dados['data_evento'] ?? '') ?>"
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
                            value="<?= htmlspecialchars($dados['horario'] ?? '') ?>"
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
                        value="<?= htmlspecialchars($dados['data_limite'] ?? '') ?>"
                        required>

                    <small>
                        A data limite não pode ser posterior à data do evento.
                    </small>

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

                                <strong>
                                    Simples
                                </strong>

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

                                <strong>
                                    Detalhada
                                </strong>

                                <small>
                                    O aluno informa nome completo e semestre.
                                </small>

                            </span>

                        </label>

                    </div>

                </div>
                <div class="form-group">

    <label>Certificado</label>

    <div class="radio-group">

        <label class="radio-card">

            <input
                type="radio"
                name="certificado"
                value="1"
                id="certificadoSim">

            <span>

                <strong>Sim</strong>

                <small>
                    O evento permitirá emissão de certificados.
                </small>

            </span>

        </label>

        <label class="radio-card">

            <input
                type="radio"
                name="certificado"
                value="0"
                id="certificadoNao"
                checked>

            <span>

                <strong>Não</strong>

                <small>
                    O evento não terá certificado.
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
        Coordenador responsável pelo certificado
    </label>

    <select
        id="coordenador_certificado_id"
        name="coordenador_certificado_id">

        <option value="">
            Selecione o coordenador
        </option>

        <?php foreach ($coordenadores as $coordenador): ?>

            <option
                value="<?= (int) $coordenador['id'] ?>"
                <?= (
                    (string) (
                        $dados['coordenador_certificado_id']
                        ?? ''
                    )
                    ===
                    (string) $coordenador['id']
                )
                    ? 'selected'
                    : ''
                ?>>

                <?= htmlspecialchars(
                    $coordenador['nome']
                ) ?>

                <?php if (
                    !empty($coordenador['curso_nome'])
                ): ?>

                    —
                    <?= htmlspecialchars(
                        $coordenador['curso_nome']
                    ) ?>

                <?php endif; ?>

            </option>

        <?php endforeach; ?>

    </select>

    <small>
        Selecione o coordenador do curso
        responsável pelo certificado.
    </small>
</div>

<div class="form-group">

    <label>
        Certificado com assinatura digital?
    </label>

    <div class="radio-group">

        <label class="radio-card">

            <input
                type="radio"
                name="assinatura_digital"
                value="1"
                id="assinaturaSim">

            <span>
                <strong>Sim</strong>
                <small>
                    O certificado exibirá as assinaturas digitais do diretor e do coordenador.
                </small>
            </span>

        </label>

        <label class="radio-card">

            <input
                type="radio"
                name="assinatura_digital"
                value="0"
                id="assinaturaNao"
                checked>

            <span>
                <strong>Não</strong>
                <small>
                    O certificado será gerado sem imagens de assinatura.
                </small>
            </span>

        </label>

    </div>

</div>
    <div class="form-group">

        <label for="carga_horaria">
            Carga Horária
        </label>

        <input
            type="number"
            id="carga_horaria"
            name="carga_horaria"
            min="1"
            placeholder="Ex: 4">

        <small>
            Informe a quantidade de horas do evento.
        </small>

    </div>

    <div class="form-group">

        <label for="texto_certificado">
            Texto complementar
        </label>

        <textarea
            id="texto_certificado"
            name="texto_certificado"
            rows="4"
            maxlength="500"
            placeholder="Texto opcional para complementar o certificado."></textarea>

    </div>

</div>
                <div class="form-actions">

                    <a
                        href="../dashboard.php"
                        class="btn-cancelar">

                        Cancelar

                    </a>

                    <button
                        type="submit"
                        class="btn-salvar">

                        Cadastrar Evento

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

dataEvento.addEventListener(
    'change',
    atualizarDataLimite
);

atualizarDataLimite();

const certificadoSim =
    document.getElementById('certificadoSim');

const certificadoNao =
    document.getElementById('certificadoNao');

const camposCertificado =
    document.getElementById('camposCertificado');

const cargaHoraria =
    document.getElementById('carga_horaria');

const textoCertificado =
    document.getElementById('texto_certificado');

const coordenadorCertificado =
    document.getElementById('coordenador_certificado_id');

const assinaturaSim =
    document.getElementById('assinaturaSim');

const assinaturaNao =
    document.getElementById('assinaturaNao');


function atualizarCamposCertificado() {

    if (certificadoSim.checked) {

        camposCertificado.classList.add(
            'visivel'
        );

        cargaHoraria.required = true;

        coordenadorCertificado.required = true;

    } else {

        camposCertificado.classList.remove(
            'visivel'
        );

        cargaHoraria.required = false;

        coordenadorCertificado.required = false;

        cargaHoraria.value = '';

        coordenadorCertificado.value = '';

        if (textoCertificado) {
            textoCertificado.value = '';
        }
    }
}

certificadoSim.addEventListener(
    'change',
    atualizarCamposCertificado
);

certificadoNao.addEventListener(
    'change',
    atualizarCamposCertificado
);

atualizarCamposCertificado();

</script>

</body>

</html>