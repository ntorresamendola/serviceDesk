<?php

namespace App\Core;

use Throwable;

/**
 * Instala tratamento global para exceções e erros fatais.
 */
class ErrorHandler
{
    /**
     * Registra handlers globais usados pela aplicação.
     */
    public static function register(): void
    {
        set_exception_handler([self::class, 'handleException']);
        set_error_handler([self::class, 'handleError']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    /**
     * Trata exceções não capturadas em qualquer ponto da aplicação.
     */
    public static function handleException(Throwable $throwable): void
    {
        Logger::exception($throwable, ['source' => 'uncaught_exception']);
        ErrorPage::render(
            500,
            'Erro interno',
            'Ocorreu um erro inesperado. A ocorrência foi registrada para análise.'
        );
    }

    /**
     * Converte erros PHP em exceções para manter o fluxo de tratamento único.
     */
    public static function handleError(int $severity, string $message, string $file, int $line): bool
    {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        throw new \ErrorException($message, 0, $severity, $file, $line);
    }

    /**
     * Captura falhas fatais antes que o processo termine sem registro.
     */
    public static function handleShutdown(): void
    {
        $error = error_get_last();

        if ($error === null) {
            return;
        }

        $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];

        if (!in_array($error['type'], $fatalTypes, true)) {
            return;
        }

        Logger::log('error', $error['message'], [
            'source' => 'shutdown',
            'file' => $error['file'] ?? '',
            'line' => $error['line'] ?? 0,
        ]);

        if (!headers_sent()) {
            ErrorPage::render(
                500,
                'Erro interno',
                'Ocorreu uma falha inesperada. A ocorrência foi registrada para análise.'
            );
        }
    }
}
