<?php

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Gerencia comentários de ordens de serviço e sua trilha de auditoria.
 */
class ComentarioOrdem extends Model
{
    protected string $table = 'comentarios_ordem';

    public const VISIBILIDADES = [
        'publica' => 'Pública',
        'interna' => 'Interna',
    ];

    public const ACOES_HISTORICO = [
        'criado' => 'Criado',
        'editado' => 'Editado',
        'excluido' => 'Excluído',
    ];

    /**
     * Lista os comentários de uma ordem, com controle de visibilidade.
     */
    public function forOrder(int $ordemId, bool $includeInternal = false): array
    {
        $sql = "SELECT comentarios_ordem.*,
                       usuarios.nome AS usuario_nome,
                       perfis.nome AS usuario_perfil
                FROM {$this->table}
                INNER JOIN usuarios ON usuarios.id = comentarios_ordem.usuario_id
                INNER JOIN perfis ON perfis.id = usuarios.perfil_id
                WHERE comentarios_ordem.ordem_servico_id = :ordem_servico_id";

        if (!$includeInternal) {
            $sql .= " AND comentarios_ordem.visibilidade = 'publica'";
        }

        $sql .= " ORDER BY comentarios_ordem.created_at ASC, comentarios_ordem.id ASC";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':ordem_servico_id', $ordemId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Busca um comentário pelo identificador.
     */
    public function find(int $id): ?array
    {
        $sql = "SELECT comentarios_ordem.*,
                       usuarios.nome AS usuario_nome,
                       perfis.nome AS usuario_perfil
                FROM {$this->table}
                INNER JOIN usuarios ON usuarios.id = comentarios_ordem.usuario_id
                INNER JOIN perfis ON perfis.id = usuarios.perfil_id
                WHERE comentarios_ordem.id = :id
                LIMIT 1";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $comentario = $statement->fetch(PDO::FETCH_ASSOC);

        return $comentario ?: null;
    }

    /**
     * Busca um comentário específico dentro de uma ordem.
     */
    public function findInOrder(int $id, int $ordemId): ?array
    {
        $sql = "SELECT comentarios_ordem.*,
                       usuarios.nome AS usuario_nome,
                       perfis.nome AS usuario_perfil
                FROM {$this->table}
                INNER JOIN usuarios ON usuarios.id = comentarios_ordem.usuario_id
                INNER JOIN perfis ON perfis.id = usuarios.perfil_id
                WHERE comentarios_ordem.id = :id
                  AND comentarios_ordem.ordem_servico_id = :ordem_servico_id
                LIMIT 1";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':ordem_servico_id', $ordemId, PDO::PARAM_INT);
        $statement->execute();

        $comentario = $statement->fetch(PDO::FETCH_ASSOC);

        return $comentario ?: null;
    }

    /**
     * Lista o histórico de movimentações de comentários de uma ordem.
     */
    public function historyForOrder(int $ordemId): array
    {
        $sql = "SELECT *
                FROM comentarios_ordem_historico
                WHERE ordem_servico_id = :ordem_servico_id
                ORDER BY created_at DESC, id DESC";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':ordem_servico_id', $ordemId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Insere um comentário sem registrar histórico adicional.
     */
    public function create(array $data): bool
    {
        $sql = "INSERT INTO {$this->table} (ordem_servico_id, usuario_id, comentario, visibilidade)
                VALUES (:ordem_servico_id, :usuario_id, :comentario, :visibilidade)";

        $statement = $this->database->getConnection()->prepare($sql);
        $statement->bindValue(':ordem_servico_id', $data['ordem_servico_id'], PDO::PARAM_INT);
        $statement->bindValue(':usuario_id', $data['usuario_id'], PDO::PARAM_INT);
        $statement->bindValue(':comentario', $data['comentario']);
        $statement->bindValue(':visibilidade', $data['visibilidade']);

        return $statement->execute();
    }

    /**
     * Insere um comentário e grava o evento de criação no histórico.
     */
    public function createWithHistory(array $data, array $actor): bool
    {
        $pdo = $this->database->getConnection();
        $pdo->beginTransaction();

        try {
            $sql = "INSERT INTO {$this->table} (ordem_servico_id, usuario_id, comentario, visibilidade)
                    VALUES (:ordem_servico_id, :usuario_id, :comentario, :visibilidade)";

            $statement = $pdo->prepare($sql);
            $statement->bindValue(':ordem_servico_id', $data['ordem_servico_id'], PDO::PARAM_INT);
            $statement->bindValue(':usuario_id', $data['usuario_id'], PDO::PARAM_INT);
            $statement->bindValue(':comentario', $data['comentario']);
            $statement->bindValue(':visibilidade', $data['visibilidade']);
            $statement->execute();

            $comentarioId = (int) $pdo->lastInsertId();

            $this->insertHistory($pdo, [
                'comentario_ordem_id' => $comentarioId,
                'ordem_servico_id' => $data['ordem_servico_id'],
                'acao' => 'criado',
                'usuario_id' => (int) ($actor['id'] ?? 0),
                'usuario_nome' => (string) ($actor['nome'] ?? 'Usuário'),
                'autor_original_id' => (int) ($actor['id'] ?? 0),
                'autor_original_nome' => (string) ($actor['nome'] ?? 'Usuário'),
                'comentario_anterior' => null,
                'comentario_novo' => $data['comentario'],
                'visibilidade_anterior' => null,
                'visibilidade_nova' => $data['visibilidade'],
            ]);

            $pdo->commit();

            return true;
        } catch (\Throwable $throwable) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $throwable;
        }
    }

    /**
     * Atualiza um comentário e grava antes/depois no histórico.
     */
    public function updateWithHistory(int $id, array $data, array $actor, array $comentarioAntigo): bool
    {
        $pdo = $this->database->getConnection();
        $pdo->beginTransaction();

        try {
            $sql = "UPDATE {$this->table}
                    SET comentario = :comentario,
                        visibilidade = :visibilidade
                    WHERE id = :id";

            $statement = $pdo->prepare($sql);
            $statement->bindValue(':comentario', $data['comentario']);
            $statement->bindValue(':visibilidade', $data['visibilidade']);
            $statement->bindValue(':id', $id, PDO::PARAM_INT);
            $statement->execute();

            $this->insertHistory($pdo, [
                'comentario_ordem_id' => (int) $comentarioAntigo['id'],
                'ordem_servico_id' => (int) $comentarioAntigo['ordem_servico_id'],
                'acao' => 'editado',
                'usuario_id' => (int) ($actor['id'] ?? 0),
                'usuario_nome' => (string) ($actor['nome'] ?? 'Usuário'),
                'autor_original_id' => (int) ($comentarioAntigo['usuario_id'] ?? 0),
                'autor_original_nome' => (string) ($comentarioAntigo['usuario_nome'] ?? 'Usuário'),
                'comentario_anterior' => (string) $comentarioAntigo['comentario'],
                'comentario_novo' => $data['comentario'],
                'visibilidade_anterior' => (string) $comentarioAntigo['visibilidade'],
                'visibilidade_nova' => $data['visibilidade'],
            ]);

            $pdo->commit();

            return true;
        } catch (\Throwable $throwable) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $throwable;
        }
    }

