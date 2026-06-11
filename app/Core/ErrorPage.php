<?php

namespace App\Core;

/**
 * Renderiza páginas de erro padronizadas da aplicação.
 */
class ErrorPage
{
    /**
     * Mostra uma página amigável para o status HTTP informado.
     */
    public static function render(int $statusCode, string $title, string $message, array $data = []): void
    {
        http_response_code($statusCode);

        $code = $statusCode;
        $pageTitle = $title;
        $pageMessage = $message;
        $extra = $data;

        require dirname(__DIR__) . '/Views/errors/page.php';
        exit;
    }
}
