<!DOCTYPE html>
<html lang="pt-br">
<head>

<meta charset="UTF-8">

<title>Cadastro</title>

<link rel="stylesheet"
href="../assets/css/style.css">

</head>
<body>

<div class="container">

    <div class="card">

        <div class="logo-area">
            <img
                src="../assets/img/Logo.png"
                alt="Logo"
                class="logo">
        </div>

        <h2 class="titulo">
            Criar Conta
        </h2>

<form
    action="../actions/cadastro_action.php"
    method="POST">

    <input
        type="text"
        name="nome"
        placeholder="Nome Completo"
        required>

    <input
        type="email"
        name="email"
        placeholder="E-mail Institucional"
        required>

    <input
        type="password"
        name="senha"
        placeholder="Senha"
        required>

    <input
        type="password"
        name="confirmar"
        placeholder="Confirmar Senha"
        required>

    <label class="check-termo" for="termo">

        <input
            type="checkbox"
            id="termo"
            name="termo"
            value="1"
            required>

        <span class="texto-termo">
            Li e concordo com o
            <a href="#" id="abrirModal">
                Termo de Consentimento
            </a>
        </span>

    </label>

    <button type="submit">
        Criar Conta
    </button>

</form>

        <a href="login.php">
            Já possui uma conta? Entrar
        </a>

    </div>

</div>
<div id="modalTermo" class="modal">

    <div class="modal-content">

        <span id="fecharModal" class="close">
            &times;
        </span>

        <h2>Termo de Consentimento</h2>

        <div class="termo-scroll">

            <p>
                SOBRE O USO DE DADOS PESSOAIS (LGPD)
            <br>
                Em conformidade com a Lei Geral de Proteção de Dados Pessoais – LGPD 
                (Lei nº 13.709/2018), este termo tem como objetivo informar e conscientizar 
                o titular dos dados sobre a coleta, uso, armazenamento e proteção de suas 
                informações pessoais.
            </p>

            <br>

            <p>
                1.Coleta de Dados
            </p>

            <ul>
                Ao realizar seu cadastro neste sistema, poderão ser coletados os seguintes dados pessoais:
                <li>- Nome completo</li>
                <li>- E-mail institucional</li>
                <li>- Semestre/curso</li>
                <li>- Outras informações necessárias para a inscrição e participação em eventos acadêmicos</li>
                Esses dados poderão ser obtidos de forma direta (informados pelo usuário) ou automática, quando integrados a sistemas institucionais.
            </ul>
            <br>
            <p>
                2.Finalidade do Uso
            </p>

            <ul>
                 Os dados pessoais coletados serão utilizados exclusivamente para:
                <li>- Gerenciamento de inscrições em eventos acadêmicos </li>
                <li>- Comunicação entre coordenação e participantes</li>
                <li>- Controle de presença e emissão de certificados</li>
                <li>- Cumprimento de obrigações institucionais</li>
                Em hipótese alguma os dados serão utilizados para fins comerciais ou 
                compartilhados sem base legal.            
            </ul>
            <br>
            <p>
                3.Armazenamento e Segurança
            </p>

            <ul>
                 As informações serão armazenadas em ambiente seguro, com medidas técnicas 
                 e administrativas adequadas para proteger os dados contra acessos não autorizados, 
                 perdas, vazamentos ou alterações indevidas.           
            </ul>
            <br>
            <p>
                4.Compartilhamento de Dados
            </p>

            <ul>
                 Os dados poderão ser compartilhados apenas com setores internos da instituição, 
                 quando necessário para a execução das finalidades descritas neste termo, 
                 respeitando os princípios da LGPD.           
            </ul>
            <br>
            <p>
                5.Direitos do Titular
            </p>

            <ul>
                 O titular dos dados tem direito a:
                <li>- Confirmar a existência de tratamento de seus dados</li>
                <li>- Acessar, corrigir ou atualizar seus dados pessoais</li>
                <li>- Solicitar a exclusão de dados, quando aplicável</li>
                <li>- Revogar este consentimento a qualquer momento</li>
                As solicitações poderão ser feitas por meio dos canais institucionais oficiais           
            </ul>
            <br>
            <p>
                6.Consentimento
            </p>

            <ul>
                 Ao prosseguir com o cadastro e utilizar este sistema, o titular declara que:
                <li>- Leu e compreendeu este termo</li>
                <li>- Está ciente da finalidade do uso de seus dados</li>
                <li>- Autoriza expressamente o tratamento de seus dados pessoais conforme descrito</li>          
            </ul>

        </div>

    </div>

</div>

<script>

const modal =
document.getElementById('modalTermo');

const abrir =
document.getElementById('abrirModal');

const fechar =
document.getElementById('fecharModal');

abrir.addEventListener('click', function(e){

    e.preventDefault();

    modal.style.display = 'block';

});

fechar.addEventListener('click', function(){

    modal.style.display = 'none';

});

window.addEventListener('click', function(e){

    if(e.target == modal){

        modal.style.display = 'none';

    }

});

</script>
</body>
</html>