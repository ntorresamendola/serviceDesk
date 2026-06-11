<?php

namespace App\Core;

/**
 * Acessa método, caminho e parâmetros da requisição HTTP atual.
 *
 * A classe isola o acesso direto às superglobais e deixa o código mais fácil
 * de testar, ler e manter.
 */
class Request
{
    /**
     * Retorna o verbo HTTP da requisição atual.
     */
    public static function method(): string
    {
        return $_SERVER['REQUEST_METHOD'] ?? 'GET';
    }

    /**
     * Normaliza o caminho pedido, removendo o prefixo do script quando existe.
     */
    public static function path(): string
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $scriptName = dirname($_SERVER['SCRIPT_NAME'] ?? '');

        if ($scriptName !== '/' && str_starts_with($uri, $scriptName)) {
            $uri = substr($uri, strlen($scriptName));
        }

        return rtrim($uri, '/') ?: '/';
    }

    /**
     * Lê um valor vindo de POST ou GET, com valor padrão opcional.
     */
    public static function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }
}
