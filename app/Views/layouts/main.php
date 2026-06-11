<!doctype html>
<?php // Layout principal das telas internas autenticadas. ?>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $_ENV['APP_NAME'] ?? 'Sistema de Ordens de Serviço'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= url('/assets/css/app.css'); ?>" rel="stylesheet">
</head>
<body>
    <?php require __DIR__ . '/header.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <?php require __DIR__ . '/sidebar.php'; ?>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <?= $content ?? ''; ?>
            </main>
        </div>
    </div>

    <?php require __DIR__ . '/footer.php'; ?>
</body>
</html>
