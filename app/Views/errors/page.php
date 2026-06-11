<?php
/** @var int $code */
/** @var string $pageTitle */
/** @var string $pageMessage */
/** @var array $extra */

use App\Core\Auth;

?>
<!doctype html>
<?php // Página de erro amigável usada para respostas 403, 404, 419 e 500. ?>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle); ?> - <?= htmlspecialchars($_ENV['APP_NAME'] ?? 'ServiceDesk'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= url('/assets/css/app.css'); ?>" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4 p-md-5 text-center">
                        <div class="display-5 fw-semibold mb-3"><?= (int) $code; ?></div>
                        <h1 class="h3 mb-3"><?= htmlspecialchars($pageTitle); ?></h1>
                        <p class="text-muted mb-4"><?= htmlspecialchars($pageMessage); ?></p>

                        <?php if (!empty($extra['details'] ?? null)): ?>
                            <p class="small text-muted mb-4"><?= htmlspecialchars((string) $extra['details']); ?></p>
                        <?php endif; ?>

                        <?php $isAutenticado = Auth::check(); ?>
                        <?php $acaoPrincipal = $isAutenticado ? url('/dashboard') : url('/login'); ?>
                        <?php $textoAcaoPrincipal = $isAutenticado ? 'Ir para o dashboard' : 'Ir para o login'; ?>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <a class="btn btn-primary" href="<?= $acaoPrincipal; ?>"><?= $textoAcaoPrincipal; ?></a>
                            <a class="btn btn-outline-secondary" href="<?= url('/'); ?>">Página inicial</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
