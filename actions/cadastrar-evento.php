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
    header("Location: ../pages/dashboard.php?erro=sem_permissao");
    exit();
}

require_once "../config/conexao.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pages/coordenador/cadastrar-evento.php");
    exit();
}


/*
|--------------------------------------------------------------------------
| DADOS DO EVENTO
|--------------------------------------------------------------------------
*/

$nome = trim($_POST['nome'] ?? '');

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

$criadoPor =
    (int) $_SESSION['usuario_id'];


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
| COORDENADOR RESPONSÁVEL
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

$textoCertificado =
    trim(
        $_POST['texto_certificado']
        ?? ''
    );


/*
|--------------------------------------------------------------------------
| VALIDAÇÕES
|--------------------------------------------------------------------------
*/

$erros = [];


/*
|--------------------------------------------------------------------------
| NOME
|--------------------------------------------------------------------------
*/

if ($nome === '') {

    $erros[] =
        'Informe o nome do evento.';
}


/*
|--------------------------------------------------------------------------
| TIPO
|--------------------------------------------------------------------------
*/

if ($tipo === '') {

    $erros[] =
        'Selecione o tipo do evento.';
}


/*
|--------------------------------------------------------------------------
| DATA DO EVENTO
|--------------------------------------------------------------------------
*/

if ($dataEvento === '') {

    $erros[] =
        'Informe a data do evento.';
}


/*
|--------------------------------------------------------------------------
| HORÁRIO
|--------------------------------------------------------------------------
*/

if ($horario === '') {

    $erros[] =
        'Informe o horário do evento.';
}


/*
|--------------------------------------------------------------------------
| DATA LIMITE
|--------------------------------------------------------------------------
*/

if ($dataLimite === '') {

    $erros[] =
        'Informe a data limite para inscrição.';
}


/*
|--------------------------------------------------------------------------
| TIPO DE INSCRIÇÃO
|--------------------------------------------------------------------------
*/

$tiposInscricaoPermitidos = [
    'Simples',
    'Detalhada'
];

if (
    !in_array(
        $tipoInscricao,
        $tiposInscricaoPermitidos,
        true
    )
) {

    $erros[] =
        'Selecione um tipo de inscrição válido.';
}


/*
|--------------------------------------------------------------------------
| VALIDAÇÃO DAS DATAS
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
| VALIDAR CERTIFICADO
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
| SE O EVENTO TIVER CERTIFICADO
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

        /*
        |--------------------------------------------------------------------------
        | VERIFICAR SE O USUÁRIO É REALMENTE COORDENADOR
        |--------------------------------------------------------------------------
        */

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
    |
    | Limpamos os campos relacionados.
    |--------------------------------------------------------------------------
    */

    $cargaHoraria = null;

    $textoCertificado = '';

    $coordenadorCertificadoId = null;
}


/*
|--------------------------------------------------------------------------
| SE HOUVER ERROS
|--------------------------------------------------------------------------
*/

if (!empty($erros)) {

    $_SESSION['erros_evento'] =
        $erros;


    $_SESSION['dados_evento'] = [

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
        "Location: ../pages/coordenador/cadastrar-evento.php"
    );

    exit();
}


/*
|--------------------------------------------------------------------------
| CADASTRAR EVENTO
|--------------------------------------------------------------------------
*/

try {

    $sql = $pdo->prepare("

        INSERT INTO eventos (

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

            texto_certificado,

            criado_por

        )

        VALUES (

            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?

        )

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

        $criadoPor

    ]);


/*
|--------------------------------------------------------------------------
| LIMPAR DADOS DA SESSÃO
|--------------------------------------------------------------------------
*/

    unset(
        $_SESSION['dados_evento']
    );

    unset(
        $_SESSION['erros_evento']
    );


/*
|--------------------------------------------------------------------------
| SUCESSO
|--------------------------------------------------------------------------
*/

    header(
        "Location: ../pages/coordenador/cadastrar-evento.php?sucesso=1"
    );

    exit();


} catch (PDOException $e) {


/*
|--------------------------------------------------------------------------
| ERRO NO BANCO
|--------------------------------------------------------------------------
*/

    $_SESSION['erros_evento'] = [

        'Não foi possível cadastrar o evento.'

    ];


    $_SESSION['dados_evento'] = [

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
        "Location: ../pages/coordenador/cadastrar-evento.php"
    );

    exit();
}