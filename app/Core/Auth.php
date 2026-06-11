<?php

namespace App\Core;

/**
 * Centraliza leituras relacionadas ao usuário autenticado na sessão.
 *
 * A classe evita espalhar acesso direto a `$_SESSION` pelo projeto e mantém
 * a intenção das chamadas mais clara nos controllers, middlewares e views.
 */
class Auth
{
    /**
     * Indica se existe um usuário autenticado na sessão atual.
     */
    public static function check(): bool
    {
        return Session::get('usuario') !== null;
    }

    /**
     * Retorna os dados do usuário autenticado, quando houver.
     */
    public static function user(): ?array
    {
        return Session::get('usuario');
    }

    /**
     * Retorna o perfil do usuário autenticado, ou `null` se não houver sessão.
     */
    public static function perfil(): ?string
    {
        return self::user()['perfil'] ?? null;
    }
}
