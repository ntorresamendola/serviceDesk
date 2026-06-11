<?php ob_start(); ?>
<?php // Listagem administrativa de usuários, com ações de status e exclusão. ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3">Usuários</h1>
    <a class="btn btn-primary" href="<?= url('/usuarios/create'); ?>">Novo usuário</a>
</div>

<?php if ($message = flash('success')): ?>
    <div class="alert alert-success" data-auto-dismiss><?= htmlspecialchars($message); ?></div>
<?php endif; ?>

<?php if ($message = flash('error')): ?>
    <div class="alert alert-danger" data-auto-dismiss><?= htmlspecialchars($message); ?></div>
<?php endif; ?>

<div class="card dashboard-panel">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Perfil</th>
                        <th>Cliente vinculado</th>
                        <th>Status</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (($usuarios ?? []) === []): ?>
                        <tr>
                            <td class="text-muted text-center py-4" colspan="6">Nenhum usuário cadastrado.</td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($usuarios ?? [] as $usuario): ?>
                        <?php
                        $perfilLabel = match ($usuario['perfil']) {
                            'administrador' => 'Administrador',
                            'tecnico' => 'Técnico',
                            'cliente' => 'Cliente',
                            default => ucfirst($usuario['perfil']),
                        };
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($usuario['nome']); ?></td>
                            <td><?= htmlspecialchars($usuario['email']); ?></td>
                            <td><span class="badge text-bg-light border"><?= htmlspecialchars($perfilLabel); ?></span></td>
                            <td><?= htmlspecialchars($usuario['cliente_nome'] ?: '-'); ?></td>
                            <td>
                                <?php if ((bool) $usuario['ativo']): ?>
                                    <span class="badge text-bg-success">Ativo</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Inativo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="<?= url('/usuarios/edit?id=' . (int) $usuario['id']); ?>">Editar</a>
                                <form action="<?= url('/usuarios/toggle-status'); ?>" method="post" class="d-inline">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="id" value="<?= (int) $usuario['id']; ?>">
                                    <?php if ((bool) $usuario['ativo']): ?>
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Desativar</button>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-outline-success" type="submit">Ativar</button>
                                    <?php endif; ?>
                                </form>
                                <?php if (in_array($usuario['perfil'], ['tecnico', 'cliente'], true)): ?>
                                    <form
                                        action="<?= url('/usuarios/delete'); ?>"
                                        method="post"
                                        class="d-inline"
                                        onsubmit="return confirm('Tem certeza que deseja excluir este usuário? Esta ação é irreversível.');"
                                    >
                                        <?= csrf_field(); ?>
                                        <input type="hidden" name="id" value="<?= (int) $usuario['id']; ?>">
                                        <button class="btn btn-sm btn-danger" type="submit">Excluir</button>
                                    </form>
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
