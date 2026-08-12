<?php

session_start();

require_once "../config/conexao.php";

$token = trim(
    $_GET['token'] ?? ''
);

if ($token === '') {

    $statusPagina = 'invalido';

    $tituloPagina = 'QR Code inválido';

    $mensagemPagina =
        'Não foi possível identificar este QR Code.';

    $evento = null;

} else {


    if (!isset($_SESSION['usuario_id'])) {

        $_SESSION['presenca_token_pendente'] =
            $token;

        header(
            "Location: login.php?presenca=1"
        );

        exit();
    }

    if (
        isset($_SESSION['usuario_perfil']) &&
        $_SESSION['usuario_perfil'] !== 'aluno'
    ) {

        $statusPagina = 'erro';

        $tituloPagina =
            'Acesso não permitido';

        $mensagemPagina =
            'A confirmação pelo QR Code é destinada aos alunos inscritos.';

        $evento = null;

    } else {

        $usuarioId =
            (int) $_SESSION['usuario_id'];

        /*
        |--------------------------------------------------------------------------
        | Localizar QR ativo e ainda válido
        |--------------------------------------------------------------------------
        |
        | A comparação usa NOW() do próprio MySQL.
        | Isso evita problemas de horário entre PHP e banco.
        |--------------------------------------------------------------------------
        */

        $sqlQr = $pdo->prepare("
            SELECT

                q.id AS qr_id,
                q.evento_id,
                q.sala,
                q.ativa,
                q.token_expira_em,

                e.nome,
                e.tipo,
                e.data_evento,
                e.horario

            FROM presenca_qr_salas AS q

            INNER JOIN eventos AS e
                ON e.id = q.evento_id

            WHERE q.token = ?
              AND q.ativa = 1
              AND q.token_expira_em >= NOW()

            LIMIT 1
        ");

        $sqlQr->execute([
            $token
        ]);

        $evento =
            $sqlQr->fetch(
                PDO::FETCH_ASSOC
            );

        if (!$evento) {

            $statusPagina =
                'expirado';

            $tituloPagina =
                'QR Code expirado';

            $mensagemPagina =
                'Este código não está mais válido. Escaneie novamente o QR Code exibido na sala.';

        } else {

            $sqlInscricao = $pdo->prepare("
                SELECT

                    id,
                    presenca,
                    presenca_registrada_em,
                    tipo_confirmacao

                FROM inscricoes

                WHERE usuario_id = ?
                  AND evento_id = ?

                LIMIT 1
            ");

            $sqlInscricao->execute([
                $usuarioId,
                (int) $evento['evento_id']
            ]);

            $inscricao =
                $sqlInscricao->fetch(
                    PDO::FETCH_ASSOC
                );

            if (!$inscricao) {

                $statusPagina =
                    'nao_inscrito';

                $tituloPagina =
                    'Inscrição não encontrada';

                $mensagemPagina =
                    'Você não possui inscrição neste evento e, por isso, sua presença não pode ser registrada.';

            } elseif (
                (int) $inscricao['presenca'] === 1
            ) {

                $statusPagina =
                    'ja_confirmado';

                $tituloPagina =
                    'Presença já confirmada';

                if (
                    !empty(
                        $inscricao['presenca_registrada_em']
                    )
                ) {

                    $dataRegistro = date(
                        'd/m/Y \à\s H:i',
                        strtotime(
                            $inscricao['presenca_registrada_em']
                        )
                    );

                    $mensagemPagina =
                        'Sua presença neste evento já havia sido registrada em '
                        . $dataRegistro
                        . '.';

                } else {

                    $mensagemPagina =
                        'Sua presença neste evento já está confirmada.';
                }

            } else {

                try {

                    $pdo->beginTransaction();

                    $sqlValidarToken = $pdo->prepare("
                        SELECT id

                        FROM presenca_qr_salas

                        WHERE id = ?
                          AND token = ?
                          AND ativa = 1
                          AND token_expira_em >= NOW()

                        LIMIT 1
                    ");

                    $sqlValidarToken->execute([
                        (int) $evento['qr_id'],
                        $token
                    ]);

                    if (!$sqlValidarToken->fetch()) {

                        $pdo->rollBack();

                        $statusPagina =
                            'expirado';

                        $tituloPagina =
                            'QR Code expirado';

                        $mensagemPagina =
                            'O QR Code expirou durante a confirmação. Escaneie o código atual exibido na sala.';

                    } else {

                        $sqlPresenca = $pdo->prepare("
                            UPDATE inscricoes

                            SET

                                presenca = 1,

                                presenca_registrada_em =
                                    NOW(),

                                tipo_confirmacao =
                                    'QR_CODE'

                            WHERE id = ?
                              AND usuario_id = ?
                              AND evento_id = ?
                              AND presenca = 0
                        ");

                        $sqlPresenca->execute([

                            (int) $inscricao['id'],

                            $usuarioId,

                            (int) $evento['evento_id']

                        ]);

                        $pdo->commit();

                        $statusPagina =
                            'sucesso';

                        $tituloPagina =
                            'Presença confirmada!';

                        $mensagemPagina =
                            'Sua participação no evento foi registrada com sucesso.';

                    }

                } catch (Throwable $erro) {

                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    $statusPagina =
                        'erro';

                    $tituloPagina =
                        'Não foi possível confirmar';

                    $mensagemPagina =
                        'Ocorreu um problema ao registrar sua presença. Tente escanear o QR Code novamente.';

                }
            }
        }
    }
}

$nomeUsuario =
    $_SESSION['usuario_nome']
    ?? 'Aluno';

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Presença | FATEC Conecta
    </title>

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <style>

        *{
            box-sizing:border-box;
            margin:0;
            padding:0;
        }

        body{
            min-height:100vh;

            display:flex;
            align-items:center;
            justify-content:center;

            padding:20px;

            background:#f3f5f7;

            color:#30383e;

            font-family:
                "Segoe UI",
                Arial,
                sans-serif;
        }

        .presenca-mobile{
            width:100%;
            max-width:430px;

            overflow:hidden;

            background:#fff;
            border-radius:22px;

            box-shadow:
                0 12px 40px
                rgba(0,0,0,.11);
        }

        .presenca-topo{
            padding:25px 25px 20px;

            border-bottom:1px solid #edf0f2;
        }

        .marca{
            display:block;

            margin-bottom:6px;

            color:#b80000;

            font-size:11px;
            font-weight:800;

            text-transform:uppercase;
            letter-spacing:1px;
        }

        .presenca-topo h1{
            color:#26313a;

            font-size:22px;
        }

        .presenca-conteudo{
            padding:32px 25px;
        }

        .resultado-icone{
            width:78px;
            height:78px;

            display:flex;
            align-items:center;
            justify-content:center;

            margin:0 auto 20px;

            border-radius:50%;

            font-size:34px;
        }

        .resultado-icone.sucesso,
        .resultado-icone.ja_confirmado{
            background:#e8f7ed;
            color:#24743c;
        }

        .resultado-icone.expirado{
            background:#fff4df;
            color:#b7791f;
        }

        .resultado-icone.nao_inscrito{
            background:#fdeaea;
            color:#a51e1e;
        }

        .resultado-icone.erro,
        .resultado-icone.invalido{
            background:#fdeaea;
            color:#a51e1e;
        }

        .resultado{
            text-align:center;
        }

        .resultado h2{
            margin-bottom:8px;

            color:#273139;

            font-size:21px;
        }

        .resultado > p{
            color:#747f86;

            font-size:13px;
            line-height:1.6;
        }

        .evento-confirmacao{
            margin-top:25px;
            padding:17px;

            border:1px solid #e4e7e9;
            border-radius:13px;

            background:#fafafa;

            text-align:left;
        }

        .evento-confirmacao span{
            display:block;

            margin-bottom:5px;

            color:#858e94;

            font-size:10px;
            font-weight:700;

            text-transform:uppercase;
        }

        .evento-confirmacao h3{
            margin-bottom:12px;

            color:#30383e;

            font-size:16px;
        }

        .evento-dados{
            display:flex;
            flex-direction:column;
            gap:8px;
        }

        .evento-dados div{
            display:flex;
            align-items:center;
            gap:8px;

            color:#667078;

            font-size:12px;
        }

        .evento-dados i{
            width:16px;

            color:#b80000;
        }

        .aluno-confirmacao{
            margin-top:16px;
            padding:14px;

            border-radius:11px;

            background:#f2f5f7;

            text-align:left;
        }

        .aluno-confirmacao span{
            display:block;

            margin-bottom:3px;

            color:#879098;

            font-size:10px;

            text-transform:uppercase;
        }

        .aluno-confirmacao strong{
            color:#394148;

            font-size:13px;
        }

        .acoes{
            margin-top:25px;
        }

        .botao{
            width:100%;
            min-height:46px;

            display:flex;
            align-items:center;
            justify-content:center;
            gap:8px;

            padding:10px 15px;

            border-radius:10px;

            background:#b80000;
            color:#fff;

            font-size:13px;
            font-weight:700;

            text-decoration:none;

            transition:.2s;
        }

        .botao:hover{
            background:#950000;
        }

        .observacao{
            margin-top:16px;

            color:#99a0a5;

            text-align:center;

            font-size:10px;
            line-height:1.5;
        }

        @media(max-width:480px){

            body{
                align-items:flex-start;

                padding:12px;
            }

            .presenca-mobile{
                margin-top:15px;

                border-radius:17px;
            }

            .presenca-topo{
                padding:20px;
            }

            .presenca-conteudo{
                padding:27px 20px;
            }

        }

    </style>

</head>

<body>

<main class="presenca-mobile">

    <header class="presenca-topo">

        <span class="marca">
            FATEC Conecta
        </span>

        <h1>
            Controle de Presença
        </h1>

    </header>


    <section class="presenca-conteudo">

        <div class="resultado">

            <?php if (
                $statusPagina === 'sucesso'
            ): ?>

                <div class="resultado-icone sucesso">

                    <i class="bi bi-check-lg"></i>

                </div>


            <?php elseif (
                $statusPagina === 'ja_confirmado'
            ): ?>

                <div class="resultado-icone ja_confirmado">

                    <i class="bi bi-check2-all"></i>

                </div>


            <?php elseif (
                $statusPagina === 'expirado'
            ): ?>

                <div class="resultado-icone expirado">

                    <i class="bi bi-clock-history"></i>

                </div>


            <?php elseif (
                $statusPagina === 'nao_inscrito'
            ): ?>

                <div class="resultado-icone nao_inscrito">

                    <i class="bi bi-person-x"></i>

                </div>


            <?php else: ?>

                <div class="resultado-icone erro">

                    <i class="bi bi-exclamation-lg"></i>

                </div>

            <?php endif; ?>


            <h2>

                <?= htmlspecialchars(
                    $tituloPagina
                ) ?>

            </h2>


            <p>

                <?= htmlspecialchars(
                    $mensagemPagina
                ) ?>

            </p>


            <?php if ($evento): ?>

                <div class="evento-confirmacao">

                    <span>
                        Evento
                    </span>

                    <h3>

                        <?= htmlspecialchars(
                            $evento['nome']
                        ) ?>

                    </h3>


                    <div class="evento-dados">

                        <div>

                            <i class="bi bi-calendar3"></i>

                            <?= date(
                                'd/m/Y',
                                strtotime(
                                    $evento['data_evento']
                                )
                            ) ?>

                        </div>


                        <div>

                            <i class="bi bi-clock"></i>

                            <?= date(
                                'H:i',
                                strtotime(
                                    $evento['horario']
                                )
                            ) ?>

                        </div>

                    </div>

                </div>

            <?php endif; ?>


            <?php if (
                isset($_SESSION['usuario_id'])
            ): ?>

                <div class="aluno-confirmacao">

                    <span>
                        Participante
                    </span>

                    <strong>

                        <?= htmlspecialchars(
                            $nomeUsuario
                        ) ?>

                    </strong>

                </div>

            <?php endif; ?>


            <div class="acoes">

                <a
                    href="dashboard.php"
                    class="botao">

                    <i class="bi bi-house"></i>

                    Ir para o FATEC Conecta

                </a>

            </div>


            <?php if (
                $statusPagina === 'expirado'
            ): ?>

                <p class="observacao">

                    Volte à câmera do celular e
                    escaneie o QR Code que está
                    sendo exibido atualmente na sala.

                </p>

            <?php endif; ?>

        </div>

    </section>

</main>

</body>

</html>