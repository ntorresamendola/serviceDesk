<?php ob_start(); ?>
<?php // Detalhe do cliente e seus contatos vinculados. ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Detalhes do cliente</h1>
        <p class="text-muted mb-0">Visualização dos dados cadastrais.</p>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-primary" href="<?= url('/clientes/edit?id=' . (int) $cliente['id']); ?>">Editar</a>
        <a class="btn btn-outline-secondary" href="<?= url('/clientes'); ?>">Voltar</a>
    </div>
</div>

<div class="card dashboard-panel">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Nome</dt>
            <dd class="col-sm-9"><?= htmlspecialchars($cliente['nome']); ?></dd>

            <dt class="col-sm-3">Documento</dt>
            <dd class="col-sm-9"><?= htmlspecialchars($cliente['documento'] ?: '-'); ?></dd>

            <dt class="col-sm-3">E-mail</dt>
            <dd class="col-sm-9"><?= htmlspecialchars($cliente['email'] ?: '-'); ?></dd>

            <dt class="col-sm-3">Telefone</dt>
            <dd class="col-sm-9"><?= htmlspecialchars($cliente['telefone'] ?: '-'); ?></dd>

            <dt class="col-sm-3">Endereço</dt>
            <dd class="col-sm-9"><?= htmlspecialchars($cliente['endereco'] ?: '-'); ?></dd>
        </dl>
    </div>
</div>

<div class="card dashboard-panel mt-3">
    <div class="card-body">
        <h2 class="h5 mb-3">Contatos com acesso ao sistema</h2>

        <?php if (($contatos ?? []) === []): ?>
            <p class="text-muted mb-0">Nenhum usuário vinculado a este cliente.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>E-mail</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($contatos as $contato): ?>
                            <tr>
                                <td><?= htmlspecialchars($contato['nome']); ?></td>
                                <td><?= htmlspecialchars($contato['email']); ?></td>
                                <td>
                                    <?php if ((bool) $contato['ativo']): ?>
                                        <span class="badge text-bg-success">Ativo</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-secondary">Inativo</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php $content = ob_get_clean(); ?>
<?php require dirname(__DIR__) . '/layouts/main.php'; ?>
