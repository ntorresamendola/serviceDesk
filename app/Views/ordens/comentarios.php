<?php ob_start(); ?>
<h2 class="h5 mb-3">Comentários da ordem</h2>
<?php $content = ob_get_clean(); ?>
<?php require dirname(__DIR__) . '/layouts/main.php'; ?>
