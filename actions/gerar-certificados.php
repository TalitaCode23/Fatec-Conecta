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

require_once "../config/conexao.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pages/coordenador/gerenciar-eventos.php");
    exit();
}

$eventoId = filter_input(
    INPUT_POST,
    'evento_id',
    FILTER_VALIDATE_INT
);

if (!$eventoId) {
    header(
        "Location: ../pages/coordenador/gerenciar-eventos.php?erro=evento"
    );
    exit();
}

$sqlEvento = $pdo->prepare("
    SELECT
        id,
        nome,
        certificado,
        carga_horaria,
        texto_certificado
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

if ((int) $evento['certificado'] !== 1) {

    header(
        "Location: ../pages/coordenador/controle-presenca.php?id="
        . $eventoId
        . "&erro_certificado=evento"
    );

    exit();
}

$sqlPresentes = $pdo->prepare("
    SELECT
        i.usuario_id,
        u.nome,
        u.email

    FROM inscricoes AS i

    INNER JOIN usuarios AS u
        ON u.id = i.usuario_id

    WHERE i.evento_id = ?
      AND i.presenca = 1

    ORDER BY u.nome ASC
");

$sqlPresentes->execute([
    $eventoId
]);

$presentes = $sqlPresentes->fetchAll(
    PDO::FETCH_ASSOC
);

if (empty($presentes)) {

    header(
        "Location: ../pages/coordenador/controle-presenca.php?id="
        . $eventoId
        . "&erro_certificado=sem_presentes"
    );

    exit();
}

try {

    $pdo->beginTransaction();

    $sqlCertificado = $pdo->prepare("
        INSERT INTO certificados (
            usuario_id,
            evento_id,
            codigo_validacao,
            caminho_arquivo,
            enviado_email
        )
        VALUES (?, ?, ?, NULL, 0)

        ON DUPLICATE KEY UPDATE
            codigo_validacao = codigo_validacao
    ");

    $novosCertificados = 0;

    foreach ($presentes as $aluno) {

        $codigoValidacao =
            'FC-'
            . date('Y')
            . '-'
            . strtoupper(
                bin2hex(
                    random_bytes(4)
                )
            );

        $sqlCertificado->execute([
            (int) $aluno['usuario_id'],
            $eventoId,
            $codigoValidacao
        ]);

        if ($sqlCertificado->rowCount() > 0) {
            $novosCertificados++;
        }
    }

    $pdo->commit();

    header(
        "Location: ../pages/coordenador/controle-presenca.php?id="
        . $eventoId
        . "&certificados=1"
        . "&quantidade="
        . $novosCertificados
    );

    exit();

} catch (Throwable $erro) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    header(
        "Location: ../pages/coordenador/controle-presenca.php?id="
        . $eventoId
        . "&erro_certificado=1"
    );

    exit();
}