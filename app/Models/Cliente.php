<?php

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Encapsula a persistência e consultas de clientes.
 *
 * Este model também concentra validações de unicidade de documento e e-mail
 * no nível de consulta, antes da aplicação chegar no banco.
 */
class Cliente extends Model
{
    protected string $table = 'clientes';

    /**
     * Retorna a lista de clientes para telas administrativas.
     */
    public function all(): array
    {
        $sql = "SELECT id, nome, documento, email, telefone, created_at
                FROM {$this->table}
                ORDER BY nome";

        $statement = $this->database->getConnection()->query($sql);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Localiza um cliente pelo e-mail.
     */
    public function findByEmail(string $email): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE email = :email LIMIT 1";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':email', $email);
        $statement->execute();

        $cliente = $statement->fetch(PDO::FETCH_ASSOC);

        return $cliente ?: null;
    }

    /**
     * Conta todos os clientes cadastrados.
     */
    public function countAll(): int
    {
        $statement = $this->database->getConnection()->query("SELECT COUNT(*) FROM {$this->table}");

        return (int) $statement->fetchColumn();
    }

    /**
     * Busca um cliente específico pelo identificador.
     */
    public function find(int $id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id LIMIT 1";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $cliente = $statement->fetch(PDO::FETCH_ASSOC);

        return $cliente ?: null;
    }

    /**
     * Verifica se um documento já está em uso por outro cliente.
     */
    public function documentExists(string $documento, ?int $ignoreId = null): bool
    {
        if ($documento === '') {
            return false;
        }

        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE documento = :documento";

        if ($ignoreId !== null) {
            $sql .= " AND id <> :ignore_id";
        }

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':documento', $documento);

        if ($ignoreId !== null) {
            $statement->bindValue(':ignore_id', $ignoreId, PDO::PARAM_INT);
        }

        $statement->execute();

        return (int) $statement->fetchColumn() > 0;
    }

    /**
     * Verifica se um e-mail já está em uso por outro cliente.
     */
    public function emailExists(string $email, ?int $ignoreId = null): bool
    {
        if ($email === '') {
            return false;
        }

        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE email = :email";

        if ($ignoreId !== null) {
            $sql .= " AND id <> :ignore_id";
        }

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':email', $email);

        if ($ignoreId !== null) {
            $statement->bindValue(':ignore_id', $ignoreId, PDO::PARAM_INT);
        }

        $statement->execute();

        return (int) $statement->fetchColumn() > 0;
    }

    /**
     * Insere um novo cliente no banco.
     */
    public function create(array $data): bool
    {
        $sql = "INSERT INTO {$this->table} (nome, documento, email, telefone, endereco)
                VALUES (:nome, :documento, :email, :telefone, :endereco)";

        $statement = $this->database->getConnection()->prepare($sql);
        $this->bindData($statement, $data);

        return $statement->execute();
    }

    /**
     * Atualiza os dados cadastrais de um cliente existente.
     */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE {$this->table}
                SET nome = :nome,
                    documento = :documento,
                    email = :email,
                    telefone = :telefone,
                    endereco = :endereco
                WHERE id = :id";

        $statement = $this->database->getConnection()->prepare($sql);
        $this->bindData($statement, $data);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);

        return $statement->execute();
    }

    /**
     * Exclui um cliente do banco.
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE id = :id";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);

        return $statement->execute();
    }

    /**
     * Vincula os dados do formulário aos parâmetros da query.
     */
    private function bindData(\PDOStatement $statement, array $data): void
    {
        $statement->bindValue(':nome', $data['nome']);
        $statement->bindValue(':documento', $data['documento'] ?: null);
        $statement->bindValue(':email', $data['email'] ?: null);
        $statement->bindValue(':telefone', $data['telefone'] ?: null);
        $statement->bindValue(':endereco', $data['endereco'] ?: null);
    }
}
