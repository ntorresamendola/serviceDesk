<?php ob_start(); ?>
<?php // Listagem administrativa de categorias, com ativação e inativação. ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3">Categorias</h1>
    <a class="btn btn-primary" href="<?= url('/categorias/create'); ?>">Nova categoria</a>
</div>

<?php if ($message = flash('success')): ?>
    <div class="alert alert-success" data-auto-dismiss>
        <?= htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<?php if ($message = flash('error')): ?>
    <div class="alert alert-danger" data-auto-dismiss>
        <?= htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="card dashboard-panel">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Descrição</th>
                        <th>Status</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (($categorias ?? []) === []): ?>
                        <tr>
                            <td class="text-muted text-center py-4" colspan="4">
                                Nenhuma categoria cadastrada.
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($categorias ?? [] as $categoria): ?>
                        <tr>
                            <td><?= htmlspecialchars($categoria['nome']); ?></td>
                            <td><?= htmlspecialchars($categoria['descricao'] ?: '-'); ?></td>
                            <td>
                                <?php if ((bool) $categoria['ativo']): ?>
                                    <span class="badge text-bg-success">Ativa</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Inativa</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="<?= url('/categorias/edit?id=' . (int) $categoria['id']); ?>">
                                    Editar
                                </a>
                                <form action="<?= url('/categorias/toggle-status'); ?>" method="post" class="d-inline">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="id" value="<?= (int) $categoria['id']; ?>">
                                    <?php if ((bool) $categoria['ativo']): ?>
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Inativar</button>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-outline-success" type="submit">Ativar</button>
                                    <?php endif; ?>
                                </form>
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
