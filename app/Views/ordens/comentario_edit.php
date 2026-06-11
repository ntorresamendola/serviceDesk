<?php ob_start(); ?>
<?php // Formulário dedicado à edição de um comentário já existente. ?>
<?php $podeEditarVisibilidade = in_array($perfil ?? null, ['administrador', 'tecnico'], true); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Editar comentário</h1>
        <p class="text-muted mb-0">Ordem #<?= (int) $ordem['id']; ?> - <?= htmlspecialchars($ordem['titulo']); ?></p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= url('/ordens/show?id=' . (int) $ordem['id']); ?>">Voltar</a>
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
        <form action="<?= url('/ordens/comment/update'); ?>" method="post">
            <?= csrf_field(); ?>
            <input type="hidden" name="id" value="<?= (int) ($comentario['id'] ?? 0); ?>">
            <input type="hidden" name="ordem_servico_id" value="<?= (int) $ordem['id']; ?>">

            <div class="mb-3">
                <label class="form-label">Autor</label>
                <input class="form-control" type="text" value="<?= htmlspecialchars($comentario['usuario_nome'] ?? ''); ?>" disabled>
            </div>

            <div class="mb-3">
                <label class="form-label" for="comentario">Comentário</label>
                <textarea class="form-control" id="comentario" name="comentario" rows="6" required><?= htmlspecialchars($old['comentario'] ?? $comentario['comentario'] ?? ''); ?></textarea>
            </div>

            <?php if ($podeEditarVisibilidade): ?>
                <div class="mb-3">
                    <label class="form-label" for="visibilidade">Visibilidade</label>
                    <select class="form-select" id="visibilidade" name="visibilidade">
                        <?php foreach ($visibilidades as $value => $label): ?>
                            <option value="<?= htmlspecialchars($value); ?>" <?= ($old['visibilidade'] ?? $comentario['visibilidade'] ?? 'publica') === $value ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php else: ?>
                <input type="hidden" name="visibilidade" value="publica">
            <?php endif; ?>

            <div class="d-flex justify-content-end gap-2">
                <a class="btn btn-outline-secondary" href="<?= url('/ordens/show?id=' . (int) $ordem['id']); ?>">Cancelar</a>
                <button class="btn btn-primary" type="submit">Salvar comentário</button>
            </div>
        </form>
    </div>
</div>

<?php $content = ob_get_clean(); ?>
<?php require dirname(__DIR__) . '/layouts/main.php'; ?>
