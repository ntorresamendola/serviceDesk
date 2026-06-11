<?php

namespace App\Core;

use PDOException;

/**
 * Base dos controllers da aplicação.
 *
 * Reúne comportamentos compartilhados de renderização de views e redirecionamento,
 * reduzindo duplicação entre as ações dos controllers concretos.
 */
abstract class Controller
{
    /**
     * Renderiza uma view passando os dados informados.
     */
    protected function view(string $view, array $data = []): void
    {
        extract($data);

        require dirname(__DIR__) . "/Views/{$view}.php";
    }

    /**
     * Redireciona o usuário para outra rota da aplicação.
     */
    protected function redirect(string $path): void
    {
        header('Location: ' . url($path));
        exit;
    }

    /**
     * Traduza uma falha de banco para uma mensagem mais útil ao usuário.
     *
     * O método também registra o erro para análise posterior no log local.
     */
    protected function databaseErrorMessage(PDOException $exception, string $contexto, string $fallback = 'Não foi possível concluir a operação.'): string
    {
        Logger::exception($exception, ['contexto' => $contexto]);

        $sqlState = (string) $exception->getCode();
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);

        return match (true) {
            $driverCode === 1062 => 'Já existe um registro com esses dados.',
            in_array($driverCode, [1451, 1452], true) => 'Não foi possível concluir a operação porque existem vínculos com outros registros.',
            $sqlState === '23000' => 'Não foi possível concluir a operação por violação de integridade no banco.',
            $sqlState === '22001' => 'Algum campo ultrapassa o tamanho máximo permitido.',
            default => $fallback,
        };
    }
}
