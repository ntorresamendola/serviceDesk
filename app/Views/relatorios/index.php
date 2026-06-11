<?php ob_start(); ?>
<?php // Área de relatórios operacionais com filtros e indicadores consolidados. ?>
<?php
$tempoMedio = $summary['tempo_medio_minutos'] ?? null;
$tempoMedioInteiro = $tempoMedio === null ? null : (int) round($tempoMedio);
$tempoMedioTexto = $tempoMedio === null
    ? '-'
    : sprintf('%dh %02dmin', intdiv($tempoMedioInteiro, 60), $tempoMedioInteiro % 60);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Relatórios</h1>
        <p class="text-muted mb-0">Análise operacional das ordens de serviço com filtros gerenciais.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= url('/dashboard'); ?>">Dashboard</a>
</div>

<?php if (($errors ?? []) !== []): ?>
    <div class="alert alert-warning">
        <strong>Alguns filtros foram ignorados.</strong>
        <ul class="mb-0 mt-2">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card dashboard-panel mb-3">
    <div class="card-body">
        <form class="row g-3" action="<?= url('/relatorios'); ?>" method="get">
            <div class="col-md-3">
                <label class="form-label" for="data_inicio">Período inicial</label>
                <input class="form-control" id="data_inicio" name="data_inicio" type="date" value="<?= htmlspecialchars($filters['data_inicio'] ?? ''); ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label" for="data_fim">Período final</label>
                <input class="form-control" id="data_fim" name="data_fim" type="date" value="<?= htmlspecialchars($filters['data_fim'] ?? ''); ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label" for="status">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">Todos</option>
                    <?php foreach ($statuses as $value => $label): ?>
                        <option value="<?= htmlspecialchars($value); ?>" <?= ($filters['status'] ?? '') === $value ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label" for="prioridade">Prioridade</label>
                <select class="form-select" id="prioridade" name="prioridade">
                    <option value="">Todas</option>
                    <?php foreach ($prioridades as $value => $label): ?>
                        <option value="<?= htmlspecialchars($value); ?>" <?= ($filters['prioridade'] ?? '') === $value ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label" for="cliente_id">Cliente</label>
                <select class="form-select" id="cliente_id" name="cliente_id">
                    <option value="">Todos</option>
                    <?php foreach ($clientes as $cliente): ?>
                        <option value="<?= (int) $cliente['id']; ?>" <?= (string) ($filters['cliente_id'] ?? '') === (string) $cliente['id'] ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($cliente['nome']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label" for="tecnico_id">Técnico</label>
                <select class="form-select" id="tecnico_id" name="tecnico_id">
                    <option value="">Todos</option>
                    <option value="sem_tecnico" <?= ($filters['tecnico_id'] ?? '') === 'sem_tecnico' ? 'selected' : ''; ?>>Sem técnico</option>
                    <?php foreach ($tecnicos as $tecnico): ?>
                        <option value="<?= (int) $tecnico['id']; ?>" <?= (string) ($filters['tecnico_id'] ?? '') === (string) $tecnico['id'] ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($tecnico['nome']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label" for="categoria_id">Categoria</label>
                <select class="form-select" id="categoria_id" name="categoria_id">
                    <option value="">Todas</option>
                    <?php foreach ($categorias as $categoria): ?>
                        <option value="<?= (int) $categoria['id']; ?>" <?= (string) ($filters['categoria_id'] ?? '') === (string) $categoria['id'] ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($categoria['nome']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3 d-flex align-items-end">
                <div class="form-check mb-2">
                    <input class="form-check-input" id="apenas_concluidas" name="apenas_concluidas" type="checkbox" value="1" <?= ($filters['apenas_concluidas'] ?? '') === '1' ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="apenas_concluidas">Somente concluídas</label>
                </div>
            </div>

            <div class="col-12 d-flex justify-content-end gap-2">
                <a class="btn btn-outline-secondary" href="<?= url('/relatorios'); ?>">Limpar</a>
                <button class="btn btn-primary" type="submit">Gerar relatório</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3">
        <div class="card metric-card"><div class="card-body">
            <span class="metric-label">Total de ordens</span>
            <strong class="metric-value"><?= (int) ($summary['total'] ?? 0); ?></strong>
        </div></div>
    </div>
    <div class="col-md-3">
        <div class="card metric-card"><div class="card-body">
            <span class="metric-label">Concluídas</span>
            <strong class="metric-value"><?= (int) ($summary['concluidas'] ?? 0); ?></strong>
        </div></div>
    </div>
    <div class="col-md-3">
        <div class="card metric-card"><div class="card-body">
            <span class="metric-label">Sem técnico</span>
            <strong class="metric-value"><?= (int) ($summary['sem_tecnico'] ?? 0); ?></strong>
        </div></div>
    </div>
    <div class="col-md-3">
        <div class="card metric-card"><div class="card-body">
            <span class="metric-label">Tempo médio</span>
            <strong class="metric-value"><?= htmlspecialchars($tempoMedioTexto); ?></strong>
            <small class="text-muted">Apenas concluídas</small>
        </div></div>
    </div>
</div>

<div class="card dashboard-panel">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Título</th>
                        <th>Cliente</th>
                        <th>Técnico</th>
                        <th>Categoria</th>
                        <th>Status</th>
                        <th>Prioridade</th>
                        <th>Abertura</th>
                        <th>Conclusão</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (($ordens ?? []) === []): ?>
                        <tr><td class="text-center text-muted py-4" colspan="9">Nenhuma ordem encontrada para os filtros informados.</td></tr>
                    <?php endif; ?>

                    <?php foreach ($ordens as $ordem): ?>
                        <tr>
                            <td><?= (int) $ordem['id']; ?></td>
                            <td><?= htmlspecialchars($ordem['titulo']); ?></td>
                            <td><?= htmlspecialchars($ordem['cliente_nome']); ?></td>
                            <td><?= htmlspecialchars($ordem['tecnico_nome'] ?: 'Sem técnico'); ?></td>
                            <td><?= htmlspecialchars($ordem['categoria_nome']); ?></td>
                            <td><?= htmlspecialchars($statuses[$ordem['status']] ?? $ordem['status']); ?></td>
                            <td><?= htmlspecialchars($prioridades[$ordem['prioridade']] ?? $ordem['prioridade']); ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($ordem['data_abertura'])); ?></td>
                            <td><?= $ordem['data_conclusao'] ? date('d/m/Y H:i', strtotime($ordem['data_conclusao'])) : '-'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php $content = ob_get_clean(); ?>
<?php require dirname(__DIR__) . '/layouts/main.php'; ?>
