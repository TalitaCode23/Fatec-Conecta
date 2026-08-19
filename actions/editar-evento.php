<?php

session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../pages/login.php");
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
    header(
        "Location: ../pages/dashboard.php?erro=sem_permissao"
    );
    exit();
}

require_once "../config/conexao.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header(
        "Location: ../pages/coordenador/gerenciar-eventos.php"
    );
    exit();
}


/*
|--------------------------------------------------------------------------
| DADOS DO EVENTO
|--------------------------------------------------------------------------
*/

$eventoId = filter_input(
    INPUT_POST,
    'evento_id',
    FILTER_VALIDATE_INT
);

$nome = trim(
    $_POST['nome'] ?? ''
);

$descricao = trim(
    $_POST['descricao'] ?? ''
);

$tipo = trim(
    $_POST['tipo'] ?? ''
);

$dataEvento =
    $_POST['data_evento'] ?? '';

$horario =
    $_POST['horario'] ?? '';

$dataLimite =
    $_POST['data_limite'] ?? '';

$tipoInscricao =
    $_POST['tipo_inscricao'] ?? '';


/*
|--------------------------------------------------------------------------
| CERTIFICADO
|--------------------------------------------------------------------------
*/

$certificado = isset(
    $_POST['certificado']
)
    ? (int) $_POST['certificado']
    : 0;


/*
|--------------------------------------------------------------------------
| COORDENADOR DO CERTIFICADO
|--------------------------------------------------------------------------
*/

$coordenadorCertificadoId =
    filter_input(
        INPUT_POST,
        'coordenador_certificado_id',
        FILTER_VALIDATE_INT
    );

if (!$coordenadorCertificadoId) {
    $coordenadorCertificadoId = null;
}


/*
|--------------------------------------------------------------------------
| CARGA HORÁRIA
|--------------------------------------------------------------------------
*/

$cargaHoraria = (
    isset($_POST['carga_horaria']) &&
    $_POST['carga_horaria'] !== ''
)
    ? (int) $_POST['carga_horaria']
    : null;


/*
|--------------------------------------------------------------------------
| TEXTO DO CERTIFICADO
|--------------------------------------------------------------------------
*/

$textoCertificado = trim(
    $_POST['texto_certificado']
    ?? ''
);


/*
|--------------------------------------------------------------------------
| VALIDAÇÕES
|--------------------------------------------------------------------------
*/

$erros = [];

if (!$eventoId) {
    $erros[] =
        'Evento inválido.';
}

if ($nome === '') {
    $erros[] =
        'Informe o nome do evento.';
}

if ($tipo === '') {
    $erros[] =
        'Selecione o tipo do evento.';
}

if ($dataEvento === '') {
    $erros[] =
        'Informe a data do evento.';
}

if ($horario === '') {
    $erros[] =
        'Informe o horário do evento.';
}

if ($dataLimite === '') {
    $erros[] =
        'Informe a data limite para inscrição.';
}


/*
|--------------------------------------------------------------------------
| TIPO DE INSCRIÇÃO
|--------------------------------------------------------------------------
*/

if (
    !in_array(
        $tipoInscricao,
        [
            'Simples',
            'Detalhada'
        ],
        true
    )
) {
    $erros[] =
        'Selecione um tipo de inscrição válido.';
}


/*
|--------------------------------------------------------------------------
| DATAS
|--------------------------------------------------------------------------
*/

if (
    $dataEvento !== '' &&
    $dataLimite !== '' &&
    strtotime($dataLimite)
        > strtotime($dataEvento)
) {
    $erros[] =
        'A data limite não pode ser posterior à data do evento.';
}


/*
|--------------------------------------------------------------------------
| CERTIFICADO
|--------------------------------------------------------------------------
*/

if (
    !in_array(
        $certificado,
        [0, 1],
        true
    )
) {
    $certificado = 0;
}


/*
|--------------------------------------------------------------------------
| EVENTO COM CERTIFICADO
|--------------------------------------------------------------------------
*/

