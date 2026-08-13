<?php

session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

require_once "../config/conexao.php";

$usuarioId = (int) $_SESSION['usuario_id'];

$sql = $pdo->prepare("
    SELECT
        c.id,
        c.codigo_validacao,
        c.data_emissao,
        c.enviado_email,

        e.id AS evento_id,
        e.nome AS evento_nome,
        e.tipo,
        e.data_evento,
        e.carga_horaria

    FROM certificados AS c

    INNER JOIN eventos AS e
        ON e.id = c.evento_id

    WHERE c.usuario_id = ?

    ORDER BY c.data_emissao DESC
");

$sql->execute([
    $usuarioId
]);

$certificados = $sql->fetchAll(
    PDO::FETCH_ASSOC
);

$totalCertificados = count($certificados);

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Meus Certificados | FATEC Conecta
    </title>

    <link
        rel="stylesheet"
        href="../assets/css/dashboard.css">

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <style>

        .certificados-container{
            padding:30px;
        }

        .certificados-header{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:20px;
            margin-bottom:25px;
        }

        .certificados-header h1{
            margin:0 0 5px;
            color:#27313a;
            font-size:28px;
        }

        .certificados-header p{
            margin:0;
            color:#7b858c;
            font-size:13px;
        }

        .certificados-total{
            min-width:130px;
            padding:14px 18px;
            border-radius:12px;
            background:#fff;
            box-shadow:
                0 3px 10px
                rgba(0,0,0,.06);
            text-align:center;
        }

        .certificados-total span{
            display:block;
            color:#8b949a;
            font-size:10px;
            text-transform:uppercase;
        }

        .certificados-total strong{
            display:block;
            margin-top:4px;
            color:#17314f;
            font-size:24px;
        }

        .lista-certificados{
            display:grid;
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
            gap:18px;
        }

        .certificado-card{
            display:flex;
            flex-direction:column;
            gap:16px;
            padding:22px;
            border:1px solid #e0e4e7;
            border-radius:14px;
            background:#fff;
            box-shadow:
                0 3px 10px
                rgba(0,0,0,.05);
        }

        .certificado-topo{
            display:flex;
            align-items:flex-start;
            justify-content:space-between;
            gap:12px;
        }

        .certificado-info{
            min-width:0;
        }

        .certificado-tipo{
            display:inline-flex;
            margin-bottom:7px;
            padding:4px 8px;
            border-radius:20px;
            background:#fdeaea;
            color:#b80000;
            font-size:9px;
            font-weight:800;
            text-transform:uppercase;
        }

        .certificado-info h2{
            margin:0;
            color:#30383e;
            font-size:17px;
            line-height:1.35;
        }

        .certificado-icone{
            width:44px;
            height:44px;
            display:flex;
            align-items:center;
            justify-content:center;
            flex-shrink:0;
            border-radius:11px;
            background:#eef3f8;
            color:#17314f;
            font-size:21px;
        }

        .certificado-dados{
            display:grid;
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
            gap:10px;
        }

        .certificado-dado{
            display:flex;
            flex-direction:column;
            gap:3px;
            padding:10px;
            border-radius:9px;
            background:#f7f8f9;
        }

        .certificado-dado span{
            color:#8a9399;
            font-size:9px;
            font-weight:700;
            text-transform:uppercase;
        }

        .certificado-dado strong{
            color:#3b454c;
            font-size:12px;
        }

        .certificado-validacao{
            padding:11px 12px;
            border:1px dashed #cfd5d9;
            border-radius:9px;
            background:#fafafa;
        }

        .certificado-validacao span{
            display:block;
            margin-bottom:3px;
            color:#8b949a;
            font-size:9px;
            text-transform:uppercase;
        }

        .certificado-validacao strong{
            color:#39444c;
            font-size:11px;
            word-break:break-all;
        }

        .certificado-email{
            display:inline-flex;
            align-items:center;
            gap:6px;
            width:max-content;
            font-size:10px;
            font-weight:700;
        }

        .certificado-email.enviado{
            color:#24743c;
        }

        .certificado-email.pendente{
            color:#8a9399;
        }

        .certificado-acoes{
            display:flex;
            justify-content:flex-end;

            margin-top:auto;
        }

        .botao-baixar-certificado{
            min-height:42px;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            gap:8px;
            padding:9px 15px;
            border-radius:9px;
            background:#b80000;
            color:#fff;
            font-size:12px;
            font-weight:700;
            text-decoration:none;
            transition:.2s;
        }

        .botao-baixar-certificado:hover{
            background:#950000;
        }

        .certificados-vazio{
            grid-column:1 / -1;
            min-height:300px;
            display:flex;
            flex-direction:column;
            align-items:center;
            justify-content:center;
            padding:35px;
            border:1px solid #e2e6e8;
            border-radius:14px;
            background:#fff;
            text-align:center;
        }

        .certificados-vazio i{
            margin-bottom:14px;
            color:#a1a9ae;
            font-size:45px;
        }

        .certificados-vazio h2{
            margin-bottom:6px;
            color:#394148;
            font-size:18px;
        }

        .certificados-vazio p{
            max-width:420px;
            color:#808990;
            font-size:12px;
            line-height:1.6;
        }

        .mensagem{
            margin-bottom:20px;
        }

        @media(max-width:850px){

            .lista-certificados{
                grid-template-columns:1fr;
            }

        }

        @media(max-width:600px){

            .certificados-container{
                padding:20px;
            }

            .certificados-header{
                align-items:flex-start;
                flex-direction:column;
            }

            .certificados-total{
                width:100%;
            }

            .certificado-dados{
                grid-template-columns:1fr;
            }

            .botao-baixar-certificado{
                width:100%;
            }

        }

    </style>

</head>

<body>

<div class="layout">

    <?php include("../includes/sidebar.php"); ?>

    <main class="conteudo">

        <?php include("../includes/header.php"); ?>

        <div class="certificados-container">

            <section class="certificados-header">

                <div>

                    <h1>
                        Meus Certificados
                    </h1>

                    <p>
                        Consulte e baixe os certificados
                        disponíveis para sua conta.
                    </p>

                </div>

                <div class="certificados-total">

                    <span>
                        Certificados
                    </span>

                    <strong>
                        <?= $totalCertificados ?>
                    </strong>

                </div>

            </section>


            <?php if (
                isset($_GET['erro'])
            ): ?>

                <div class="mensagem erro">

                    <i class="bi bi-exclamation-circle"></i>

                    Não foi possível acessar esse certificado.

                </div>

            <?php endif; ?>


            <section class="lista-certificados">

                <?php if (
                    !empty($certificados)
                ): ?>

                    <?php foreach (
                        $certificados as $certificado
                    ): ?>

                        <article class="certificado-card">

                            <div class="certificado-topo">

                                <div class="certificado-info">

                                    <span class="certificado-tipo">

                                        <?= htmlspecialchars(
                                            $certificado['tipo']
                                            ?? 'Evento'
                                        ) ?>

                                    </span>

                                    <h2>

                                        <?= htmlspecialchars(
                                            $certificado['evento_nome']
                                        ) ?>

                                    </h2>

                                </div>

                                <div class="certificado-icone">

                                    <i class="bi bi-award"></i>

                                </div>

                            </div>


                            <div class="certificado-dados">

                                <div class="certificado-dado">

                                    <span>
                                        Data do evento
                                    </span>

                                    <strong>

                                        <?= date(
                                            'd/m/Y',
                                            strtotime(
                                                $certificado['data_evento']
                                            )
                                        ) ?>

                                    </strong>

                                </div>

                                <div class="certificado-dado">

                                    <span>
                                        Carga horária
                                    </span>

                                    <strong>

                                        <?php if (
                                            !empty(
                                                $certificado['carga_horaria']
                                            )
                                        ): ?>

                                            <?= (int)
                                                $certificado['carga_horaria']
                                            ?>

                                            <?= (int)
                                                $certificado['carga_horaria']
                                                === 1
                                                ? 'hora'
                                                : 'horas'
                                            ?>

                                        <?php else: ?>

                                            Não informada

                                        <?php endif; ?>

                                    </strong>

                                </div>

                                <div class="certificado-dado">

                                    <span>
                                        Emitido em
                                    </span>

                                    <strong>

                                        <?= date(
                                            'd/m/Y',
                                            strtotime(
                                                $certificado['data_emissao']
                                            )
                                        ) ?>

                                    </strong>

                                </div>

                                <div class="certificado-dado">

                                    <span>
                                        E-mail
                                    </span>

                                    <?php if (
                                        (int)
                                        $certificado['enviado_email']
                                        === 1
                                    ): ?>

                                        <strong class="certificado-email enviado">

                                            <i class="bi bi-check-circle"></i>

                                            Enviado

                                        </strong>

                                    <?php else: ?>

                                        <strong class="certificado-email pendente">

                                            <i class="bi bi-clock"></i>

                                            Disponível no sistema

                                        </strong>

                                    <?php endif; ?>

                                </div>

                            </div>


                            <div class="certificado-validacao">

                                <span>
                                    Código de validação
                                </span>

                                <strong>

                                    <?= htmlspecialchars(
                                        $certificado['codigo_validacao']
                                    ) ?>

                                </strong>

                            </div>


                            <div class="certificado-acoes">

                                <a
                                    href="../actions/baixar-certificado.php?id=<?= (int) $certificado['id'] ?>"
                                    class="botao-baixar-certificado">

                                    <i class="bi bi-download"></i>

                                    Baixar Certificado

                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="certificados-vazio">

                        <i class="bi bi-award"></i>

                        <h2>
                            Nenhum certificado disponível
                        </h2>

                        <p>
                            Quando você participar de um evento
                            com certificado e sua presença for
                            confirmada, ele aparecerá aqui.
                        </p>

                    </div>

                <?php endif; ?>

            </section>

        </div>

    </main>

</div>

</body>

</html>