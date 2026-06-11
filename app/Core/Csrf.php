<?php

namespace App\Core;

/**
 * Gera, persiste e valida tokens CSRF para formulários sensíveis.
 *
 * A proteção é centralizada para que qualquer view possa incluir o mesmo
 * helper e o Router possa validar automaticamente requisições POST.
 */
class Csrf
{
    private const SESSION_KEY = '_csrf_token';
    private const FIELD_NAME = '_csrf';

    /**
     * Retorna o token atual da sessão ou cria um novo, se ainda não existir.
     */
    public static function token(): string
    {
        $token = Session::get(self::SESSION_KEY);

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Session::set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    /**
     * Monta o campo hidden que deve ser inserido em formulários POST.
     */
    public static function field(): string
    {
        return sprintf(
            '<input type="hidden" name="%s" value="%s">',
            self::FIELD_NAME,
            htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8')
        );
    }

    /**
     * Compara o token enviado com o token armazenado na sessão.
     */
    public static function validate(?string $token): bool
    {
        $sessionToken = Session::get(self::SESSION_KEY);

        return is_string($token)
            && is_string($sessionToken)
            && hash_equals($sessionToken, $token);
    }

    /**
     * Remove o token da sessão, útil após regeneração de sessão ou logout.
     */
    public static function forget(): void
    {
        Session::remove(self::SESSION_KEY);
    }

    /**
     * Retorna o nome do campo utilizado pelos formulários.
     */
    public static function fieldName(): string
    {
        return self::FIELD_NAME;
    }
}
