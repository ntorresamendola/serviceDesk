<?php

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Representa os perfis de acesso disponíveis no sistema.
 */
class Perfil extends Model
{
    protected string $table = 'perfis';

    /**
     * Retorna todos os perfis cadastrados.
     */
    public function all(): array
    {
        $sql = "SELECT id, nome FROM {$this->table} ORDER BY nome";
        $statement = $this->database->getConnection()->query($sql);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Busca um perfil pelo identificador.
     */
    public function find(int $id): ?array
    {
        $sql = "SELECT id, nome FROM {$this->table} WHERE id = :id LIMIT 1";
        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':id', $id, \PDO::PARAM_INT);
        $statement->execute();

        $perfil = $statement->fetch(PDO::FETCH_ASSOC);

        return $perfil ?: null;
    }
}
