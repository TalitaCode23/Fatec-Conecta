<?php

session_start();

require_once "../../config/conexao.php";

if (
    !isset($_SESSION['usuario_perfil']) ||
    !in_array($_SESSION['usuario_perfil'], ['coordenador','professor'])
){
    header("Location: ../dashboard.php");
    exit();
}

$pesquisa = trim($_GET['pesquisa'] ?? '');

if ($pesquisa != '') {

    $sql = $pdo->prepare("
        SELECT *
        FROM eventos
        WHERE nome LIKE ?
        ORDER BY data_evento DESC
    ");

    $sql->execute(["%{$pesquisa}%"]);

} else {

    $sql = $pdo->query("
        SELECT *
        FROM eventos
        ORDER BY data_evento DESC
    ");

}

$eventos = $sql->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>

<meta charset="UTF-8">

<title>Gerenciar Eventos</title>

<link rel="stylesheet"
href="../../assets/css/dashboard.css">

<link rel="stylesheet"
href="../../assets/css/coordenador.css">

</head>

<body>

<div class="layout">

<?php include("../../includes/sidebar.php"); ?>

<div class="conteudo">

<?php include("../../includes/header.php"); ?>

<div class="page-title">

<h2>Gerenciar Eventos</h2>

<?php if (isset($_GET['atualizado'])): ?>

    <div class="mensagem sucesso">
        Evento atualizado com sucesso!
    </div>

<?php endif; ?>

<p>
Todos os eventos cadastrados no sistema.
</p>

</div>

<div class="topo-tabela">

<a
href="cadastrar-evento.php"
class="btn-salvar">

+ Novo Evento

</a>

</div>

<div class="barra-filtros">

    <div class="campo-pesquisa">

        <input
            type="text"
            id="pesquisaEvento"
            placeholder="Pesquisar evento..."
            value="<?= htmlspecialchars($pesquisa) ?>">

    </div>

</div>

<table class="tabela-eventos">

<thead>

<tr>

<th>Evento</th>

<th>Tipo</th>

<th>Data</th>

<th>Status</th>

<th>Inscrição</th>

<th>Ações</th>

</tr>

</thead>

<tbody>

<?php foreach($eventos as $evento): ?>

<tr>

<td>

<?= $evento['nome']; ?>

</td>

<td>

<?= $evento['tipo']; ?>

</td>

<td>

<?= date(
'd/m/Y',
strtotime($evento['data_evento'])
); ?>

</td>

<td>

<?php

if(
strtotime($evento['data_limite']) >= strtotime(date('Y-m-d'))
){

echo "<span class='status aberto'>
Aberto
</span>";

}else{

echo "<span class='status fechado'>
Encerrado
</span>";

}

?>

</td>

<td>

<?= $evento['tipo_inscricao']; ?>

</td>

<td class="acoes">

<a
href="editar-evento.php?id=<?= $evento['id']; ?>">
✏️
</a>

<a
href="../../actions/excluir-evento.php?id=<?= $evento['id']; ?>"
onclick="return confirm('Deseja excluir este evento?')">

🗑️

</a>

<a
href="gerenciar-inscricoes.php?id=<?= $evento['id']; ?>">

👥

</a>

</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

</div>

<script>

const campoPesquisa =
document.getElementById('pesquisaEvento');

let temporizador;

campoPesquisa.addEventListener('input', function(){

    clearTimeout(temporizador);

    temporizador = setTimeout(function(){

        const valor = campoPesquisa.value.trim();

        const url = new URL(window.location.href);

        if(valor !== ''){

            url.searchParams.set('pesquisa', valor);

        }else{

            url.searchParams.delete('pesquisa');

        }

        window.location.href = url.toString();

    }, 500);

});

</script>

</body>

</html>