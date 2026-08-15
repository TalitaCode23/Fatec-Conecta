<?php

session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../pages/login.php");
    exit();
}

if (
    !isset($_SESSION['usuario_perfil']) ||
    $_SESSION['usuario_perfil'] !== 'coordenador'
) {
    header("Location: ../pages/dashboard.php?erro=sem_permissao");
    exit();
}

require_once "../config/conexao.php";

$eventoId = 3;
$quantidadeAlunos = 130;

/*
|--------------------------------------------------------------------------
| CONFIRMAR EVENTO
|--------------------------------------------------------------------------
*/

$sqlEvento = $pdo->prepare("
    SELECT id, nome
    FROM eventos
    WHERE id = ?
    LIMIT 1
");

$sqlEvento->execute([$eventoId]);

$evento = $sqlEvento->fetch(PDO::FETCH_ASSOC);

if (!$evento) {
    die("Evento ID 3 não encontrado.");
}


/*
|--------------------------------------------------------------------------
| SOMENTE EXECUTAR VIA POST
|--------------------------------------------------------------------------
*/

$resultado = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /*
    |--------------------------------------------------------------------------
    | NOMES FICTÍCIOS
    |--------------------------------------------------------------------------
    */

    $nomes = [
        'Ana',
        'Amanda',
        'Beatriz',
        'Bianca',
        'Bruna',
        'Camila',
        'Carolina',
        'Daniela',
        'Eduarda',
        'Fernanda',
        'Gabriela',
        'Giovana',
        'Isabela',
        'Julia',
        'Larissa',
        'Leticia',
        'Luana',
        'Mariana',
        'Natalia',
        'Rafaela',
        'Renata',
        'Sabrina',
        'Sophia',
        'Vitória',
        'Alice',
        'André',
        'Arthur',
        'Bruno',
        'Caio',
        'Carlos',
        'Daniel',
        'Diego',
        'Eduardo',
        'Felipe',
        'Gabriel',
        'Guilherme',
        'Henrique',
        'João',
        'Leonardo',
        'Lucas',
        'Matheus',
        'Miguel',
        'Murilo',
        'Pedro',
        'Rafael',
        'Rodrigo',
        'Samuel',
        'Thiago',
        'Vinicius',
        'Victor'
    ];

    $sobrenomes = [
        'Almeida',
        'Alves',
        'Andrade',
        'Barbosa',
        'Bueno',
        'Cardoso',
        'Carvalho',
        'Castro',
        'Costa',
        'Dias',
        'Fernandes',
        'Ferreira',
        'Freitas',
        'Garcia',
        'Gomes',
        'Lima',
        'Lopes',
        'Martins',
        'Mendes',
        'Monteiro',
        'Moraes',
        'Moreira',
        'Nascimento',
        'Oliveira',
        'Pereira',
        'Ribeiro',
        'Rodrigues',
        'Santos',
        'Silva',
        'Souza',
        'Teixeira'
    ];


    /*
    |--------------------------------------------------------------------------
    | SENHA PADRÃO DOS ALUNOS DE TESTE
    |--------------------------------------------------------------------------
    |
    | Todos poderão usar:
    |
    | Teste@123
    |
    |--------------------------------------------------------------------------
    */

    $senhaTeste = 'Teste@123';

    $senhaHash = password_hash(
        $senhaTeste,
        PASSWORD_DEFAULT
    );


    /*
    |--------------------------------------------------------------------------
    | CONSULTAS
    |--------------------------------------------------------------------------
    */

    $buscarUsuario = $pdo->prepare("
        SELECT id
        FROM usuarios
        WHERE email = ?
        LIMIT 1
    ");

    $inserirUsuario = $pdo->prepare("
        INSERT INTO usuarios (
            nome,
            email,
            senha,
            perfil
        )
        VALUES (?, ?, ?, 'aluno')
    ");

    $buscarInscricao = $pdo->prepare("
        SELECT id
        FROM inscricoes
        WHERE usuario_id = ?
          AND evento_id = ?
        LIMIT 1
    ");

    $inserirInscricao = $pdo->prepare("
        INSERT INTO inscricoes (
            usuario_id,
            evento_id,
            semestre
        )
        VALUES (?, ?, ?)
    ");


    /*
    |--------------------------------------------------------------------------
    | CONTADORES
    |--------------------------------------------------------------------------
    */

    $alunosCriados = 0;
    $alunosExistentes = 0;

    $inscricoesCriadas = 0;
    $inscricoesExistentes = 0;

    $distribuicaoSemestres = [
        '1º semestre' => 0,
        '2º semestre' => 0,
        '3º semestre' => 0,
        '4º semestre' => 0,
        '5º semestre' => 0,
        '6º semestre' => 0
    ];


    /*
    |--------------------------------------------------------------------------
    | CRIAR 130 ALUNOS
    |--------------------------------------------------------------------------
    */

    try {

        $pdo->beginTransaction();

        for (
            $i = 1;
            $i <= $quantidadeAlunos;
            $i++
        ) {

            /*
            |--------------------------------------------------------------------------
            | Gerar nome
            |--------------------------------------------------------------------------
            */

            $indiceNome =
                ($i - 1) % count($nomes);

            $indiceSobrenome1 =
                ($i * 3) % count($sobrenomes);

            $indiceSobrenome2 =
                ($i * 7 + 4) % count($sobrenomes);

            if (
                $indiceSobrenome1 ===
                $indiceSobrenome2
            ) {
                $indiceSobrenome2 =
                    ($indiceSobrenome2 + 1)
                    % count($sobrenomes);
            }

            $nomeCompleto =
                $nomes[$indiceNome]
                . ' '
                . $sobrenomes[$indiceSobrenome1]
                . ' '
                . $sobrenomes[$indiceSobrenome2];


            /*
            |--------------------------------------------------------------------------
            | E-mail único de teste
            |--------------------------------------------------------------------------
            */

            $numero =
                str_pad(
                    (string) $i,
                    3,
                    '0',
                    STR_PAD_LEFT
                );

            $email =
                "teste.maratona{$numero}@fatec.sp.gov.br";


            /*
            |--------------------------------------------------------------------------
            | Distribuir semestre
            |--------------------------------------------------------------------------
            */

            $numeroSemestre =
                (($i - 1) % 6) + 1;

            $semestre =
                $numeroSemestre
                . 'º semestre';


            /*
            |--------------------------------------------------------------------------
            | Verificar se aluno já existe
            |--------------------------------------------------------------------------
            */

            $buscarUsuario->execute([
                $email
            ]);

            $usuarioId =
                $buscarUsuario->fetchColumn();

            if (!$usuarioId) {

                $inserirUsuario->execute([
                    $nomeCompleto,
                    $email,
                    $senhaHash
                ]);

                $usuarioId =
                    (int) $pdo->lastInsertId();

                $alunosCriados++;

            } else {

                $usuarioId =
                    (int) $usuarioId;

                $alunosExistentes++;
            }


            /*
            |--------------------------------------------------------------------------
            | Verificar inscrição no evento
            |--------------------------------------------------------------------------
            */

            $buscarInscricao->execute([
                $usuarioId,
                $eventoId
            ]);

            $inscricaoExistente =
                $buscarInscricao->fetchColumn();

            if (!$inscricaoExistente) {

                $inserirInscricao->execute([
                    $usuarioId,
                    $eventoId,
                    $semestre
                ]);

                $inscricoesCriadas++;

                $distribuicaoSemestres[$semestre]++;

            } else {

                $inscricoesExistentes++;
            }
        }


        /*
        |--------------------------------------------------------------------------
        | FINALIZAR
        |--------------------------------------------------------------------------
        */

        $pdo->commit();


        $resultado = [
            'sucesso' => true,
            'alunos_criados' =>
                $alunosCriados,

            'alunos_existentes' =>
                $alunosExistentes,

            'inscricoes_criadas' =>
                $inscricoesCriadas,

            'inscricoes_existentes' =>
                $inscricoesExistentes,

            'semestres' =>
                $distribuicaoSemestres
        ];


    } catch (Throwable $erro) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $resultado = [
            'sucesso' => false,
            'erro' => $erro->getMessage()
        ];
    }
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <title>
        Gerar Dados de Teste | FATEC Conecta
    </title>

    <style>

        *{
            box-sizing:border-box;
        }

        body{
            margin:0;
            padding:40px;

            background:#f3f5f7;

            font-family:Arial, sans-serif;
            color:#30383e;
        }

        .container{
            width:100%;
            max-width:700px;

            margin:0 auto;
            padding:30px;

            border-radius:15px;

            background:#fff;

            box-shadow:
                0 5px 20px
                rgba(0,0,0,.08);
        }

        h1{
            margin-top:0;

            color:#17314f;
        }

        .evento{
            margin:20px 0;
            padding:15px;

            border-radius:10px;

            background:#f5f7f8;
        }

        .aviso{
            margin-bottom:20px;
            padding:15px;

            border:1px solid #f0d8a5;
            border-radius:10px;

            background:#fff8e8;
            color:#70551b;

            line-height:1.5;
        }

        button{
            width:100%;

            padding:14px;

            border:0;
            border-radius:9px;

            background:#b80000;
            color:#fff;

            font-size:14px;
            font-weight:bold;

            cursor:pointer;
        }

        button:hover{
            background:#950000;
        }

        .resultado{
            margin-top:25px;
            padding:18px;

            border-radius:10px;

            background:#edf8f0;
            color:#28683a;
        }

        .erro{
            margin-top:25px;
            padding:18px;

            border-radius:10px;

            background:#fdeaea;
            color:#9c2020;
        }

        .semestres{
            margin-top:15px;
        }

        .semestres div{
            display:flex;
            justify-content:space-between;

            padding:7px 0;

            border-bottom:1px solid #e8ebed;
        }

        code{
            padding:2px 5px;

            border-radius:4px;

            background:#eef0f1;
        }

    </style>

</head>

<body>

<div class="container">

    <h1>
        Gerar alunos para teste
    </h1>


    <div class="evento">

        <strong>
            Evento:
        </strong>

        <?= htmlspecialchars(
            $evento['nome']
        ) ?>

        <br>

        <strong>
            ID:
        </strong>

        <?= (int) $evento['id'] ?>

    </div>


    <div class="aviso">

        Este script irá criar até

        <strong>
            130 alunos fictícios
        </strong>

        e inscrevê-los automaticamente
        neste evento.

        <br><br>

        E-mails utilizados:

        <code>
            teste.maratona001@fatec.sp.gov.br
        </code>

        até

        <code>
            teste.maratona130@fatec.sp.gov.br
        </code>

        <br><br>

        Senha de todos:

        <strong>
            Teste@123
        </strong>

    </div>


    <?php if ($resultado === null): ?>

        <form method="POST">

            <button
                type="submit"
                onclick="return confirm('Deseja criar e inscrever os 130 alunos de teste?')">

                Criar 130 alunos de teste

            </button>

        </form>

    <?php elseif (
        $resultado['sucesso']
    ): ?>

        <div class="resultado">

            <strong>
                Teste criado com sucesso!
            </strong>

            <p>
                Alunos criados:
                <strong>
                    <?= $resultado['alunos_criados'] ?>
                </strong>
            </p>

            <p>
                Alunos que já existiam:
                <strong>
                    <?= $resultado['alunos_existentes'] ?>
                </strong>
            </p>

            <p>
                Novas inscrições:
                <strong>
                    <?= $resultado['inscricoes_criadas'] ?>
                </strong>
            </p>

            <p>
                Inscrições que já existiam:
                <strong>
                    <?= $resultado['inscricoes_existentes'] ?>
                </strong>
            </p>


            <div class="semestres">

                <strong>
                    Distribuição criada:
                </strong>

                <?php foreach (
                    $resultado['semestres']
                    as $semestre => $quantidade
                ): ?>

                    <div>

                        <span>
                            <?= htmlspecialchars(
                                $semestre
                            ) ?>
                        </span>

                        <strong>
                            <?= $quantidade ?>
                        </strong>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>

    <?php else: ?>

        <div class="erro">

            <strong>
                Erro ao gerar alunos:
            </strong>

            <br><br>

            <?= htmlspecialchars(
                $resultado['erro']
            ) ?>

        </div>

    <?php endif; ?>

</div>

</body>

</html>