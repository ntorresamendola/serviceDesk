<?php

/**
 * Gerencia mensagens temporárias exibidas após redirecionamentos.
 *
 * Também expõe o helper `csrf_field()` para manter os formulários protegidos
 * sem repetir a montagem do campo hidden em várias views.
 */
function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }

    $message = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);

    return $message;
}

/**
 * Retorna o campo hidden com o token CSRF pronto para uso em formulários.
 */
function csrf_field(): string
{
    return \App\Core\Csrf::field();
}
