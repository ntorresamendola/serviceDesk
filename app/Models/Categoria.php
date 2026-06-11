<?php

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Encapsula consultas e persistência das categorias de serviço.
 */
class Categoria extends Model
{
    protected string $table = 'categorias';

    /**
     * Lista todas as categorias, ativas e inativas.
     */
    public function all(): array
    {
        $sql = "SELECT id, nome, descricao, ativo, created_at
                FROM {$this->table}
                ORDER BY nome";

        $statement = $this->database->getConnection()->query($sql);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lista apenas as categorias ativas.
     */
    public function active(): array
    {
        $sql = "SELECT id, nome FROM {$this->table} WHERE ativo = 1 ORDER BY nome";
        $statement = $this->database->getConnection()->query($sql);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Busca uma categoria pelo identificador.
     */
    public function find(int $id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id LIMIT 1";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $categoria = $statement->fetch(PDO::FETCH_ASSOC);

        return $categoria ?: null;
    }

    /**
     * Verifica duplicidade de nome, opcionalmente ignorando um registro.
     */
    public function nameExists(string $nome, ?int $ignoreId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE nome = :nome";

        if ($ignoreId !== null) {
            $sql .= " AND id <> :ignore_id";
        }

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':nome', $nome);

        if ($ignoreId !== null) {
            $statement->bindValue(':ignore_id', $ignoreId, PDO::PARAM_INT);
        }

        $statement->execute();

        return (int) $statement->fetchColumn() > 0;
    }

    /**
     * Cria uma nova categoria.
     */
    public function create(array $data): bool
    {
        $sql = "INSERT INTO {$this->table} (nome, descricao, ativo)
                VALUES (:nome, :descricao, :ativo)";

        $statement = $this->database->getConnection()->prepare($sql);
        $this->bindData($statement, $data);

        return $statement->execute();
    }

    /**
     * Atualiza os dados de uma categoria existente.
     */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE {$this->table}
                SET nome = :nome,
                    descricao = :descricao,
                    ativo = :ativo
                WHERE id = :id";

        $statement = $this->database->getConnection()->prepare($sql);
        $this->bindData($statement, $data);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);

        return $statement->execute();
    }

    /**
     * Ativa ou inativa uma categoria.
     */
    public function updateStatus(int $id, bool $ativo): bool
    {
        $sql = "UPDATE {$this->table} SET ativo = :ativo WHERE id = :id";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':ativo', $ativo ? 1 : 0, PDO::PARAM_INT);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);

        return $statement->execute();
    }

    /**
     * Vincula nome, descrição e status aos parâmetros da query.
     */
    private function bindData(\PDOStatement $statement, array $data): void
    {
        $statement->bindValue(':nome', $data['nome']);
        $statement->bindValue(':descricao', $data['descricao'] ?: null);
        $statement->bindValue(':ativo', $data['ativo'], PDO::PARAM_INT);
    }
}
