<?php ob_start(); ?>
<?php // Formulário de edição cadastral de cliente. ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Editar cliente</h1>
        <p class="text-muted mb-0">Atualize os dados cadastrais do cliente.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= url('/clientes'); ?>">Voltar</a>
</div>

<?php if (($errors ?? []) !== []): ?>
    <div class="alert alert-danger">
        <strong>Revise os dados informados.</strong>
        <ul class="mb-0 mt-2">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card dashboard-panel">
    <div class="card-body">
        <form action="<?= url('/clientes/update'); ?>" method="post">
            <?= csrf_field(); ?>
            <input type="hidden" name="id" value="<?= (int) ($cliente['id'] ?? 0); ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="nome">Nome</label>
                    <input class="form-control" id="nome" name="nome" type="text" value="<?= htmlspecialchars($old['nome'] ?? ''); ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="documento">Documento</label>
                    <input class="form-control" id="documento" name="documento" type="text" value="<?= htmlspecialchars($old['documento'] ?? ''); ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="email">E-mail</label>
                    <input class="form-control" id="email" name="email" type="email" value="<?= htmlspecialchars($old['email'] ?? ''); ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="telefone">Telefone</label>
                    <input class="form-control" id="telefone" name="telefone" type="text" value="<?= htmlspecialchars($old['telefone'] ?? ''); ?>">
                </div>

                <div class="col-12">
                    <label class="form-label" for="endereco">Endereço</label>
                    <input class="form-control" id="endereco" name="endereco" type="text" value="<?= htmlspecialchars($old['endereco'] ?? ''); ?>">
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a class="btn btn-outline-secondary" href="<?= url('/clientes'); ?>">Cancelar</a>
                <button class="btn btn-primary" type="submit">Salvar alterações</button>
            </div>
        </form>
    </div>
</div>
<?php $content = ob_get_clean(); ?>
<?php require dirname(__DIR__) . '/layouts/main.php'; ?>