    /**
     * Exclui um comentário e registra a remoção na trilha de auditoria.
     */
    public function deleteWithHistory(int $id, array $actor, array $comentarioAntigo): bool
    {
        $pdo = $this->database->getConnection();
        $pdo->beginTransaction();

        try {
            $this->insertHistory($pdo, [
                'comentario_ordem_id' => (int) $comentarioAntigo['id'],
                'ordem_servico_id' => (int) $comentarioAntigo['ordem_servico_id'],
                'acao' => 'excluido',
                'usuario_id' => (int) ($actor['id'] ?? 0),
                'usuario_nome' => (string) ($actor['nome'] ?? 'Usuário'),
                'autor_original_id' => (int) ($comentarioAntigo['usuario_id'] ?? 0),
                'autor_original_nome' => (string) ($comentarioAntigo['usuario_nome'] ?? 'Usuário'),
                'comentario_anterior' => (string) $comentarioAntigo['comentario'],
                'comentario_novo' => null,
                'visibilidade_anterior' => (string) $comentarioAntigo['visibilidade'],
                'visibilidade_nova' => null,
            ]);

            $sql = "DELETE FROM {$this->table} WHERE id = :id";
            $statement = $pdo->prepare($sql);
            $statement->bindValue(':id', $id, PDO::PARAM_INT);
            $statement->execute();

            $pdo->commit();

            return true;
        } catch (\Throwable $throwable) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $throwable;
        }
    }

    /**
     * Persiste uma linha de auditoria para um comentário.
     */
    private function insertHistory(\PDO $pdo, array $data): void
    {
        $sql = "INSERT INTO comentarios_ordem_historico
                    (comentario_ordem_id, ordem_servico_id, acao, usuario_id, usuario_nome, autor_original_id, autor_original_nome, comentario_anterior, comentario_novo, visibilidade_anterior, visibilidade_nova)
                VALUES
                    (:comentario_ordem_id, :ordem_servico_id, :acao, :usuario_id, :usuario_nome, :autor_original_id, :autor_original_nome, :comentario_anterior, :comentario_novo, :visibilidade_anterior, :visibilidade_nova)";

        $statement = $pdo->prepare($sql);
        $statement->bindValue(':comentario_ordem_id', $data['comentario_ordem_id'], PDO::PARAM_INT);
        $statement->bindValue(':ordem_servico_id', $data['ordem_servico_id'], PDO::PARAM_INT);
        $statement->bindValue(':acao', $data['acao']);
        $statement->bindValue(':usuario_id', $data['usuario_id'] ?: null, $data['usuario_id'] ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $statement->bindValue(':usuario_nome', $data['usuario_nome']);
        $statement->bindValue(':autor_original_id', $data['autor_original_id'] ?: null, $data['autor_original_id'] ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $statement->bindValue(':autor_original_nome', $data['autor_original_nome']);
        $this->bindNullableString($statement, ':comentario_anterior', $data['comentario_anterior']);
        $this->bindNullableString($statement, ':comentario_novo', $data['comentario_novo']);
        $this->bindNullableString($statement, ':visibilidade_anterior', $data['visibilidade_anterior']);
        $this->bindNullableString($statement, ':visibilidade_nova', $data['visibilidade_nova']);
        $statement->execute();
    }

    /**
     * Vincula texto opcional ao statement preservando `NULL` quando necessário.
     */
    private function bindNullableString(\PDOStatement $statement, string $placeholder, mixed $value): void
    {
        if ($value === null) {
            $statement->bindValue($placeholder, null, PDO::PARAM_NULL);
            return;
        }

        $statement->bindValue($placeholder, $value, PDO::PARAM_STR);
    }
}
