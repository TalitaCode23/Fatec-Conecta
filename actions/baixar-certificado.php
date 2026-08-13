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
    header("Location: ../pages/meus-certificados.php?erro=certificado");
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
        e.texto_certificado

    FROM certificados AS c

    INNER JOIN usuarios AS u
        ON u.id = c.usuario_id

    INNER JOIN eventos AS e
        ON e.id = c.evento_id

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
    strtotime($certificado['data_evento'])
);

$dataEmissao = date(
    'd/m/Y',
    strtotime($certificado['data_emissao'])
);

$cargaHoraria =
    (int) $certificado['carga_horaria'];

$textoComplementar = trim(
    (string) (
        $certificado['texto_certificado']
        ?? ''
    )
);

if ($textoComplementar !== '') {

    $textoComplementar = nl2br(
        htmlspecialchars(
            $textoComplementar,
            ENT_QUOTES,
            'UTF-8'
        )
    );
}

if ($cargaHoraria > 0) {

    $textoCarga =
        'com carga horária total de <strong>'
        . $cargaHoraria
        . ($cargaHoraria === 1 ? ' hora' : ' horas')
        . '</strong>';

} else {

    $textoCarga = '';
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
    margin:0;
    padding:0;
}

body{
    font-family:DejaVu Sans, sans-serif;
    color:#28323a;
    background:#fff;
}

.certificado{
    position:relative;
    width:100%;

    /* aumenta a altura */
    height:555px;
    background:#fff;
    page-break-inside:avoid;
}

.borda-externa{
    position:absolute;
    top:22px;
    left:22px;
    right:40px;

    /* borda inferior mais para baixo */
    bottom:1px;
    border:2px solid #17314f;
}

.borda-interna{
    position:absolute;
    top:29px;
    left:29px;
    right:47px;

    /* acompanha a externa */
    bottom:8px;
    border:1px solid #b80000;
}

.conteudo{
    position:relative;
    z-index:2;
    width:100%;
    padding:30px 85px 0 65px;
    text-align:center;
}

.instituicao{
    margin:8px 0 10px;
    color:#b80000;
    font-size:13px;
    font-weight:bold;
    text-transform:uppercase;
    letter-spacing:2px;
}

h1{
    margin:0;
    color:#17314f;
    font-size:40px;
    font-weight:bold;
    letter-spacing:5px;
}

.linha-titulo{
    width:80px;
    height:4px;
    margin:14px auto 25px;
    background:#b80000;
}

.introducao{
    margin:0 0 12px;
    color:#69747c;
    font-size:15px;
}

.nome-aluno{
    margin:0 0 25px;
    color:#202a32;
    font-size:31px;
    font-weight:bold;
}

.texto{
    width:760px;
    margin:0 auto;
    color:#4e5a62;
    font-size:14px;
    line-height:1.9;
    text-align:center;
}

.texto strong{
    color:#26323a;
}

.texto-complementar{
    width:700px;
    margin:14px auto 0;
    color:#68737b;
    font-size:11px;
    line-height:1.5;
}

.rodape{
    position:absolute;

    left:90px;
    right:105px;

    /* quanto menor, mais para baixo */
    bottom:25px;
    text-align:center;
}

.assinatura{
    width:280px;
    margin:0 auto 18px;
    padding-top:7px;
    border-top:1px solid #626d75;
    color:#455159;
    font-size:9px;
}

.dados-validacao{
    padding-top:9px;
    border-top:1px solid #d9dfe2;
    color:#7c878e;
    font-size:8px;
}

.codigo{
    color:#39444c;
    font-weight:bold;
}

</style>

</head>

<body>

<div class="certificado">

    <div class="borda-externa"></div>
    <div class="borda-interna"></div>

    <div class="conteudo">

        <div class="instituicao">
            FATEC ARAÇATUBA
        </div>

        <h1>
            CERTIFICADO
        </h1>

        <div class="linha-titulo"></div>

        <p class="introducao">
            Certificamos que
        </p>

        <div class="nome-aluno">
            {$nomeAluno}
        </div>

        <p class="texto">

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
           Fatec Araçatuba Profº Fernando Amaral de Almeida Prado
        </strong>

HTML;

if ($textoCarga !== '') {

    $html .= <<<HTML

            ,
            {$textoCarga}

HTML;
}

$html .= <<<HTML

            .

        </p>

HTML;


if ($textoComplementar !== '') {

    $html .= <<<HTML

        <div class="texto-complementar">
            {$textoComplementar}
        </div>

HTML;
}

$html .= <<<HTML

        <div class="rodape">

            <div class="assinatura">

                Coordenação responsável pelo evento

            </div>

            <div class="dados-validacao">

                Emitido em {$dataEmissao}

                &nbsp;&nbsp;|&nbsp;&nbsp;

                Código de validação:

                <span class="codigo">
                    {$codigoValidacao}
                </span>

            </div>

        </div>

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

$nomeArquivo =
    'certificado_'
    . preg_replace(
        '/[^a-zA-Z0-9_-]/',
        '_',
        $certificado['evento_nome']
    )
    . '.pdf';

$dompdf->stream(
    $nomeArquivo,
    [
        'Attachment' => true
    ]
);

exit();