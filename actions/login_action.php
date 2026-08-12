<?php

session_start();

require_once "../config/conexao.php";

$email = $_POST['email'];
$senha = $_POST['senha'];

$sql = $pdo->prepare(
    "SELECT * FROM usuarios
    WHERE email=?"
);

$sql->execute([$email]);

if($sql->rowCount() == 1){

    $usuario = $sql->fetch();

    if(password_verify(
        $senha,
        $usuario['senha']
    )){

        $_SESSION['usuario_id'] =
        $usuario['id'];

        $_SESSION['usuario_nome'] =
        $usuario['nome'];

        $_SESSION['usuario_perfil'] =
        $usuario['perfil'];

        if (
    isset($_SESSION['presenca_token_pendente'])
) {

    $tokenPresenca =
        $_SESSION['presenca_token_pendente'];

    unset(
        $_SESSION['presenca_token_pendente']
    );

    header(
        "Location: ../pages/confirmar-presenca.php?token="
        . urlencode($tokenPresenca)
    );

    exit();
}

header(
    "Location: ../pages/dashboard.php"
);

exit();

    }

}

header("Location: ../pages/login.php?erro=1");
exit();