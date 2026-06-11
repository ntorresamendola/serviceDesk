<?php

namespace App\Core;

/**
 * Encapsula o ciclo de vida da sessão PHP da aplicação.
 *
 * A classe centraliza start, leitura, escrita e destruição da sessão para que
 * os demais componentes não precisem repetir regras de baixo nível.
 */
class Session
{
    /**
     * Inicia a sessão usando o nome configurado no ambiente.
     */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_name($_ENV['SESSION_NAME'] ?? 'ordens_servico_session');
            session_start();
        }
    }

    /**
     * Lê um valor da sessão.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Define um valor na sessão.
     */
    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    /**
     * Remove uma chave específica da sessão.
     */
    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Destrói completamente a sessão atual e o cookie correspondente.
     */
    public static function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }
}
