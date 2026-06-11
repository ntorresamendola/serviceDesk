<?php ob_start(); ?>
<?php // Listagem administrativa de clientes e ações rápidas de gestão. ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3">Clientes</h1>
    <a class="btn btn-primary" href="<?= url('/clientes/create'); ?>">Novo cliente</a>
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
                        <th>Documento</th>
                        <th>E-mail</th>
                        <th>Telefone</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (($clientes ?? []) === []): ?>
                        <tr>
                            <td class="text-muted text-center py-4" colspan="5">
                                Nenhum cliente cadastrado.
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($clientes ?? [] as $cliente): ?>
                        <tr>
                            <td><?= htmlspecialchars($cliente['nome']); ?></td>
                            <td><?= htmlspecialchars($cliente['documento'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($cliente['email'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($cliente['telefone'] ?: '-'); ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-secondary" href="<?= url('/clientes/show?id=' . (int) $cliente['id']); ?>">
                                    Ver
                                </a>
                                <a class="btn btn-sm btn-outline-primary" href="<?= url('/clientes/edit?id=' . (int) $cliente['id']); ?>">
                                    Editar
                                </a>
                                <form
                                    action="<?= url('/clientes/delete'); ?>"
                                    method="post"
                                    class="d-inline"
                                    onsubmit="return confirm('Tem certeza que deseja excluir este cliente? Esta ação é irreversível.');"
                                >
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="id" value="<?= (int) $cliente['id']; ?>">
                                    <button class="btn btn-sm btn-danger" type="submit">Excluir</button>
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
