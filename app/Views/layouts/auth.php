<!doctype html>
<?php // Layout minimalista usado pelas telas públicas de autenticação. ?>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $_ENV['APP_NAME'] ?? 'Sistema de Ordens de Serviço'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= url('/assets/css/app.css'); ?>" rel="stylesheet">
</head>
<body>
    <main class="container py-5">
        <?= $content ?? ''; ?>
    </main>
</body>
</html>
