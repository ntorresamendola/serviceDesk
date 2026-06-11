<?php ob_start(); ?>
<?php // Formulário de edição e status da categoria. ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Editar categoria</h1>
        <p class="text-muted mb-0">Atualize nome, descrição e disponibilidade da categoria.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= url('/categorias'); ?>">Voltar</a>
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
        <form action="<?= url('/categorias/update'); ?>" method="post">
            <?= csrf_field(); ?>
            <input type="hidden" name="id" value="<?= (int) ($categoria['id'] ?? 0); ?>">

            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label" for="nome">Nome</label>
                    <input class="form-control" id="nome" name="nome" type="text" value="<?= htmlspecialchars($old['nome'] ?? ''); ?>" maxlength="100" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="ativo">Status</label>
                    <select class="form-select" id="ativo" name="ativo">
                        <option value="1" <?= (int) ($old['ativo'] ?? 1) === 1 ? 'selected' : ''; ?>>Ativa</option>
                        <option value="0" <?= (int) ($old['ativo'] ?? 1) === 0 ? 'selected' : ''; ?>>Inativa</option>
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label" for="descricao">Descrição</label>
                    <textarea class="form-control" id="descricao" name="descricao" rows="4"><?= htmlspecialchars($old['descricao'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a class="btn btn-outline-secondary" href="<?= url('/categorias'); ?>">Cancelar</a>
                <button class="btn btn-primary" type="submit">Salvar alterações</button>
            </div>
        </form>
    </div>
</div>
<?php $content = ob_get_clean(); ?>
<?php require dirname(__DIR__) . '/layouts/main.php'; ?>
