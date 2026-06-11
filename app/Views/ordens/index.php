<?php ob_start(); ?>
<?php // Listagem de ordens de serviço com filtros por perfil. ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3">Ordens de Serviço</h1>
    <?php if (in_array($perfil ?? null, ['administrador', 'cliente'], true)): ?>
        <a class="btn btn-primary" href="<?= url('/ordens/create'); ?>">Nova ordem</a>
    <?php endif; ?>
</div>

<?php if ($message = flash('success')): ?>
    <div class="alert alert-success" data-auto-dismiss><?= htmlspecialchars($message); ?></div>
<?php endif; ?>

<?php if ($message = flash('error')): ?>
    <div class="alert alert-danger" data-auto-dismiss><?= htmlspecialchars($message); ?></div>
<?php endif; ?>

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
        <form class="row g-3" action="<?= url('/ordens'); ?>" method="get">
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

            <?php if (($perfil ?? null) === 'administrador'): ?>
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
                        <option value="sem_tecnico" <?= ($filters['tecnico_id'] ?? '') === 'sem_tecnico' ? 'selected' : ''; ?>>
                            Sem técnico
                        </option>
                        <?php foreach ($tecnicos as $tecnico): ?>
                            <option value="<?= (int) $tecnico['id']; ?>" <?= (string) ($filters['tecnico_id'] ?? '') === (string) $tecnico['id'] ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($tecnico['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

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

            <div class="col-md-3">
                <label class="form-label" for="data_inicio">Abertura inicial</label>
                <input class="form-control" id="data_inicio" name="data_inicio" type="date" value="<?= htmlspecialchars($filters['data_inicio'] ?? ''); ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label" for="data_fim">Abertura final</label>
                <input class="form-control" id="data_fim" name="data_fim" type="date" value="<?= htmlspecialchars($filters['data_fim'] ?? ''); ?>">
            </div>

            <div class="col-12 d-flex justify-content-end gap-2">
                <a class="btn btn-outline-secondary" href="<?= url('/ordens'); ?>">Limpar</a>
                <button class="btn btn-primary" type="submit">Filtrar</button>
            </div>
        </form>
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
                        <th>Categoria</th>
                        <th>Técnico</th>
                        <th>Status</th>
                        <th>Prioridade</th>
                        <th>Abertura</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (($ordens ?? []) === []): ?>
                        <tr>
                            <td class="text-muted text-center py-4" colspan="9">Nenhuma ordem encontrada.</td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($ordens ?? [] as $ordem): ?>
                        <tr>
                            <td><?= (int) $ordem['id']; ?></td>
                            <td><?= htmlspecialchars($ordem['titulo']); ?></td>
                            <td><?= htmlspecialchars($ordem['cliente_nome']); ?></td>
                            <td><?= htmlspecialchars($ordem['categoria_nome']); ?></td>
                            <td><?= htmlspecialchars($ordem['tecnico_nome'] ?: 'Sem técnico'); ?></td>
                            <td><span class="badge text-bg-light border"><?= htmlspecialchars($statuses[$ordem['status']] ?? $ordem['status']); ?></span></td>
                            <td><?= htmlspecialchars($prioridades[$ordem['prioridade']] ?? $ordem['prioridade']); ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($ordem['data_abertura'])); ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-secondary" href="<?= url('/ordens/show?id=' . (int) $ordem['id']); ?>">Ver</a>
                                <?php if (in_array($perfil ?? null, ['administrador', 'tecnico'], true)): ?>
                                    <a class="btn btn-sm btn-outline-primary" href="<?= url('/ordens/edit?id=' . (int) $ordem['id']); ?>">Editar</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php $content = ob_get_clean(); ?>
<?php require dirname(__DIR__) . '/layouts/main.php'; ?>
