<?php
$perfil = $_SESSION['usuario_perfil'];
?>

<aside class="sidebar">

    <div class="sidebar-logo">

        <img
             src="/fatec-conecta/assets/img/logo (2).png"
             alt="FATEC Conecta">

    </div>

    <nav>
        <ul>

        <?php if ($perfil == 'coordenador'): ?>

            <li>
                <a href="/fatec-conecta/pages/dashboard.php">
                    🏠 <span>Início</span>
                </a>
            </li>

            <li>
                <a href="/fatec-conecta/pages/coordenador/cadastrar-evento.php">
                    ➕ <span>Cadastrar Evento</span>
                </a>
            </li>

            <li>
                <a href="/fatec-conecta/pages/coordenador/gerenciar-eventos.php">
                    📅 <span>Gerenciar Eventos</span>
                </a>
            </li>

            <li>
                <a href="/fatec-conecta/pages/perfil.php">
                    👤 <span>Perfil</span>
                </a>
            </li>

        <?php else: ?>

            <li class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'ativo' : '' ?>">
                <a href="/fatec-conecta/pages/dashboard.php">
                    🏠 <span>Início</span>
                </a>
            </li>

            <li class="<?= basename($_SERVER['PHP_SELF']) == 'eventos.php' ? 'ativo' : '' ?>">
                <a href="/fatec-conecta/pages/eventos.php">
                    📅 <span>Eventos</span>
                </a>
            </li>

            <li class="<?= basename($_SERVER['PHP_SELF']) == 'minhas-inscricoes.php' ? 'ativo' : '' ?>">
                <a href="/fatec-conecta/pages/minhas-inscricoes.php">
                    📝 <span>Minhas Inscrições</span>
                </a>
            </li>

            <?php if (
                 ($_SESSION['usuario_perfil'] ?? '') === 'aluno'
            ): ?>

            <li class="<?= basename($_SERVER['PHP_SELF']) === 'meus-certificados.php'
                       ? 'ativo'
                       : '' ?>">

                <a href="/fatec-conecta/pages/meus-certificados.php">
                 🎓<span>Meus Certificados</span>
                </a>
            </li>

            <?php endif; ?>

            <li class="<?= basename($_SERVER['PHP_SELF']) == 'perfil.php' ? 'ativo' : '' ?>">
                <a href="/fatec-conecta/pages/perfil.php">
                    👤 <span>Perfil</span>
                </a>
            </li>

            <?php endif; ?>

            <li>
                <a href="/fatec-conecta/config/logout.php">
                    🚪 <span>Sair</span>
                </a>
            </li>

        </ul>
    </nav>

</aside>