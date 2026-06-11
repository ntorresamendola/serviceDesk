<?php ob_start(); ?>
<?php // Detalhamento da ordem, com comentários e histórico relacionados. ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Ordem #<?= (int) $ordem['id']; ?></h1>
        <p class="text-muted mb-0"><?= htmlspecialchars($ordem['titulo']); ?></p>
    </div>
    <div class="d-flex gap-2">
        <?php if (in_array($perfil ?? null, ['administrador', 'tecnico'], true)): ?>
            <a class="btn btn-outline-primary" href="<?= url('/ordens/edit?id=' . (int) $ordem['id']); ?>">Editar</a>
        <?php endif; ?>
        <a class="btn btn-outline-secondary" href="<?= url('/ordens'); ?>">Voltar</a>
    </div>
</div>

<?php if ($message = flash('success')): ?>
    <div class="alert alert-success" data-auto-dismiss><?= htmlspecialchars($message); ?></div>
<?php endif; ?>

<?php if ($message = flash('error')): ?>
    <div class="alert alert-danger" data-auto-dismiss><?= htmlspecialchars($message); ?></div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card dashboard-panel">
            <div class="card-body">
                <h2 class="h5 mb-3">Descrição</h2>
                <p class="mb-0"><?= nl2br(htmlspecialchars($ordem['descricao'])); ?></p>
            </div>
        </div>

        <div class="card dashboard-panel mt-3">
            <div class="card-body">
                <h2 class="h5 mb-3">Anexos</h2>

                <?php // Os links apontam para uma rota protegida, não para storage direto. ?>
                <?php if (($anexos ?? []) === []): ?>
                    <p class="text-muted">Nenhum anexo enviado.</p>
                <?php else: ?>
                    <div class="status-list mb-4">
                        <?php foreach ($anexos as $anexo): ?>
                            <?php
                            $tamanho = (int) ($anexo['tamanho'] ?? 0);
                            $tamanhoFormatado = $tamanho >= 1048576
                                ? number_format($tamanho / 1048576, 1, ',', '.') . ' MB'
                                : number_format($tamanho / 1024, 1, ',', '.') . ' KB';
                            $canDeleteAttachment = ($perfil ?? null) === 'administrador'
                                || (
                                    in_array($perfil ?? null, ['tecnico', 'cliente'], true)
                                    && (int) ($anexo['usuario_id'] ?? 0) === (int) ($usuarioLogadoId ?? 0)
                                );
                            ?>
                            <div class="status-item">
                                <span class="status-dot bg-success"></span>
                                <div class="w-100">
                                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-1">
                                        <strong><?= htmlspecialchars($anexo['nome_original']); ?></strong>
                                        <small class="text-muted">
                                            <?= date('d/m/Y H:i', strtotime($anexo['created_at'])); ?>
                                        </small>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2 mb-2">
                                        <span class="badge text-bg-light border"><?= htmlspecialchars($tamanhoFormatado); ?></span>
                                        <span class="badge text-bg-light border">
                                            Enviado por <?= htmlspecialchars($anexo['usuario_nome']); ?>
                                        </span>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a class="btn btn-sm btn-outline-primary" href="<?= url('/ordens/anexos/download?id=' . (int) $anexo['id']); ?>">
                                            Baixar anexo
                                        </a>
                                        <?php if ($canDeleteAttachment): ?>
                                            <form action="<?= url('/ordens/anexos/delete'); ?>" method="post" onsubmit="return confirm('Tem certeza que deseja excluir este anexo? Esta ação é irreversível.');">
                                                <?= csrf_field(); ?>
                                                <input type="hidden" name="id" value="<?= (int) $anexo['id']; ?>">
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Excluir</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form action="<?= url('/ordens/anexos'); ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="ordem_servico_id" value="<?= (int) $ordem['id']; ?>">

                    <div class="mb-3">
                        <label class="form-label" for="arquivo">Novo anexo</label>
                        <input class="form-control" id="arquivo" name="arquivo" type="file" accept=".pdf,.png,.jpg,.jpeg,.txt,.docx,.xlsx" required>
                        <div class="form-text">PDF, PNG, JPG, TXT, DOCX ou XLSX, até 5 MB.</div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button class="btn btn-primary" type="submit">Enviar anexo</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card dashboard-panel mt-3">
            <div class="card-body">
                <h2 class="h5 mb-3">Comentários</h2>

                <?php if (($comentarios ?? []) === []): ?>
                    <p class="text-muted">Nenhum comentário registrado.</p>
                <?php else: ?>
                    <div class="status-list mb-4">
                        <?php foreach ($comentarios as $comentario): ?>
                            <?php
                            $perfilLabel = match ($comentario['usuario_perfil']) {
                                'administrador' => 'Administrador',
                                'tecnico' => 'Técnico',
                                'cliente' => 'Cliente',
                                default => ucfirst($comentario['usuario_perfil']),
                            };
                            $canManageComment = ($perfil ?? null) === 'administrador'
                                || (int) ($comentario['usuario_id'] ?? 0) === (int) ($usuarioLogadoId ?? 0);
                            ?>
                            <div class="status-item">
                                <span class="status-dot <?= $comentario['visibilidade'] === 'interna' ? 'bg-warning' : 'bg-primary'; ?>"></span>
                                <div class="w-100">
                                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-1">
                                        <strong><?= htmlspecialchars($comentario['usuario_nome']); ?></strong>
                                        <small class="text-muted">
                                            <?= date('d/m/Y H:i', strtotime($comentario['created_at'])); ?>
                                        </small>
                                    </div>
                                    <div class="mb-2">
                                        <span class="badge text-bg-light border"><?= htmlspecialchars($perfilLabel); ?></span>
                                        <span class="badge <?= $comentario['visibilidade'] === 'interna' ? 'text-bg-warning' : 'text-bg-info'; ?>">
                                            <?= htmlspecialchars($visibilidades[$comentario['visibilidade']] ?? $comentario['visibilidade']); ?>
                                        </span>
                                    </div>
                                    <p class="mb-0"><?= nl2br(htmlspecialchars($comentario['comentario'])); ?></p>

                                    <?php if ($canManageComment): ?>
                                        <div class="d-flex flex-wrap gap-2 mt-3">
                                            <a class="btn btn-sm btn-outline-primary" href="<?= url('/ordens/comment/edit?ordem_servico_id=' . (int) $ordem['id'] . '&id=' . (int) $comentario['id']); ?>">
                                                Editar
                                            </a>
                                            <form action="<?= url('/ordens/comment/delete'); ?>" method="post" onsubmit="return confirm('Tem certeza que deseja excluir este comentário? Esta ação é irreversível.');">
                                                <?= csrf_field(); ?>
                                                <input type="hidden" name="ordem_servico_id" value="<?= (int) $ordem['id']; ?>">
                                                <input type="hidden" name="id" value="<?= (int) $comentario['id']; ?>">
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Excluir</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form action="<?= url('/ordens/comment'); ?>" method="post">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="ordem_servico_id" value="<?= (int) $ordem['id']; ?>">

                    <div class="mb-3">
                        <label class="form-label" for="comentario">Novo comentário</label>
                        <textarea class="form-control" id="comentario" name="comentario" rows="4" required></textarea>
                    </div>

                    <?php if (in_array($perfil ?? null, ['administrador', 'tecnico'], true)): ?>
                        <div class="mb-3">
                            <label class="form-label" for="visibilidade">Visibilidade</label>
                            <select class="form-select" id="visibilidade" name="visibilidade">
                                <?php foreach ($visibilidades as $value => $label): ?>
                                    <option value="<?= htmlspecialchars($value); ?>"><?= htmlspecialchars($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-end">
                        <button class="btn btn-primary" type="submit">Adicionar comentário</button>
                    </div>
                </form>
            </div>
        </div>

        <?php if (in_array($perfil ?? null, ['administrador', 'tecnico'], true)): ?>
            <div class="card dashboard-panel mt-3">
                <div class="card-body">
                    <h2 class="h5 mb-3">Histórico de comentários</h2>

                    <?php if (($historicos ?? []) === []): ?>
                        <p class="text-muted mb-0">Nenhuma movimentação registrada.</p>
                    <?php else: ?>
                        <div class="status-list">
                            <?php foreach ($historicos as $historico): ?>
                                <div class="status-item">
                                    <span class="status-dot bg-secondary"></span>
                                    <div class="w-100">
                                        <div class="d-flex flex-wrap justify-content-between gap-2 mb-1">
                                            <strong><?= htmlspecialchars($historico['usuario_nome'] ?? 'Usuário'); ?></strong>
                                            <small class="text-muted">
                                                <?= date('d/m/Y H:i', strtotime($historico['created_at'])); ?>
                                            </small>
                                        </div>
                                        <div class="mb-2">
                                            <span class="badge text-bg-light border">
                                                <?= htmlspecialchars($acoesHistorico[$historico['acao']] ?? $historico['acao']); ?>
                                            </span>
                                            <span class="badge text-bg-light border">
                                                Autor original: <?= htmlspecialchars($historico['autor_original_nome'] ?? 'Usuário'); ?>
                                            </span>
                                        </div>
                                        <p class="mb-1">
                                            <strong>Antes:</strong>
                                            <?= nl2br(htmlspecialchars($historico['comentario_anterior'] ?: '-')); ?>
                                        </p>
                                        <p class="mb-0">
                                            <strong>Depois:</strong>
                                            <?= nl2br(htmlspecialchars($historico['comentario_novo'] ?: '-')); ?>
                                        </p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <div class="card dashboard-panel">
            <div class="card-body">
                <dl class="mb-0">
                    <dt>Cliente</dt>
                    <dd><?= htmlspecialchars($ordem['cliente_nome']); ?></dd>

                    <dt>Categoria</dt>
                    <dd><?= htmlspecialchars($ordem['categoria_nome']); ?></dd>

                    <dt>Técnico</dt>
                    <dd><?= htmlspecialchars($ordem['tecnico_nome'] ?: '-'); ?></dd>

                    <dt>Status</dt>
                    <dd><?= htmlspecialchars($statuses[$ordem['status']] ?? $ordem['status']); ?></dd>

                    <dt>Prioridade</dt>
                    <dd><?= htmlspecialchars($prioridades[$ordem['prioridade']] ?? $ordem['prioridade']); ?></dd>

                    <dt>Data de abertura</dt>
                    <dd><?= date('d/m/Y H:i', strtotime($ordem['data_abertura'])); ?></dd>

                    <dt>Data de conclusão</dt>
                    <dd><?= $ordem['data_conclusao'] ? date('d/m/Y H:i', strtotime($ordem['data_conclusao'])) : '-'; ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>
<?php $content = ob_get_clean(); ?>
<?php require dirname(__DIR__) . '/layouts/main.php'; ?>
