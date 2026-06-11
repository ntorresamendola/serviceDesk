<?php

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Persiste e consulta anexos enviados para ordens de servico.
 *
 * O model guarda apenas metadados no banco. O arquivo fisico fica em
 * `storage/uploads`, fora de `public`, para que todo acesso passe pelo
 * controller e pelas regras de permissao da ordem.
 */
class OrdemServicoAnexo extends Model
{
    protected string $table = 'ordem_servico_anexos';

    /**
     * Lista os anexos de uma ordem em ordem cronologica reversa.
     */
    public function forOrder(int $ordemId): array
    {
        $sql = "SELECT ordem_servico_anexos.*,
                       usuarios.nome AS usuario_nome
                FROM {$this->table}
                INNER JOIN usuarios ON usuarios.id = ordem_servico_anexos.usuario_id
                WHERE ordem_servico_anexos.ordem_servico_id = :ordem_servico_id
                ORDER BY ordem_servico_anexos.created_at DESC, ordem_servico_anexos.id DESC";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':ordem_servico_id', $ordemId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Busca um anexo especifico com os dados minimos para download seguro.
     */
    public function find(int $id): ?array
    {
        $sql = "SELECT *
                FROM {$this->table}
                WHERE id = :id
                LIMIT 1";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $anexo = $statement->fetch(PDO::FETCH_ASSOC);

        return $anexo ?: null;
    }

    /**
     * Registra no banco os metadados do arquivo ja movido para storage.
     */
    public function create(array $data): bool
    {
        $sql = "INSERT INTO {$this->table}
                    (ordem_servico_id, usuario_id, nome_original, nome_arquivo, caminho, mime_type, tamanho)
                VALUES
                    (:ordem_servico_id, :usuario_id, :nome_original, :nome_arquivo, :caminho, :mime_type, :tamanho)";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':ordem_servico_id', $data['ordem_servico_id'], PDO::PARAM_INT);
        $statement->bindValue(':usuario_id', $data['usuario_id'], PDO::PARAM_INT);
        $statement->bindValue(':nome_original', $data['nome_original']);
        $statement->bindValue(':nome_arquivo', $data['nome_arquivo']);
        $statement->bindValue(':caminho', $data['caminho']);
        $statement->bindValue(':mime_type', $data['mime_type']);
        $statement->bindValue(':tamanho', $data['tamanho'], PDO::PARAM_INT);

        return $statement->execute();
    }

    /**
     * Remove o registro do anexo depois que a permissao foi validada no controller.
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM {$this->table}
                WHERE id = :id";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);

        return $statement->execute();
    }
}
