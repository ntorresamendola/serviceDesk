<?php

namespace App\Middlewares;

use App\Core\Auth;
use App\Core\ErrorPage;
use App\Core\Logger;

/**
 * Valida se o perfil autenticado pertence ao conjunto permitido pela rota.
 */
class PerfilMiddleware
{
    /**
     * Interrompe o fluxo quando o perfil do usuário não está autorizado.
     */
    public static function handle(array $perfisPermitidos): void
    {
        if (!Auth::check()) {
            header('Location: ' . url('/login'));
            exit;
        }

        if (!in_array(Auth::perfil(), $perfisPermitidos, true)) {
            Logger::log('warning', 'Acesso negado por perfil', [
                'perfil' => Auth::perfil(),
                'usuario_id' => (int) (Auth::user()['id'] ?? 0),
            ]);

            ErrorPage::render(
                403,
                'Acesso negado',
                'Você não tem permissão para acessar esta área.'
            );
        }
    }
}
