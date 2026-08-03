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
    header("Location: ../pages/dashboard.php");
    exit();
}

require_once "../vendor/autoload.php";

use Dompdf\Dompdf;
use Dompdf\Options;

$token = trim($_GET['token'] ?? '');

if (
    $token === '' ||
    !isset($_SESSION['listas_pdf'][$token])
) {
    header(
        "Location: ../pages/coordenador/gerenciar-eventos.php?erro=pdf"
    );
    exit();
}

$dados = $_SESSION['listas_pdf'][$token];

$evento = $dados['evento'] ?? [];
$organizacao = $dados['organizacao'] ?? 'inscricao';

$nomeOrganizacao =
    $dados['nome_organizacao']
    ?? 'Ordem de inscrição';

$quantidadeGrupo =
    (int) ($dados['quantidade_grupo'] ?? 4);

$salasSelecionadas =
    $dados['salas_selecionadas'] ?? [];

$grupos =
    $dados['grupos'] ?? [];

$listaOrganizada =
    $dados['lista_organizada'] ?? [];

$totalInscritos =
    (int) ($dados['total_inscritos'] ?? 0);

$totalGrupos =
    (int) ($dados['total_grupos'] ?? 0);

$dataGeracao =
    $dados['data_geracao']
    ?? date('d/m/Y H:i');

if (
    empty($evento) ||
    empty($evento['nome']) ||
    empty($evento['data_evento'])
) {
    header(
        "Location: ../pages/coordenador/gerenciar-eventos.php?erro=pdf"
    );
    exit();
}

function escapar(mixed $valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

function normalizarSemestrePdf(
    ?string $semestre
): string {

    $semestre = trim((string) $semestre);

    return $semestre !== ''
        ? $semestre
        : 'Não informado';
}

function nomeArquivoSeguro(
    string $nome
): string {

    $nomeConvertido = iconv(
        'UTF-8',
        'ASCII//TRANSLIT//IGNORE',
        $nome
    );

    if ($nomeConvertido === false) {
        $nomeConvertido = 'evento';
    }

    $nomeConvertido = preg_replace(
        '/[^a-zA-Z0-9_-]+/',
        '_',
        $nomeConvertido
    );

    $nomeConvertido = trim(
        (string) $nomeConvertido,
        '_'
    );

    if ($nomeConvertido === '') {
        return 'evento';
    }

    return strtolower($nomeConvertido);
}

$cabecalhoTabela = '';

if ($organizacao === 'grupos_mistos') {

    $cabecalhoTabela = '
        <th class="coluna-grupo">
            Grupo
        </th>

        <th class="coluna-sala">
            Sala
        </th>
    ';

    for (
        $posicao = 1;
        $posicao <= $quantidadeGrupo;
        $posicao++
    ) {
        $cabecalhoTabela .= '
            <th>
                ' . $posicao . 'º integrante
            </th>
        ';
    }

} else {

    $cabecalhoTabela = '
        <th class="coluna-numero">
            Nº
        </th>

        <th>
            Nome
        </th>

        <th>
            E-mail
        </th>

        <th class="coluna-semestre">
            Semestre
        </th>
    ';
}

$linhasTabela = '';

if ($organizacao === 'grupos_mistos') {

    foreach ($grupos as $indice => $grupo) {

        $numeroGrupo = $indice + 1;

        $linhasTabela .= '<tr>';

        $linhasTabela .= '
            <td class="grupo">
                Grupo ' . $numeroGrupo . '
            </td>
        ';

        $linhasTabela .= '
            <td class="sala">
                ' . escapar(
                    $grupo['sala']
                    ?? 'Não definida'
                ) . '
            </td>
        ';

        for (
            $posicao = 0;
            $posicao < $quantidadeGrupo;
            $posicao++
        ) {

            if (
                isset(
                    $grupo['integrantes'][$posicao]
                )
            ) {

                $integrante =
                    $grupo['integrantes'][$posicao];

                $nomeIntegrante =
                    escapar(
                        $integrante['nome']
                        ?? 'Nome não informado'
                    );

                $semestreIntegrante =
                    escapar(
                        normalizarSemestrePdf(
                            $integrante['semestre']
                            ?? null
                        )
                    );

                $linhasTabela .= '
                    <td>

                        <div class="integrante">

                            <div class="nome-integrante">
                                ' . $nomeIntegrante . '
                            </div>

                            <div class="semestre">
                                ' . $semestreIntegrante . '
                            </div>

                        </div>

                    </td>
                ';

            } else {

                $linhasTabela .= '
                    <td class="vazio">
                        —
                    </td>
                ';
            }
        }

        $linhasTabela .= '</tr>';
    }

} else {

    foreach (
        $listaOrganizada as $indice => $aluno
    ) {

        $numero = $indice + 1;

        $linhasTabela .= '
            <tr>

                <td class="numero">
                    ' . $numero . '
                </td>

                <td>
                    ' . escapar(
                        $aluno['nome']
                        ?? 'Nome não informado'
                    ) . '
                </td>

                <td>
                    ' . escapar(
                        $aluno['email']
                        ?? 'E-mail não informado'
                    ) . '
                </td>

                <td>
                    ' . escapar(
                        normalizarSemestrePdf(
                            $aluno['semestre']
                            ?? null
                        )
                    ) . '
                </td>

            </tr>
        ';
    }
}

$informacoesRodape = '
    <span>
        Total de inscritos:
        <strong>
            ' . $totalInscritos . '
        </strong>
    </span>
';

if ($organizacao === 'grupos_mistos') {

    $informacoesRodape .= '
        <span>
            Total de grupos:
            <strong>
                ' . $totalGrupos . '
            </strong>
        </span>

        <span>
            Salas utilizadas:
            <strong>
                ' . count($salasSelecionadas) . '
            </strong>
        </span>
    ';
}

