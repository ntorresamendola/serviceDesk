<?php

/**
 * Monta URLs absolutas da aplicação a partir do `APP_URL`.
 *
 * Isso evita espalhar concatenação manual de base URL em views e controllers.
 */
function url(string $path = ''): string
{
    $baseUrl = rtrim($_ENV['APP_URL'] ?? '', '/');
    $path = '/' . ltrim($path, '/');

    return $baseUrl . $path;
}
