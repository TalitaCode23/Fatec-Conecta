<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "../config/conexao.php";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $senha = $_POST['senha'];
    $confirmar = $_POST['confirmar'];

    if (!isset($_POST['termo'])) {
        die("Você precisa aceitar o Termo de Consentimento.");
    }

    if ($senha != $confirmar) {
        die("As senhas não conferem.");
    }

    $sql = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
    $sql->execute([$email]);

    if ($sql->rowCount() > 0) {
        die("Este e-mail já está cadastrado.");
    }

    $hash = password_hash($senha, PASSWORD_DEFAULT);

    try {

        $insert = $pdo->prepare("
            INSERT INTO usuarios (nome, email, senha)
            VALUES (?, ?, ?)
        ");

        $insert->execute([
            $nome,
            $email,
            $hash
        ]);

        header("Location: ../pages/login.php?cadastro=ok");
        exit();

    } catch (PDOException $e) {

        die("Erro ao cadastrar: " . $e->getMessage());

    }

}