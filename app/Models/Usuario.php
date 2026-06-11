<?php

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Centraliza consultas e persistência dos usuários do sistema.
 */
class Usuario extends Model
{
    protected string $table = 'usuarios';

    /**
     * Lista os usuários com os nomes de perfil e cliente vinculado.
     */
    public function all(): array
    {
        $sql = "SELECT usuarios.id,
                       usuarios.nome,
                       usuarios.email,
                       usuarios.ativo,
                       usuarios.cliente_id,
                       usuarios.created_at,
                       perfis.nome AS perfil,
                       clientes.nome AS cliente_nome
                FROM {$this->table}
                INNER JOIN perfis ON perfis.id = usuarios.perfil_id
                LEFT JOIN clientes ON clientes.id = usuarios.cliente_id
                ORDER BY usuarios.nome";

        $statement = $this->database->getConnection()->query($sql);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lista os usuários ativos com perfil de técnico.
     */
    public function activeTechnicians(): array
    {
        $sql = "SELECT usuarios.id, usuarios.nome
                FROM {$this->table}
                INNER JOIN perfis ON perfis.id = usuarios.perfil_id
                WHERE usuarios.ativo = 1
                  AND perfis.nome = 'tecnico'
                ORDER BY usuarios.nome";

        $statement = $this->database->getConnection()->query($sql);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Busca um usuário pelo identificador.
     */
    public function find(int $id): ?array
    {
        $sql = "SELECT usuarios.*, perfis.nome AS perfil, clientes.nome AS cliente_nome
                FROM {$this->table}
                INNER JOIN perfis ON perfis.id = usuarios.perfil_id
                LEFT JOIN clientes ON clientes.id = usuarios.cliente_id
                WHERE usuarios.id = :id
                LIMIT 1";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $usuario = $statement->fetch(PDO::FETCH_ASSOC);

        return $usuario ?: null;
    }

    /**
     * Localiza um usuário pelo e-mail.
     */
    public function findByEmail(string $email): ?array
    {
        $sql = "SELECT usuarios.*, perfis.nome AS perfil, clientes.nome AS cliente_nome
                FROM {$this->table}
                INNER JOIN perfis ON perfis.id = usuarios.perfil_id
                LEFT JOIN clientes ON clientes.id = usuarios.cliente_id
                WHERE usuarios.email = :email
                LIMIT 1";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':email', $email);
        $statement->execute();

        $usuario = $statement->fetch(PDO::FETCH_ASSOC);

        return $usuario ?: null;
    }

    /**
     * Verifica se o e-mail já está cadastrado.
     */
    public function emailExists(string $email, ?int $ignoreId = null): bool
    {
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
     * Insere um novo usuário e retorna o ID gerado.
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO {$this->table} (perfil_id, cliente_id, nome, email, senha, ativo)
                VALUES (:perfil_id, :cliente_id, :nome, :email, :senha, :ativo)";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':perfil_id', $data['perfil_id'], PDO::PARAM_INT);
        $statement->bindValue(':cliente_id', $data['cliente_id'] ?: null, $data['cliente_id'] ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $statement->bindValue(':nome', $data['nome']);
        $statement->bindValue(':email', $data['email']);
        $statement->bindValue(':senha', $data['senha']);
        $statement->bindValue(':ativo', $data['ativo'], PDO::PARAM_INT);

        $statement->execute();

        return (int) $this->database->getConnection()->lastInsertId();
    }

    /**
     * Alterna o status ativo/inativo de um usuário.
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
     * Atualiza os dados de um usuário existente.
     */
    public function update(int $id, array $data): bool
    {
        $fields = [
            'perfil_id = :perfil_id',
            'cliente_id = :cliente_id',
            'nome = :nome',
            'email = :email',
            'ativo = :ativo',
        ];

        if (!empty($data['senha'])) {
            $fields[] = 'senha = :senha';
        }

        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = :id";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':perfil_id', $data['perfil_id'], PDO::PARAM_INT);
        $statement->bindValue(':cliente_id', $data['cliente_id'] ?: null, $data['cliente_id'] ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $statement->bindValue(':nome', $data['nome']);
        $statement->bindValue(':email', $data['email']);
        $statement->bindValue(':ativo', $data['ativo'], PDO::PARAM_INT);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);

        if (!empty($data['senha'])) {
            $statement->bindValue(':senha', $data['senha']);
        }

        return $statement->execute();
    }

    /**
     * Remove um usuário do banco.
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE id = :id";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);

        return $statement->execute();
    }
}
