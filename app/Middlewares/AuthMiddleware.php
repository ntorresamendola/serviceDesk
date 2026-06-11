<?php

namespace App\Middlewares;

use App\Core\Auth;

/**
 * Garante que a rota só será acessada por usuários autenticados.
 */
class AuthMiddleware
{
    /**
     * Redireciona para a tela de login quando não houver sessão ativa.
     */
    public static function handle(): void
    {
        if (!Auth::check()) {
            header('Location: ' . url('/login'));
            exit;
        }
    }
}
