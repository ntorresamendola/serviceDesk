<?php

namespace App\Core;

use PDO;
use PDOException;

/**
 * Encapsula a conexão PDO com o MySQL.
 *
 * Mantém a configuração de acesso ao banco em um único ponto e já define
 * comportamento padrão de erro e de fetch para o restante da aplicação.
 */
class Database
{
    private PDO $connection;

    /**
     * Abre a conexão usando as variáveis de ambiente da aplicação.
     */
    public function __construct()
    {
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $port = $_ENV['DB_PORT'] ?? '3306';
        $database = $_ENV['DB_DATABASE'] ?? '';
        $username = $_ENV['DB_USERNAME'] ?? 'root';
        $password = $_ENV['DB_PASSWORD'] ?? '';

        $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

        try {
            $this->connection = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $exception) {
            Logger::exception($exception, ['contexto' => 'conexao_com_banco']);
            ErrorPage::render(
                500,
                'Falha na conexão',
                'Não foi possível conectar ao banco de dados neste momento.'
            );
        }
    }

    /**
     * Expõe a conexão PDO para consultas e transações.
     */
    public function getConnection(): PDO
    {
        return $this->connection;
    }
}
