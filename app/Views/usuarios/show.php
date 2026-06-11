<?php ob_start(); ?>
<?php // Tela de consulta resumida do usuário para uso administrativo. ?>
<h1 class="h3 mb-4">Detalhes do usuário</h1>
<?php $content = ob_get_clean(); ?>
<?php require dirname(__DIR__) . '/layouts/main.php'; ?>
