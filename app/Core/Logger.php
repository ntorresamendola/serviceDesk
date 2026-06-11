<?php

namespace App\Core;

use Throwable;

/**
 * Escreve logs de aplicação em `storage/logs`.
 *
 * A classe mantém um formato simples e previsível para facilitar auditoria e
 * depuração sem depender de extensões externas.
 */
class Logger
{
    /**
     * Registra uma mensagem estruturada no arquivo de log do dia.
     *
     * O caminho principal continua sendo `storage/logs`, mas a escrita nunca
     * pode derrubar a aplicação. Se o volume ainda não estiver gravável no
     * container, o método faz um fallback silencioso para o log padrão do PHP.
     */
    public static function log(string $level, string $message, array $context = []): void
    {
        $logDir = dirname(__DIR__, 2) . '/storage/logs';

        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }

        $contextJson = $context !== [] ? json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
        $line = sprintf(
            "[%s] %s: %s%s%s",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            $message,
            $contextJson !== '' ? ' | ' : '',
            $contextJson
        );

        $logFile = $logDir . '/app-' . date('Y-m-d') . '.log';

        if (@file_put_contents($logFile, $line . PHP_EOL, FILE_APPEND | LOCK_EX) !== false) {
            return;
        }

        error_log($line);
    }

    /**
     * Registra uma exceção com rastreio resumido.
     */
    public static function exception(Throwable $throwable, array $context = []): void
    {
        self::log('error', $throwable->getMessage(), array_merge($context, [
            'exception' => $throwable::class,
            'file' => $throwable->getFile(),
            'line' => $throwable->getLine(),
        ]));
    }
}
