<?php

use App\Core\Request;
use App\Core\ErrorHandler;
use App\Core\Session;

require dirname(__DIR__) . '/vendor/autoload.php';

if (file_exists(dirname(__DIR__) . '/.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
    $dotenv->load();
}

$_ENV['APP_NAME'] = $_ENV['APP_NAME'] ?? 'ServiceDesk';
$_ENV['APP_DESCRIPTION'] = $_ENV['APP_DESCRIPTION'] ?? 'Aplicação web destinada ao gerenciamento de ordens de serviço em ambientes corporativos.';

date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'America/Sao_Paulo');

ErrorHandler::register();
Session::start();

$router = require dirname(__DIR__) . '/config/routes.php';
$router->dispatch(Request::method(), Request::path());
