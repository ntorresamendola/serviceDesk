<?php

namespace App\Core;

use App\Middlewares\AuthMiddleware;
use App\Middlewares\ComentarioOrdemMiddleware;
use App\Middlewares\PerfilMiddleware;

/**
 * Router simples baseado em mapa de rotas e middlewares.
 *
 * Ele recebe o método e o caminho da requisição, valida CSRF para POST e
 * depois executa os middlewares antes de chamar o controller correspondente.
 */
class Router
{
    private array $routes = [];

    /**
     * Registra uma rota GET.
     */
    public function get(string $path, array $action, array $middlewares = []): void
    {
        $this->add('GET', $path, $action, $middlewares);
    }

    /**
     * Registra uma rota POST.
     */
    public function post(string $path, array $action, array $middlewares = []): void
    {
        $this->add('POST', $path, $action, $middlewares);
    }

    /**
     * Guarda a definição da rota internamente.
     */
    private function add(string $method, string $path, array $action, array $middlewares = []): void
    {
        $this->routes[$method][$path] = [
            'action' => $action,
            'middlewares' => $middlewares,
        ];
    }

    /**
     * Localiza a rota e executa middlewares e controller.
     */
    public function dispatch(string $method, string $path): void
    {
        $path = rtrim($path, '/') ?: '/';
        $route = $this->routes[$method][$path] ?? null;

        if (!$route) {
            Logger::log('warning', 'Rota não encontrada', [
                'method' => $method,
                'path' => $path,
            ]);

            ErrorPage::render(
                404,
                'Página não encontrada',
                'A página solicitada não existe ou foi movida.'
            );
        }

        if ($method === 'POST' && !Csrf::validate($_POST[Csrf::fieldName()] ?? null)) {
            Logger::log('warning', 'Falha de CSRF', [
                'method' => $method,
                'path' => $path,
            ]);

            ErrorPage::render(
                419,
                'Sessão expirada',
                'O formulário enviado não é mais válido. Atualize a página e tente novamente.'
            );
        }

        $this->runMiddlewares($route['middlewares']);

        $action = $route['action'];
        [$controller, $methodName] = $action;
        (new $controller())->{$methodName}();
    }

    /**
     * Executa a cadeia de middlewares registrada para a rota.
     */
    private function runMiddlewares(array $middlewares): void
    {
        foreach ($middlewares as $middleware => $params) {
            if (is_int($middleware)) {
                $middleware = $params;
                $params = [];
            }

            match ($middleware) {
                'auth' => AuthMiddleware::handle(),
                'comentario' => ComentarioOrdemMiddleware::handle(),
                'perfil' => PerfilMiddleware::handle((array) $params),
                default => null,
            };
        }
    }
}
