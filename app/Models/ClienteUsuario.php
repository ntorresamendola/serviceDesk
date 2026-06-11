<?php

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Gerencia o relacionamento entre clientes e usuários de contato.
 */
class ClienteUsuario extends Model
{
    protected string $table = 'cliente_usuarios';

    /**
     * Substitui os vínculos de um usuário pelos clientes informados.
     */
    public function syncUserClients(int $usuarioId, array $clienteIds): void
    {
        $connection = $this->database->getConnection();

        $delete = $connection->prepare("DELETE FROM {$this->table} WHERE usuario_id = :usuario_id");
        $delete->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $delete->execute();

        $clienteIds = array_values(array_unique(array_filter($clienteIds)));

        foreach ($clienteIds as $clienteId) {
            $insert = $connection->prepare(
                "INSERT INTO {$this->table} (cliente_id, usuario_id)
                 VALUES (:cliente_id, :usuario_id)"
            );
            $insert->bindValue(':cliente_id', (int) $clienteId, PDO::PARAM_INT);
            $insert->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
            $insert->execute();
        }
    }

    /**
     * Lista os clientes vinculados a um usuário.
     */
    public function clientsForUser(int $usuarioId): array
    {
        $sql = "SELECT clientes.*
                FROM {$this->table}
                INNER JOIN clientes ON clientes.id = cliente_usuarios.cliente_id
                WHERE cliente_usuarios.usuario_id = :usuario_id
                ORDER BY clientes.nome";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lista os usuários vinculados a um cliente.
     */
    public function usersForClient(int $clienteId): array
    {
        $sql = "SELECT usuarios.id, usuarios.nome, usuarios.email, usuarios.ativo
                FROM {$this->table}
                INNER JOIN usuarios ON usuarios.id = cliente_usuarios.usuario_id
                WHERE cliente_usuarios.cliente_id = :cliente_id
                ORDER BY usuarios.nome";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':cliente_id', $clienteId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
