<?php // Navegação lateral que varia conforme o perfil autenticado. ?>
<?php $perfil = \App\Core\Auth::perfil(); ?>

<nav class="col-md-3 col-lg-2 d-md-block sidebar app-sidebar">
    <div class="position-sticky pt-3 px-3">
        <div class="sidebar-section">
            <span class="sidebar-section-title">Visão geral</span>
            <a class="sidebar-link" href="<?= url('/dashboard'); ?>">
                <span class="sidebar-icon">DB</span>
                <span>Dashboard</span>
            </a>
            <a class="sidebar-link" href="<?= url('/dashboard/graficos'); ?>">
                <span class="sidebar-icon">GR</span>
                <span>Gráficos</span>
            </a>
        </div>

        <?php if ($perfil === 'administrador'): ?>
            <div class="sidebar-section">
                <span class="sidebar-section-title">Cadastros</span>
                <a class="sidebar-link" href="<?= url('/clientes'); ?>">
                    <span class="sidebar-icon">CL</span>
                    <span>Clientes</span>
                </a>
                <a class="sidebar-link" href="<?= url('/usuarios'); ?>">
                    <span class="sidebar-icon">US</span>
                    <span>Usuários</span>
                </a>
                <a class="sidebar-link" href="<?= url('/categorias'); ?>">
                    <span class="sidebar-icon">CT</span>
                    <span>Categorias</span>
                </a>
            </div>
        <?php endif; ?>

        <?php if (in_array($perfil, ['administrador', 'tecnico', 'cliente'], true)): ?>
            <div class="sidebar-section">
                <span class="sidebar-section-title">Atendimento</span>
                <a class="sidebar-link" href="<?= url('/ordens'); ?>">
                    <span class="sidebar-icon">OS</span>
                    <span>Ordens de Serviço</span>
                </a>
                <?php if ($perfil === 'administrador'): ?>
                    <a class="sidebar-link" href="<?= url('/relatorios'); ?>">
                        <span class="sidebar-icon">RL</span>
                        <span>Relatórios</span>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</nav>
