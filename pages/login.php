<!DOCTYPE html>
<html lang="pt-br">
<head>

<meta charset="UTF-8">
<title>FATEC Conecta</title>

<link rel="stylesheet"
href="../assets/css/style.css">

</head>
<body>

<div class="container">

    <div class="card">

        <div class="logo-area">
    <img
        src="../assets/img/Logo.png"
        alt="FATEC Conecta"
        class="logo">
        </div>

        <form
        action="../actions/login_action.php"
        method="POST">

            <input
            type="email"
            name="email"
            placeholder="Email"
            required>

            <input
            type="password"
            name="senha"
            placeholder="Senha"
            required>

            <button type="submit">
                Entrar
            </button>

        </form>

        <a href="cadastro.php">
            Criar Conta
        </a>

    </div>

</div>

</body>
</html>