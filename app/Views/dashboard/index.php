<?php ob_start(); ?>
<?php // Painel inicial com indicadores operacionais reais do banco de dados. ?>
<?php
$usuario = \App\Core\Auth::user();
$nomeUsuario = $usuario['nome'] ?? 'usuário';
$perfil = $usuario['perfil'] ?? null;
$summary = $summary ?? [];
$statusTotals = $statusTotals ?? [];
?>

<section class="dashboard-hero mb-4">
    <div>
        <span class="dashboard-kicker">ServiceDesk</span>
        <h1 class="dashboard-title">Bem-vindo, <?= htmlspecialchars($nomeUsuario); ?></h1>
        <p class="dashboard-subtitle">
            Central corporativa para acompanhamento de ordens de serviço, atendimentos e indicadores operacionais.
        </p>
    </div>
    <div class="dashboard-hero-actions">
        <?php if (in_array($perfil, ['administrador', 'cliente'], true)): ?>
            <a class="btn btn-light" href="<?= url('/ordens/create'); ?>">Nova ordem</a>
        <?php endif; ?>
        <?php if (in_array($perfil, ['administrador', 'tecnico', 'cliente'], true)): ?>
            <a class="btn dashboard-hero-secondary" href="<?= url('/ordens'); ?>">Ver ordens</a>
        <?php endif; ?>
    </div>
</section>

<div class="row g-3 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="card metric-card">
            <div class="card-body">
                <span class="metric-label">Ordens abertas</span>
                <strong class="metric-value"><?= (int) ($summary['abertas'] ?? 0); ?></strong>
                <small class="text-muted">Aguardando triagem</small>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card metric-card">
            <div class="card-body">
                <span class="metric-label">Em atendimento</span>
                <strong class="metric-value"><?= (int) ($summary['em_atendimento'] ?? 0); ?></strong>
                <small class="text-muted">Com técnico responsável</small>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card metric-card">
            <div class="card-body">
                <span class="metric-label">Concluídas</span>
                <strong class="metric-value"><?= (int) ($summary['concluidas'] ?? 0); ?></strong>
                <small class="text-muted">Finalizadas no período</small>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card metric-card">
            <div class="card-body">
                <?php if ($perfil === 'administrador'): ?>
                    <span class="metric-label">Clientes cadastrados</span>
                    <strong class="metric-value"><?= (int) ($clientesTotal ?? 0); ?></strong>
                    <small class="text-muted">Base de clientes</small>
                <?php else: ?>
                    <span class="metric-label">Total de ordens</span>
                    <strong class="metric-value"><?= (int) ($summary['total'] ?? 0); ?></strong>
                    <small class="text-muted">No seu escopo</small>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card dashboard-panel">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h2 class="h5 mb-1">Indicadores por perfil</h2>
                        <p class="text-muted mb-0">
                            <?= $perfil === 'administrador'
                                ? 'Visão geral de todas as ordens do sistema.'
                                : 'Visão limitada às ordens permitidas para o seu perfil.'; ?>
                        </p>
                    </div>
                    <span class="badge text-bg-primary">Atual</span>
                </div>

                <div class="status-list">
                    <?php foreach (\App\Models\OrdemServico::STATUSES as $status => $label): ?>
                        <div class="status-item">
                            <span class="status-dot bg-primary"></span>
                            <div class="d-flex justify-content-between align-items-center w-100 gap-3">
                                <div>
                                    <strong><?= htmlspecialchars($label); ?></strong>
                                    <small class="text-muted d-block">Ordens neste status</small>
                                </div>
                                <strong class="fs-5"><?= (int) ($statusTotals[$status] ?? 0); ?></strong>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <?php if ($perfil === 'administrador'): ?>
                        <div class="status-item">
                            <span class="status-dot bg-warning"></span>
                            <div class="d-flex justify-content-between align-items-center w-100 gap-3">
                                <div>
                                    <strong>Sem técnico</strong>
                                    <small class="text-muted d-block">Ordens aguardando atribuição</small>
                                </div>
                                <strong class="fs-5"><?= (int) ($summary['sem_tecnico'] ?? 0); ?></strong>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card dashboard-panel">
            <div class="card-body">
                <h2 class="h5 mb-3">Ações rápidas</h2>
                <div class="d-grid gap-2">
                    <?php if (in_array($perfil, ['administrador', 'cliente'], true)): ?>
                        <a class="btn btn-primary" href="<?= url('/ordens/create'); ?>">Abrir ordem de serviço</a>
                    <?php endif; ?>

                    <?php if ($perfil === 'administrador'): ?>
                        <a class="btn btn-outline-secondary" href="<?= url('/ordens?tecnico_id=sem_tecnico'); ?>">Ordens sem técnico</a>
                        <a class="btn btn-outline-secondary" href="<?= url('/clientes'); ?>">Gerenciar clientes</a>
                        <a class="btn btn-outline-secondary" href="<?= url('/categorias'); ?>">Gerenciar categorias</a>
                        <a class="btn btn-outline-secondary" href="<?= url('/usuarios'); ?>">Gerenciar usuários</a>
                    <?php endif; ?>

                    <?php if (in_array($perfil, ['administrador', 'tecnico', 'cliente'], true)): ?>
                        <a class="btn btn-outline-secondary" href="<?= url('/dashboard/graficos'); ?>">Ver gráficos</a>
                        <a class="btn btn-outline-secondary" href="<?= url('/ordens'); ?>">Consultar ordens</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php $content = ob_get_clean(); ?>
<?php require dirname(__DIR__) . '/layouts/main.php'; ?>
