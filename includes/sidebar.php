<aside class="sidebar">

    <div class="sidebar-logo">

        <img
            src="../assets/img/logo (2).png"
            alt="FATEC Conecta">

    </div>

    <nav>

        <ul>

            <li class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'ativo' : '' ?>">
                <a href="dashboard.php">
                    🏠 <span>Início</span>
                </a>
            </li>

            <li class="<?= basename($_SERVER['PHP_SELF']) == 'eventos.php' ? 'ativo' : '' ?>">
                <a href="eventos.php">
                    📅 <span>Eventos</span>
                </a>
            </li>

            <li class="<?= basename($_SERVER['PHP_SELF']) === 'minhas-inscricoes.php'
                        ? 'ativo'
                        : '' ?>">
                <a href="minhas-inscricoes.php">
                    📝 <span>Minhas Inscrições</span>
                </a>
            </li>

            <li class="<?= basename($_SERVER['PHP_SELF']) === 'perfil.php'
                        ? 'ativo'
                        : '' ?>">
                <a href="perfil.php">
                    👤 <span>Perfil</span>
                </a>
            </li>

            <li>
                <a href="../actions/logout.php">
                    🚪 <span>Sair</span>
                </a>
            </li>

        </ul>

    </nav>

</aside>