$informacoesRodape .= '
    <span>
        Gerado em:
        <strong>
            ' . escapar($dataGeracao) . '
        </strong>
    </span>
';

$dataEvento = !empty($evento['data_evento'])
    ? date(
        'd/m/Y',
        strtotime($evento['data_evento'])
    )
    : 'Não informada';

$horarioEvento = !empty($evento['horario'])
    ? date(
        'H:i',
        strtotime($evento['horario'])
    )
    : 'Não informado';

$informacaoQuantidadeGrupo = '';

if ($organizacao === 'grupos_mistos') {

    $informacaoQuantidadeGrupo = '
        <span>
            Integrantes por grupo:
            <strong>
                até ' . $quantidadeGrupo . '
            </strong>
        </span>
    ';
}

$html = '
<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

<style>

    @page {
        size: A4 landscape;
        margin: 8mm;
    }

    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        color: #28323a;
        font-family: DejaVu Sans, sans-serif;
        font-size: 9px;
    }

    .cabecalho {
        width: 100%;
        margin-bottom: 13px;
        padding-bottom: 10px;
        border-bottom: 2px solid #17314f;
    }

    .cabecalho h1 {
        margin: 0 0 7px;
        color: #172b40;
        font-size: 18px;
    }

    .subtitulo {
        margin-bottom: 8px;
        color: #8b1111;
        font-size: 8px;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.7px;
    }

    .dados-evento {
        color: #64717b;
        font-size: 8px;
    }

    .dados-evento span {
        display: inline-block;
        margin-right: 15px;
        margin-bottom: 3px;
    }

    .dados-evento strong {
        color: #29343c;
    }

    .tabela {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .tabela th {
        padding: 6px 5px;
        border: 1px solid #bdc5cb;
        background: #17314f;
        color: #ffffff;
        text-align: left;
        font-size: 8px;
        font-weight: bold;
    }

    .tabela td {
        padding: 6px 5px;
        border: 1px solid #cdd3d7;
        vertical-align: middle;
        color: #303a41;
        font-size: 7.2px;
        overflow: hidden;
    }

    .tabela tbody tr:nth-child(even) {
        background: #f2f5f7;
    }

    .coluna-grupo {
        width: 7%;
        text-align: center !important;
    }

    .coluna-sala {
        width: 8%;
        text-align: center !important;
    }

    .coluna-numero {
        width: 4%;
        text-align: center !important;
    }

    .coluna-semestre {
        width: 10%;
    }

    .grupo {
        width: 7%;
        color: #17314f;
        text-align: center;
        font-weight: bold;
        white-space: nowrap;
    }

    .sala {
        width: 8%;
        color: #951313;
        text-align: center;
        font-weight: bold;
        white-space: nowrap;
    }

    .numero {
        text-align: center;
        font-weight: bold;
    }

    .integrante{
    width:100%;
}

.nome-integrante{
    display:block;
    margin-bottom:3px;
    color:#303a41;
    font-size:7.2px;
    font-weight:bold;
    line-height:1.25;
    overflow-wrap:break-word;
    word-wrap:break-word;
}

.semestre{
    display:inline-block;
    padding:2px 6px;
    border-radius:4px;
    background:#e5e9ec;
    color:#48545c;
    text-align:center;
    font-size:5.8px;
    font-weight:bold;
    white-space:nowrap;
}

    .vazio {
        color: #9da5aa;
        text-align: center;
    }

    .rodape {
        margin-top: 10px;
        padding-top: 8px;
        border-top: 1px solid #cdd3d7;
        color: #6b777f;
        text-align: right;
        font-size: 7px;
    }

    .rodape span {
        display: inline-block;
        margin-left: 15px;
    }

    .rodape strong {
        color: #29343c;
    }

    tr {
        page-break-inside: avoid;
    }

</style>

</head>

<body>

    <div class="cabecalho">

        <div class="subtitulo">
            FATEC Conecta
        </div>

        <h1>
            ' . escapar($evento['nome']) . '
        </h1>

        <div class="dados-evento">

            <span>
                Data:
                <strong>
                    ' . escapar($dataEvento) . '
                </strong>
            </span>

            <span>
                Horário:
                <strong>
                    ' . escapar($horarioEvento) . '
                </strong>
            </span>

            <span>
                Organização:
                <strong>
                    ' . escapar($nomeOrganizacao) . '
                </strong>
            </span>

            ' . $informacaoQuantidadeGrupo . '

        </div>

    </div>

    <table class="tabela">

        <thead>

            <tr>
                ' . $cabecalhoTabela . '
            </tr>

        </thead>

        <tbody>
            ' . $linhasTabela . '
        </tbody>

    </table>

    <div class="rodape">
        ' . $informacoesRodape . '
    </div>

</body>

</html>
';

$options = new Options();

$options->set(
    'isRemoteEnabled',
    false
);

$options->set(
    'defaultFont',
    'DejaVu Sans'
);

$options->set(
    'isHtml5ParserEnabled',
    true
);

$dompdf = new Dompdf($options);

$dompdf->loadHtml(
    $html,
    'UTF-8'
);

$dompdf->setPaper(
    'A4',
    'landscape'
);

try {

    $dompdf->render();

    $nomeArquivo =
        'lista_'
        . nomeArquivoSeguro(
            (string) $evento['nome']
        )
        . '_'
        . date('Y-m-d')
        . '.pdf';

    $dompdf->stream(
        $nomeArquivo,
        [
            'Attachment' => true
        ]
    );

    exit();

} catch (Throwable $erro) {

    header(
        "Location: ../pages/coordenador/gerenciar-eventos.php?erro=pdf"
    );

    exit();
}