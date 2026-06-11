<?php ob_start(); ?>
<?php // Formulário de abertura de nova ordem de serviço. ?>
<?php $isCliente = ($perfil ?? null) === 'cliente'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Nova ordem de serviço</h1>
        <p class="text-muted mb-0">Registre a solicitação para acompanhamento do atendimento.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= url('/ordens'); ?>">Voltar</a>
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
        <form action="<?= url('/ordens'); ?>" method="post">
            <?= csrf_field(); ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="cliente_id">Cliente</label>
                    <?php if ($isCliente): ?>
                        <input type="hidden" name="cliente_id" value="<?= (int) ($clienteLogado['id'] ?? 0); ?>">
                        <input class="form-control" type="text" value="<?= htmlspecialchars($clienteLogado['nome'] ?? 'Cliente não vinculado'); ?>" disabled>
                    <?php else: ?>
                        <select class="form-select" id="cliente_id" name="cliente_id" required>
                            <option value="">Selecione</option>
                            <?php foreach ($clientes as $cliente): ?>
                                <option value="<?= (int) $cliente['id']; ?>" <?= (int) ($old['cliente_id'] ?? 0) === (int) $cliente['id'] ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($cliente['nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="categoria_id">Categoria</label>
                    <select class="form-select" id="categoria_id" name="categoria_id" required>
                        <option value="">Selecione</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?= (int) $categoria['id']; ?>" <?= (int) ($old['categoria_id'] ?? 0) === (int) $categoria['id'] ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($categoria['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if (!$isCliente): ?>
                    <div class="col-md-4">
                        <label class="form-label" for="tecnico_id">Técnico</label>
                        <select class="form-select" id="tecnico_id" name="tecnico_id">
                            <option value="">Sem atribuição</option>
                            <?php foreach ($tecnicos as $tecnico): ?>
                                <option value="<?= (int) $tecnico['id']; ?>" <?= (int) ($old['tecnico_id'] ?? 0) === (int) $tecnico['id'] ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($tecnico['nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label" for="status">Status</label>
                        <select class="form-select" id="status" name="status">
                            <?php foreach ($statuses as $value => $label): ?>
                                <option value="<?= htmlspecialchars($value); ?>" <?= ($old['status'] ?? 'aberta') === $value ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label" for="prioridade">Prioridade</label>
                        <select class="form-select" id="prioridade" name="prioridade">
                            <?php foreach ($prioridades as $value => $label): ?>
                                <option value="<?= htmlspecialchars($value); ?>" <?= ($old['prioridade'] ?? 'media') === $value ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php else: ?>
                    <input type="hidden" name="status" value="aberta">
                    <input type="hidden" name="prioridade" value="media">
                <?php endif; ?>

                <div class="col-12">
                    <label class="form-label" for="titulo">Título</label>
                    <input class="form-control" id="titulo" name="titulo" type="text" maxlength="160" value="<?= htmlspecialchars($old['titulo'] ?? ''); ?>" required>
                </div>

                <div class="col-12">
                    <label class="form-label" for="descricao">Descrição</label>
                    <textarea class="form-control" id="descricao" name="descricao" rows="5" required><?= htmlspecialchars($old['descricao'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a class="btn btn-outline-secondary" href="<?= url('/ordens'); ?>">Cancelar</a>
                <button class="btn btn-primary" type="submit">Salvar ordem</button>
            </div>
        </form>
    </div>
</div>

<?php $content = ob_get_clean(); ?>
<?php require dirname(__DIR__) . '/layouts/main.php'; ?>
