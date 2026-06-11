<?php

/**
 * Consulta permissões de alto nível com base no perfil autenticado.
 *
 * O helper é usado pelas views para esconder ou exibir ações sem precisar
 * repetir a lógica de autorização em cada tela.
 */
function can(string $permission): bool
{
    $perfil = \App\Core\Auth::perfil();

    $permissions = [
        'administrador' => ['usuarios.*', 'clientes.*', 'categorias.*', 'ordens.*', 'dashboard.view'],
        'tecnico' => ['ordens.view_assigned', 'ordens.update_status', 'ordens.comment'],
        'cliente' => ['ordens.create', 'ordens.view_own'],
    ];

    return in_array($permission, $permissions[$perfil] ?? [], true)
        || in_array(strtok($permission, '.') . '.*', $permissions[$perfil] ?? [], true);
}
