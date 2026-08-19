<?php

session_start();

if (!isset($_SESSION['usuario_id'])) {

    header("Location: ../pages/login.php");

    exit();
}

require_once "../config/conexao.php";
require_once "../vendor/autoload.php";

use Dompdf\Dompdf;
use Dompdf\Options;

$usuarioId = (int) $_SESSION['usuario_id'];

$certificadoId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$certificadoId) {

    header(
        "Location: ../pages/meus-certificados.php?erro=certificado"
    );

    exit();
}

$sql = $pdo->prepare("

    SELECT

        c.id,
        c.codigo_validacao,
        c.data_emissao,

        u.nome AS aluno_nome,

        e.id AS evento_id,
        e.nome AS evento_nome,
        e.data_evento,
        e.carga_horaria,
        e.texto_certificado,
        coord.nome AS coordenador_nome,
        curso.nome AS coordenador_curso

    FROM certificados AS c

    INNER JOIN usuarios AS u
        ON u.id = c.usuario_id

    INNER JOIN eventos AS e
        ON e.id = c.evento_id

    LEFT JOIN usuarios AS coord
    ON coord.id = e.coordenador_certificado_id

    LEFT JOIN cursos AS curso
    ON curso.id = coord.curso_id

    INNER JOIN inscricoes AS i
        ON i.usuario_id = c.usuario_id
        AND i.evento_id = c.evento_id

    WHERE c.id = ?
      AND c.usuario_id = ?
      AND e.certificado = 1
      AND i.presenca = 1

    LIMIT 1

");


$sql->execute([

    $certificadoId,
    $usuarioId

]);


$certificado = $sql->fetch(
    PDO::FETCH_ASSOC
);

if (!$certificado) {

    header(
        "Location: ../pages/meus-certificados.php?erro=certificado"
    );

    exit();
}

$nomeAluno = htmlspecialchars(
    $certificado['aluno_nome'],
    ENT_QUOTES,
    'UTF-8'
);


$nomeEvento = htmlspecialchars(
    $certificado['evento_nome'],
    ENT_QUOTES,
    'UTF-8'
);


$codigoValidacao = htmlspecialchars(
    $certificado['codigo_validacao'],
    ENT_QUOTES,
    'UTF-8'
);


$dataEvento = date(
    'd/m/Y',
    strtotime(
        $certificado['data_evento']
    )
);


$dataEmissao = date(
    'd/m/Y',
    strtotime(
        $certificado['data_emissao']
    )
);


$cargaHoraria =
    (int) $certificado['carga_horaria'];

$nomeCoordenador = htmlspecialchars(
    $certificado['coordenador_nome']
        ?? 'Coordenador não informado',
    ENT_QUOTES,
    'UTF-8'
);

$cursoCoordenador = htmlspecialchars(
    $certificado['coordenador_curso']
        ?? 'Curso não informado',
    ENT_QUOTES,
    'UTF-8'
);


if ($cargaHoraria > 0) {

    $cargaTexto =
        $cargaHoraria
        . (
            $cargaHoraria === 1
            ? ' hora'
            : ' horas'
        );

} else {

    $cargaTexto =
        'não informada';
}

$caminhoLogoFatec =
    __DIR__
    . '/../assets/img/logoFatec.jpg';


$caminhoLogoCentro =
    __DIR__
    . '/../assets/img/logo-centro.jpg';


$logoFatec = '';

$logoCentro = '';

if (file_exists($caminhoLogoFatec)) {

    $logoFatec =
        'data:image/jpeg;base64,'
        . base64_encode(
            file_get_contents(
                $caminhoLogoFatec
            )
        );
}


if (file_exists($caminhoLogoCentro)) {

    $logoCentro =
        'data:image/jpeg;base64,'
        . base64_encode(
            file_get_contents(
                $caminhoLogoCentro
            )
        );
}

$html = <<<HTML

<!DOCTYPE html>

<html lang="pt-BR">

<head>

<meta charset="UTF-8">

<style>

@page{
    size:A4 landscape;
    margin:0;
}

*{
    box-sizing:border-box;
}

html,
body{
    width:297mm;
    height:210mm;
    margin:0;
    padding:0;
}

body{
    font-family:DejaVu Sans, sans-serif;
    background:#fff;
    color:#34444b;
}

.certificado{
    position:relative;
    width:297mm;
    height:210mm;
    margin:0;
    padding:0;
    overflow:hidden;
    background:#fff;
}

.borda-vermelha{
    position:absolute;
    top:3mm;
    right:3mm;
    bottom:3mm;
    left:3mm;
    border:1.5mm solid #a90000;
}

.borda-azul{
    position:absolute;
    top:6mm;
    right:6mm;
    bottom:6mm;
    left:6mm;
    border:0.6mm solid #17314f;
}

.logo-fatec{
    position:absolute;
    top:16mm;
    left:12mm;
    width:40mm;
    height:auto;
}

.logo-centro{
    position:absolute;
    top:17mm;
    right:12mm;
    width:55mm;
    height:auto;
}

.titulo-area{
    position:absolute;
    top:18mm;
    left:55mm;
    right:55mm;
    text-align:center;
}

.titulo{
    margin:0;
    color:#17314f;
    font-size:39px;
    font-weight:bold;
    letter-spacing:7px;
}

.linha-vermelha{
    width:20mm;
    height:1mm;
    margin:5mm auto 0;
    background:#b80000;
}

.conteudo{
    position:absolute;
    top:62mm;
    left:20mm;
    right:20mm;
    text-align:center;
}

.certificamos{
    margin:0 0 6mm;
    color:#657179;
    font-size:14px;
}

.nome-aluno{
    margin:0 0 8mm;
    color:#26343c;
    font-size:28px;
    font-weight:bold;
}

.descricao{
    width:88%;
    margin:0 auto;
    color:#55636b;
    font-size:13px;
    line-height:2;
    text-align:center;
}

.descricao strong{
    color:#27363e;
    font-weight:bold;
}


 .assinaturas{
    position:absolute;
    left:50%;
    bottom:43mm;
    width:190mm;
    margin-left:-95mm;
}

.assinatura-esquerda{
    position:absolute;
    left:18mm;
    width:58mm;
    text-align:center;
}

.assinatura-direita{
    position:absolute;
    right:18mm;
    width:58mm;
    text-align:center;
}

.linha-assinatura{
    width:100%;
    margin-bottom:2mm;
    border-top:0.3mm solid #68737a;
}

.tipo-assinatura{
    margin-bottom:1mm;
    color:#4d585f;
    font-size:10px;
    text-transform:uppercase;
    text-align:center;
}

.nome-assinatura{
    color:#707a80;
    font-size:8px;
    line-height:1.5;
    text-align:center;
}

   .rodape {
        position: absolute;
        left: 95px;
        right: 95px;
        bottom: 35px;
        padding-top: 8px;
        border-top: 1px solid #cdd3d7;
        color: #879198;
        text-align: center;
        font-size: 8px;
    }


    .codigo {

        color: #3f4b53;
        font-weight: bold;

    }

</style>

</head>


<body>


<div class="certificado">

    <div class="borda-vermelha"></div>

    <div class="borda-azul"></div>

HTML;

if ($logoFatec !== '') {

    $html .= <<<HTML

    <img
        src="{$logoFatec}"
        class="logo-fatec"
        alt="Fatec Araçatuba">

HTML;

}

if ($logoCentro !== '') {

    $html .= <<<HTML

    <img
        src="{$logoCentro}"
        class="logo-centro"
        alt="Centro Paula Souza e Governo do Estado de São Paulo">

HTML;

}

$html .= <<<HTML


    <div class="titulo-area">


        <h1 class="titulo">

            CERTIFICADO

        </h1>


        <div class="linha-vermelha"></div>


    </div>


    <div class="conteudo">


        <p class="certificamos">

            Certificamos que

        </p>


        <div class="nome-aluno">

            {$nomeAluno}

        </div>


        <p class="descricao">

            participou do evento

            <strong>

                “{$nomeEvento}”

            </strong>,

            realizado em

            <strong>

                {$dataEvento}

            </strong>,

            promovido pela

            <strong>

                Fatec Araçatuba
                Profº Fernando Amaral de Almeida Prado

            </strong>,

            com carga horária total de

            <strong>

                {$cargaTexto}

            </strong>.

        </p>


    </div>


    <div class="assinaturas">


        <div class="assinatura-esquerda">


            <div class="linha-assinatura"></div>


            <div class="tipo-assinatura">

                INSTITUIÇÃO DE ENSINO

            </div>


            <div class="nome-assinatura">

                Prof. Dr. Giuliano Pierre Estevam

                <br>

                Diretor da Fatec Araçatuba

            </div>


        </div>

        <div class="assinatura-direita">

        <div class="linha-assinatura"></div>

        <div class="tipo-assinatura">

             COORDENAÇÃO DO CURSO

        </div>

    <div class="nome-assinatura">

        {$nomeCoordenador}

        <br>

        Coordenador do curso de

        <br>

        {$cursoCoordenador}

    </div>

    </div>

    </div>


    <div class="rodape">


        Emitido em

        {$dataEmissao}


        &nbsp;&nbsp;

        |

        &nbsp;&nbsp;


        Código de validação:


        <span class="codigo">

            {$codigoValidacao}

        </span>


    </div>


</div>


</body>


</html>

HTML;

$options = new Options();


$options->set(
    'defaultFont',
    'DejaVu Sans'
);

$options->set(
    'isRemoteEnabled',
    false
);


$dompdf = new Dompdf(
    $options
);

$dompdf->loadHtml(
    $html,
    'UTF-8'
);

$dompdf->setPaper(
    'A4',
    'landscape'
);

$dompdf->render();

$nomeArquivoEvento = iconv(
    'UTF-8',
    'ASCII//TRANSLIT//IGNORE',
    $certificado['evento_nome']
);


$nomeArquivoEvento = preg_replace(
    '/[^a-zA-Z0-9_-]/',
    '_',
    $nomeArquivoEvento
);


$nomeArquivoEvento = preg_replace(
    '/_+/',
    '_',
    $nomeArquivoEvento
);


$nomeArquivoEvento = trim(
    $nomeArquivoEvento,
    '_'
);


if ($nomeArquivoEvento === '') {

    $nomeArquivoEvento =
        'evento';

}


$nomeArquivo =
    'certificado_'
    . $nomeArquivoEvento
    . '.pdf';

$dompdf->stream(

    $nomeArquivo,

    [

        'Attachment' => true

    ]

);


exit();