<?php

use App\Controllers\AuthController;
use App\Controllers\CategoriaController;
use App\Controllers\ClienteController;
use App\Controllers\DashboardController;
use App\Controllers\OrdemServicoController;
use App\Controllers\RelatorioController;
use App\Controllers\UsuarioController;
use App\Core\Router;

$router = new Router();

$router->get('/', [AuthController::class, 'login']);
$router->get('/login', [AuthController::class, 'login']);
$router->post('/login', [AuthController::class, 'authenticate']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth']);

$router->get('/dashboard', [DashboardController::class, 'index'], [
    'auth',
    'perfil' => ['administrador', 'tecnico', 'cliente'],
]);
$router->get('/dashboard/graficos', [DashboardController::class, 'charts'], [
    'auth',
    'perfil' => ['administrador', 'tecnico', 'cliente'],
]);

$router->get('/relatorios', [RelatorioController::class, 'index'], ['auth', 'perfil' => ['administrador']]);

$router->get('/clientes', [ClienteController::class, 'index'], ['auth', 'perfil' => ['administrador']]);
$router->get('/clientes/create', [ClienteController::class, 'create'], ['auth', 'perfil' => ['administrador']]);
$router->post('/clientes', [ClienteController::class, 'store'], ['auth', 'perfil' => ['administrador']]);
$router->post('/clientes/update', [ClienteController::class, 'update'], ['auth', 'perfil' => ['administrador']]);
$router->get('/clientes/edit', [ClienteController::class, 'edit'], ['auth', 'perfil' => ['administrador']]);
$router->get('/clientes/show', [ClienteController::class, 'show'], ['auth', 'perfil' => ['administrador']]);
$router->post('/clientes/delete', [ClienteController::class, 'destroy'], ['auth', 'perfil' => ['administrador']]);

$router->get('/usuarios', [UsuarioController::class, 'index'], ['auth', 'perfil' => ['administrador']]);
$router->get('/usuarios/create', [UsuarioController::class, 'create'], ['auth', 'perfil' => ['administrador']]);
$router->post('/usuarios', [UsuarioController::class, 'store'], ['auth', 'perfil' => ['administrador']]);
$router->post('/usuarios/update', [UsuarioController::class, 'update'], ['auth', 'perfil' => ['administrador']]);
$router->post('/usuarios/toggle-status', [UsuarioController::class, 'toggleStatus'], ['auth', 'perfil' => ['administrador']]);
$router->post('/usuarios/delete', [UsuarioController::class, 'destroy'], ['auth', 'perfil' => ['administrador']]);
$router->get('/usuarios/edit', [UsuarioController::class, 'edit'], ['auth', 'perfil' => ['administrador']]);
$router->get('/usuarios/show', [UsuarioController::class, 'show'], ['auth', 'perfil' => ['administrador']]);

$router->get('/categorias', [CategoriaController::class, 'index'], ['auth', 'perfil' => ['administrador']]);
$router->get('/categorias/create', [CategoriaController::class, 'create'], ['auth', 'perfil' => ['administrador']]);
$router->post('/categorias', [CategoriaController::class, 'store'], ['auth', 'perfil' => ['administrador']]);
$router->post('/categorias/update', [CategoriaController::class, 'update'], ['auth', 'perfil' => ['administrador']]);
$router->post('/categorias/toggle-status', [CategoriaController::class, 'toggleStatus'], ['auth', 'perfil' => ['administrador']]);
$router->get('/categorias/edit', [CategoriaController::class, 'edit'], ['auth', 'perfil' => ['administrador']]);

$router->get('/ordens', [OrdemServicoController::class, 'index'], [
    'auth',
    'perfil' => ['administrador', 'tecnico', 'cliente'],
]);
$router->get('/ordens/create', [OrdemServicoController::class, 'create'], [
    'auth',
    'perfil' => ['administrador', 'cliente'],
]);
$router->post('/ordens', [OrdemServicoController::class, 'store'], [
    'auth',
    'perfil' => ['administrador', 'cliente'],
]);
$router->post('/ordens/update', [OrdemServicoController::class, 'update'], [
    'auth',
    'perfil' => ['administrador', 'tecnico'],
]);
$router->post('/ordens/comment', [OrdemServicoController::class, 'storeComment'], [
    'auth',
    'perfil' => ['administrador', 'tecnico', 'cliente'],
]);
$router->post('/ordens/anexos', [OrdemServicoController::class, 'storeAttachment'], [
    'auth',
    'perfil' => ['administrador', 'tecnico', 'cliente'],
]);
$router->get('/ordens/anexos/download', [OrdemServicoController::class, 'downloadAttachment'], [
    'auth',
    'perfil' => ['administrador', 'tecnico', 'cliente'],
]);
$router->post('/ordens/anexos/delete', [OrdemServicoController::class, 'destroyAttachment'], [
    'auth',
    'perfil' => ['administrador', 'tecnico', 'cliente'],
]);
$router->get('/ordens/comment/edit', [OrdemServicoController::class, 'editComment'], ['auth', 'comentario']);
$router->post('/ordens/comment/update', [OrdemServicoController::class, 'updateComment'], ['auth', 'comentario']);
$router->post('/ordens/comment/delete', [OrdemServicoController::class, 'destroyComment'], ['auth', 'comentario']);
$router->get('/ordens/edit', [OrdemServicoController::class, 'edit'], [
    'auth',
    'perfil' => ['administrador', 'tecnico'],
]);
$router->get('/ordens/show', [OrdemServicoController::class, 'show'], [
    'auth',
    'perfil' => ['administrador', 'tecnico', 'cliente'],
]);

return $router;
