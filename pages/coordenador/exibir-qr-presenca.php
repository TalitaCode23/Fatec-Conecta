<?php

session_start();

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

require_once "../../config/conexao.php";
require_once "../../vendor/autoload.php";

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

$qrId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$qrId) {

    header(
        "Location: gerenciar-eventos.php?erro=qr"
    );

    exit();
}


$sqlQr = $pdo->prepare("
    SELECT

        q.id,
        q.evento_id,
        q.sala,
        q.token,
        q.ativa,
        q.token_expira_em,

        e.nome AS evento_nome,
        e.data_evento,
        e.horario

    FROM presenca_qr_salas AS q

    INNER JOIN eventos AS e
        ON e.id = q.evento_id

    WHERE q.id = ?

    LIMIT 1
");

$sqlQr->execute([
    $qrId
]);

$qrSala = $sqlQr->fetch(
    PDO::FETCH_ASSOC
);

if (!$qrSala) {

    header(
        "Location: gerenciar-eventos.php?erro=qr"
    );

    exit();
}


$qrAtivo =
    (int) $qrSala['ativa'] === 1;


if ($qrAtivo) {

    $agora = time();

    $expiracaoAtual =
        !empty($qrSala['token_expira_em'])
            ? strtotime($qrSala['token_expira_em'])
            : 0;

    if (
        empty($qrSala['token']) ||
        !$expiracaoAtual ||
        $expiracaoAtual <= $agora
    ) {

        $novoToken =
            bin2hex(
                random_bytes(32)
            );

        $novaExpiracao =
            date(
                'Y-m-d H:i:s',
                $agora + 120
            );

        $sqlAtualizar = $pdo->prepare("
            UPDATE presenca_qr_salas

            SET
                token = ?,
                token_expira_em = ?

            WHERE id = ?
              AND ativa = 1
        ");

        $sqlAtualizar->execute([
            $novoToken,
            $novaExpiracao,
            $qrId
        ]);

        $qrSala['token'] =
            $novoToken;

        $qrSala['token_expira_em'] =
            $novaExpiracao;
    }
}


/*
|--------------------------------------------------------------------------
| Montar URL que será lida pelo celular
|--------------------------------------------------------------------------
|
| IMPORTANTE:
| usamos o mesmo HOST utilizado para abrir o sistema.
|
| Se o computador estiver acessando:
|
| http://192.168.0.15/fatec-conecta/
|
| o QR também utilizará 192.168.0.15.
|--------------------------------------------------------------------------
*/

$protocolo = 'http';

$host = '192.168.1.103';

$urlPresenca =
    $protocolo
    . '://'
    . $host
    . '/fatec-conecta/pages/confirmar-presenca.php?token='
    . urlencode(
        (string) $qrSala['token']
    );

$imagemQr = '';

if ($qrAtivo) {

    $options = new QROptions([
        'outputBase64' => true,
        'scale' => 8
    ]);

    $imagemQr = (
        new QRCode($options)
    )->render(
        $urlPresenca
    );
}

$expiraTimestamp =
    !empty($qrSala['token_expira_em'])
        ? strtotime(
            $qrSala['token_expira_em']
        )
        : time();

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        QR Code de Presença | FATEC Conecta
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

            padding:30px;

            background:#f3f5f7;

            font-family:
                "Segoe UI",
                Arial,
                sans-serif;

            color:#30383e;
        }

        .qr-tela{
            width:100%;
            max-width:950px;

            display:grid;
            grid-template-columns:
                minmax(0, 1fr)
                minmax(320px, .85fr);

            overflow:hidden;

            background:#fff;

            border-radius:24px;

            box-shadow:
                0 15px 45px
                rgba(0,0,0,.12);
        }

        .qr-info{
            display:flex;
            flex-direction:column;
            justify-content:center;

            padding:50px;
        }

        .qr-marca{
            margin-bottom:25px;

            color:#b80000;

            font-size:13px;
            font-weight:800;

            text-transform:uppercase;
            letter-spacing:1px;
        }

        .qr-info h1{
            margin-bottom:10px;

            color:#202b34;

            font-size:34px;

            line-height:1.2;
        }

        .qr-evento{
            margin-bottom:28px;

            color:#707b83;

            font-size:16px;
        }

        .qr-sala{
            display:inline-flex;
            align-items:center;
            gap:10px;

            width:max-content;

            margin-bottom:25px;
            padding:10px 16px;

            border-radius:30px;

            background:#fdeaea;
            color:#b80000;

            font-size:15px;
            font-weight:800;
        }

        .qr-instrucoes{
            display:flex;
            flex-direction:column;
            gap:13px;
        }

        .qr-instrucao{
            display:flex;
            align-items:flex-start;
            gap:11px;

            color:#626d75;

            font-size:14px;
            line-height:1.5;
        }

        .qr-instrucao i{
            margin-top:2px;

            color:#b80000;

            font-size:17px;
        }

        .qr-area{
            min-height:620px;

            display:flex;
            flex-direction:column;
            align-items:center;
            justify-content:center;

            padding:40px;

            background:#17314f;
        }

        .qr-status{
            display:inline-flex;
            align-items:center;
            gap:7px;

            margin-bottom:18px;
            padding:7px 12px;

            border-radius:20px;

            background:rgba(255,255,255,.12);
            color:#fff;

            font-size:11px;
            font-weight:800;

            text-transform:uppercase;
        }

        .qr-status .bolinha{
            width:8px;
            height:8px;

            border-radius:50%;

            background:#58d68d;
        }

        .qr-imagem{
            width:310px;
            height:310px;

            display:flex;
            align-items:center;
            justify-content:center;

            padding:15px;

            border-radius:18px;

            background:#fff;
        }

        .qr-imagem img{
            display:block;

            width:100%;
            height:100%;

            object-fit:contain;
        }

        .qr-tempo-label{
            margin-top:22px;

            color:rgba(255,255,255,.72);

            font-size:12px;
        }

        .qr-tempo{
            margin-top:5px;

            color:#fff;

            font-size:31px;
            font-weight:800;

            letter-spacing:1px;
        }

        .qr-aviso{
            max-width:320px;

            margin-top:17px;

            color:rgba(255,255,255,.68);

            text-align:center;

            font-size:11px;
            line-height:1.5;
        }

        /* ==============================
           QR INATIVO
        ============================== */

        .qr-inativo{
            width:100%;
            max-width:700px;

            padding:50px;

            background:#fff;

            border-radius:20px;

            text-align:center;

            box-shadow:
                0 10px 35px
                rgba(0,0,0,.10);
        }

        .qr-inativo i{
            display:block;

            margin-bottom:18px;

            color:#a3abb0;

            font-size:60px;
        }

        .qr-inativo h1{
            margin-bottom:8px;

            color:#30383e;

            font-size:27px;
        }

        .qr-inativo p{
            margin-bottom:25px;

            color:#7a858c;

            font-size:14px;
        }

        .qr-inativo a{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            gap:8px;

            padding:11px 18px;

            border-radius:9px;

            background:#b80000;
            color:#fff;

            font-size:13px;
            font-weight:700;

            text-decoration:none;
        }

        @media(max-width:800px){

            body{
                padding:15px;
            }

            .qr-tela{
                grid-template-columns:1fr;
            }

            .qr-info{
                padding:30px;
            }

            .qr-info h1{
                font-size:27px;
            }

            .qr-area{
                min-height:auto;

                padding:35px 20px;
            }

            .qr-imagem{
                width:min(310px, 85vw);
                height:min(310px, 85vw);
            }

        }

    </style>

</head>

<body>

<?php if (!$qrAtivo): ?>

    <section class="qr-inativo">

        <i class="bi bi-qr-code"></i>

        <h1>
            QR Code encerrado
        </h1>

        <p>
            A presença por QR Code para

            <strong>
                <?= htmlspecialchars(
                    $qrSala['sala']
                ) ?>
            </strong>

            não está ativa.
        </p>

        <a
            href="controle-presenca.php?id=<?= (int) $qrSala['evento_id'] ?>">

            <i class="bi bi-arrow-left"></i>

            Voltar ao controle de presença

        </a>

    </section>

<?php else: ?>

    <main class="qr-tela">

        <section class="qr-info">

            <span class="qr-marca">
                FATEC Conecta
            </span>

            <h1>
                Confirme sua presença
            </h1>

            <p class="qr-evento">

                <?= htmlspecialchars(
                    $qrSala['evento_nome']
                ) ?>

            </p>

            <div class="qr-sala">

                <i class="bi bi-door-open"></i>

                <?= htmlspecialchars(
                    $qrSala['sala']
                ) ?>

            </div>

            <div class="qr-instrucoes">

                <div class="qr-instrucao">

                    <i class="bi bi-1-circle-fill"></i>

                    <span>
                        Abra a câmera do seu celular
                        e aponte para o QR Code.
                    </span>

                </div>

                <div class="qr-instrucao">

                    <i class="bi bi-2-circle-fill"></i>

                    <span>
                        Acesse o FATEC Conecta
                        pelo link exibido.
                    </span>

                </div>

                <div class="qr-instrucao">

                    <i class="bi bi-3-circle-fill"></i>

                    <span>
                        O sistema verificará sua
                        inscrição e registrará sua
                        presença automaticamente.
                    </span>

                </div>

            </div>

        </section>


        <section class="qr-area">

            <div class="qr-status">

                <span class="bolinha"></span>

                QR Code ativo

            </div>


            <div class="qr-imagem">

                <img
                    src="<?= htmlspecialchars($imagemQr) ?>"
                    alt="QR Code para confirmação de presença">

            </div>


            <span class="qr-tempo-label">

                Novo QR Code em

            </span>


            <strong
                class="qr-tempo"
                id="contadorQr">

                02:00

            </strong>


            <p class="qr-aviso">

                Este QR Code é temporário e será
                renovado automaticamente a cada
                120 segundos.

            </p>

        </section>

    </main>

<?php endif; ?>


<?php if ($qrAtivo): ?>

<script>

const expiracao =
    <?= (int) $expiraTimestamp * 1000 ?>;

const contador =
    document.getElementById('contadorQr');


function atualizarContador() {

    const agora =
        Date.now();

    let segundosRestantes =
        Math.ceil(
            (expiracao - agora) / 1000
        );

    if (segundosRestantes <= 0) {

        contador.textContent =
            '00:00';

        window.location.reload();

        return;
    }

    const minutos =
        Math.floor(
            segundosRestantes / 60
        );

    const segundos =
        segundosRestantes % 60;

    contador.textContent =
        String(minutos).padStart(2, '0')
        + ':'
        + String(segundos).padStart(2, '0');
}


atualizarContador();

setInterval(
    atualizarContador,
    1000
);

</script>

<?php endif; ?>

</body>

</html>