<?php ob_start(); ?>
<?php // Tela de autenticação do ServiceDesk, com branding e formulário de acesso. ?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="text-center mb-4">
            <h1 class="display-6 fw-semibold mb-2"><?= $_ENV['APP_NAME'] ?? 'ServiceDesk'; ?></h1>
            <p class="text-muted mb-0">
                <?= $_ENV['APP_DESCRIPTION'] ?? 'Aplicação web destinada ao gerenciamento de ordens de serviço em ambientes corporativos.'; ?>
            </p>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h4 mb-4">Acessar sistema</h2>
                <?php if ($message = flash('error')): ?>
                    <div class="alert alert-danger" data-auto-dismiss>
                        <?= htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                <?php if ($message = flash('success')): ?>
                    <div class="alert alert-success" data-auto-dismiss>
                        <?= htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                <form action="<?= url('/login'); ?>" method="post">
                    <?= csrf_field(); ?>
                    <div class="mb-3">
                        <label class="form-label" for="email">E-mail</label>
                        <input class="form-control" id="email" name="email" type="email" autocomplete="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="senha">Senha</label>
                        <input class="form-control" id="senha" name="senha" type="password" autocomplete="current-password" required>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Entrar</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php $content = ob_get_clean(); ?>
<?php require dirname(__DIR__) . '/layouts/auth.php'; ?>
