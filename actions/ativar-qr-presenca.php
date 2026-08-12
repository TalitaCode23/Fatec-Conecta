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

$eventoId = filter_input(
    INPUT_POST,
    'evento_id',
    FILTER_VALIDATE_INT
);

$salasRecebidas =
    $_POST['salas'] ?? [];

$salasPermitidas = [
    'Sala 10',
    'Sala 11',
    'Lab 1',
    'Lab 2',
    'Lab 8',
    'Lab 9',
    'Anfiteatro'
];


if (!$eventoId) {

    header(
        "Location: ../pages/coordenador/gerenciar-eventos.php?erro=evento"
    );

    exit();
}

$sqlEvento = $pdo->prepare("
    SELECT
        id
    FROM eventos
    WHERE id = ?
    LIMIT 1
");

$sqlEvento->execute([
    $eventoId
]);

$evento = $sqlEvento->fetch(
    PDO::FETCH_ASSOC
);

if (!$evento) {

    header(
        "Location: ../pages/coordenador/gerenciar-eventos.php?erro=evento"
    );

    exit();
}

$salasSelecionadas = [];

if (is_array($salasRecebidas)) {

    foreach ($salasRecebidas as $sala) {

        $sala =
            trim((string) $sala);

        if (
            in_array(
                $sala,
                $salasPermitidas,
                true
            ) &&
            !in_array(
                $sala,
                $salasSelecionadas,
                true
            )
        ) {

            $salasSelecionadas[] =
                $sala;
        }
    }
}

if (empty($salasSelecionadas)) {

    header(
        "Location: ../pages/coordenador/controle-presenca.php?id="
        . $eventoId
        . "&erro_qr=salas"
    );

    exit();
}

try {

    $pdo->beginTransaction();

    $sqlQr = $pdo->prepare("
        INSERT INTO presenca_qr_salas (
            evento_id,
            sala,
            token,
            ativa,
            token_expira_em
        )
        VALUES (
            ?,
            ?,
            ?,
            1,
            ?
        )

        ON DUPLICATE KEY UPDATE

            token = VALUES(token),

            ativa = 1,

            token_expira_em =
                VALUES(token_expira_em)
    ");

    foreach (
        $salasSelecionadas as $sala
    ) {

        $token = bin2hex(
            random_bytes(32)
        );

        $expiraEm = date(
            'Y-m-d H:i:s',
            time() + 120
        );

        $sqlQr->execute([
            $eventoId,
            $sala,
            $token,
            $expiraEm
        ]);
    }

    $pdo->commit();

    header(
        "Location: ../pages/coordenador/controle-presenca.php?id="
        . $eventoId
        . "&qr_ativado=1"
    );

    exit();

} catch (Throwable $erro) {

    if ($pdo->inTransaction()) {

        $pdo->rollBack();
    }

    header(
        "Location: ../pages/coordenador/controle-presenca.php?id="
        . $eventoId
        . "&erro_qr=1"
    );

    exit();
}