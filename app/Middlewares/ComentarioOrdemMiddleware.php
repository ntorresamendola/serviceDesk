<?php

namespace App\Middlewares;

use App\Core\Auth;
use App\Core\ErrorPage;
use App\Core\Logger;
use App\Core\Request;
use App\Models\ComentarioOrdem;

/**
 * Faz a checagem antecipada de autorização para edição e exclusão de comentários.
 *
 * A regra de negócio continua no controller, mas esta camada bloqueia a rota
 * antes de chegar nela quando o usuário já não pode manipular o comentário.
 */
class ComentarioOrdemMiddleware
{
    /**
     * Permite a rota apenas para administrador ou autor do comentário.
     */
    public static function handle(): void
    {
        if (!Auth::check()) {
            header('Location: ' . url('/login'));
            exit;
        }

        $ordemId = (int) Request::input('ordem_servico_id');
        $comentarioId = (int) Request::input('id');

        if ($ordemId <= 0 || $comentarioId <= 0) {
            Logger::log('warning', 'Requisição inválida para comentário', [
                'ordem_servico_id' => $ordemId,
                'comentario_id' => $comentarioId,
            ]);

            ErrorPage::render(
                404,
                'Comentário não encontrado',
                'O comentário solicitado não foi localizado.'
            );
        }

        $comentario = (new ComentarioOrdem())->findInOrder($comentarioId, $ordemId);

        if (!$comentario) {
            Logger::log('warning', 'Comentário não encontrado no middleware', [
                'ordem_servico_id' => $ordemId,
                'comentario_id' => $comentarioId,
            ]);

            ErrorPage::render(
                404,
                'Comentário não encontrado',
                'O comentário solicitado não foi localizado.'
            );
        }

        if (Auth::perfil() === 'administrador') {
            return;
        }

        $usuarioId = (int) (Auth::user()['id'] ?? 0);

        if ((int) ($comentario['usuario_id'] ?? 0) === $usuarioId) {
            return;
        }

        Logger::log('warning', 'Tentativa de acesso não autorizado a comentário', [
            'ordem_servico_id' => $ordemId,
            'comentario_id' => $comentarioId,
            'usuario_id' => $usuarioId,
            'perfil' => Auth::perfil(),
        ]);

        ErrorPage::render(
            403,
            'Acesso negado',
            'Você não tem permissão para editar ou excluir este comentário.'
        );
    }
}