if ($certificado === 1) {

    /*
    |--------------------------------------------------------------------------
    | CARGA HORÁRIA
    |--------------------------------------------------------------------------
    */

    if (
        !$cargaHoraria ||
        $cargaHoraria <= 0
    ) {
        $erros[] =
            'Informe a carga horária do evento para emissão do certificado.';
    }


    /*
    |--------------------------------------------------------------------------
    | COORDENADOR RESPONSÁVEL
    |--------------------------------------------------------------------------
    */

    if (!$coordenadorCertificadoId) {

        $erros[] =
            'Selecione o coordenador responsável pelo certificado.';

    } else {

        $sqlCoordenador =
            $pdo->prepare("
                SELECT
                    id,
                    nome,
                    curso_id

                FROM usuarios

                WHERE id = ?
                  AND perfil = 'coordenador'

                LIMIT 1
            ");

        $sqlCoordenador->execute([
            $coordenadorCertificadoId
        ]);

        $coordenador =
            $sqlCoordenador->fetch(
                PDO::FETCH_ASSOC
            );

        if (!$coordenador) {

            $erros[] =
                'O coordenador selecionado é inválido.';
        }
    }

} else {

    /*
    |--------------------------------------------------------------------------
    | EVENTO SEM CERTIFICADO
    |--------------------------------------------------------------------------
    */

    $cargaHoraria = null;

    $textoCertificado = '';

    $coordenadorCertificadoId = null;
}


/*
|--------------------------------------------------------------------------
| GUARDAR DADOS EM CASO DE ERRO
|--------------------------------------------------------------------------
*/

function salvarDadosEdicao(
    array $erros,
    int|string|null $eventoId,
    string $nome,
    string $descricao,
    string $tipo,
    string $dataEvento,
    string $horario,
    string $dataLimite,
    string $tipoInscricao,
    int $certificado,
    ?int $coordenadorCertificadoId,
    ?int $cargaHoraria,
    string $textoCertificado
): void {

    $_SESSION['erros_editar_evento'] =
        $erros;

    $_SESSION['dados_editar_evento'] = [

        'nome' =>
            $nome,

        'descricao' =>
            $descricao,

        'tipo' =>
            $tipo,

        'data_evento' =>
            $dataEvento,

        'horario' =>
            $horario,

        'data_limite' =>
            $dataLimite,

        'tipo_inscricao' =>
            $tipoInscricao,

        'certificado' =>
            $certificado,

        'coordenador_certificado_id' =>
            $coordenadorCertificadoId,

        'carga_horaria' =>
            $cargaHoraria,

        'texto_certificado' =>
            $textoCertificado
    ];

    header(
        "Location: ../pages/coordenador/editar-evento.php?id="
        . $eventoId
    );

    exit();
}


/*
|--------------------------------------------------------------------------
| ERROS DE VALIDAÇÃO
|--------------------------------------------------------------------------
*/

if (!empty($erros)) {

    salvarDadosEdicao(
        $erros,
        $eventoId,
        $nome,
        $descricao,
        $tipo,
        $dataEvento,
        $horario,
        $dataLimite,
        $tipoInscricao,
        $certificado,
        $coordenadorCertificadoId,
        $cargaHoraria,
        $textoCertificado
    );
}


/*
|--------------------------------------------------------------------------
| VERIFICAR SE O EVENTO EXISTE
|--------------------------------------------------------------------------
*/

$sqlEvento = $pdo->prepare("
    SELECT id
    FROM eventos
    WHERE id = ?
    LIMIT 1
");

$sqlEvento->execute([
    $eventoId
]);

if (!$sqlEvento->fetch()) {

    header(
        "Location: ../pages/coordenador/gerenciar-eventos.php?erro=evento"
    );

    exit();
}


/*
|--------------------------------------------------------------------------
| ATUALIZAR EVENTO
|--------------------------------------------------------------------------
*/

try {

    $sql = $pdo->prepare("
        UPDATE eventos

        SET
            nome = ?,
            descricao = ?,
            tipo = ?,
            data_evento = ?,
            horario = ?,
            data_limite = ?,
            tipo_inscricao = ?,
            certificado = ?,
            coordenador_certificado_id = ?,
            carga_horaria = ?,
            texto_certificado = ?

        WHERE id = ?
    ");

    $sql->execute([

        $nome,

        $descricao !== ''
            ? $descricao
            : null,

        $tipo,

        $dataEvento,

        $horario,

        $dataLimite,

        $tipoInscricao,

        $certificado,

        $coordenadorCertificadoId,

        $cargaHoraria,

        $textoCertificado !== ''
            ? $textoCertificado
            : null,

        $eventoId
    ]);


    unset(
        $_SESSION['dados_editar_evento']
    );

    unset(
        $_SESSION['erros_editar_evento']
    );


    header(
        "Location: ../pages/coordenador/gerenciar-eventos.php?atualizado=1"
    );

    exit();


} catch (PDOException $e) {

    salvarDadosEdicao(
        [
            'Não foi possível atualizar o evento.'
        ],
        $eventoId,
        $nome,
        $descricao,
        $tipo,
        $dataEvento,
        $horario,
        $dataLimite,
        $tipoInscricao,
        $certificado,
        $coordenadorCertificadoId,
        $cargaHoraria,
        $textoCertificado
    );
}