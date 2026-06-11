<?php

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Concentra consultas, filtros e persistência das ordens de serviço.
 */
class OrdemServico extends Model
{
    protected string $table = 'ordens_servico';

    public const STATUSES = [
        'aberta' => 'Aberta',
        'em_atendimento' => 'Em atendimento',
        'aguardando_cliente' => 'Aguardando cliente',
        'concluida' => 'Concluída',
        'cancelada' => 'Cancelada',
    ];

    public const PRIORIDADES = [
        'baixa' => 'Baixa',
        'media' => 'Média',
        'alta' => 'Alta',
        'urgente' => 'Urgente',
    ];

    /**
     * Lista ordens respeitando filtros e escopo de acesso.
     */
    public function all(array $filters = [], array $scope = []): array
    {
        $params = [];
        $where = $this->buildWhere($filters, $scope, $params);

        $sql = $this->baseSelect() . "
                {$where}
                ORDER BY ordens_servico.data_abertura DESC, ordens_servico.id DESC";

        $statement = $this->database->getConnection()->prepare($sql);
        $this->bindParams($statement, $params);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Busca uma ordem específica respeitando o escopo de acesso.
     */
    public function find(int $id, array $scope = []): ?array
    {
        $params = ['id' => $id];
        $where = "WHERE ordens_servico.id = :id";
        $scopeWhere = $this->buildScopeWhere($scope, $params);

        if ($scopeWhere !== '') {
            $where .= " AND {$scopeWhere}";
        }

        $sql = $this->baseSelect() . " {$where} LIMIT 1";

        $statement = $this->database->getConnection()->prepare($sql);
        $this->bindParams($statement, $params);
        $statement->execute();

        $ordem = $statement->fetch(PDO::FETCH_ASSOC);

        return $ordem ?: null;
    }

    /**
     * Insere uma nova ordem de serviço.
     */
    public function create(array $data): bool
    {
        $sql = "INSERT INTO {$this->table}
                    (cliente_id, categoria_id, tecnico_id, titulo, descricao, status, prioridade, data_conclusao)
                VALUES
                    (:cliente_id, :categoria_id, :tecnico_id, :titulo, :descricao, :status, :prioridade, :data_conclusao)";

        $statement = $this->database->getConnection()->prepare($sql);
        $this->bindData($statement, $data);

        if ($data['status'] === 'concluida') {
            $statement->bindValue(':data_conclusao', date('Y-m-d H:i:s'));
        } else {
            $statement->bindValue(':data_conclusao', null, PDO::PARAM_NULL);
        }

        return $statement->execute();
    }

    /**
     * Atualiza uma ordem de serviço existente.
     */
    public function update(int $id, array $data): bool
    {
        $dataConclusaoSql = $data['status'] === 'concluida'
            ? 'data_conclusao = COALESCE(data_conclusao, NOW())'
            : 'data_conclusao = NULL';

        $sql = "UPDATE {$this->table}
                SET cliente_id = :cliente_id,
                    categoria_id = :categoria_id,
                    tecnico_id = :tecnico_id,
                    titulo = :titulo,
                    descricao = :descricao,
                    status = :status,
                    prioridade = :prioridade,
                    {$dataConclusaoSql}
                WHERE id = :id";

        $statement = $this->database->getConnection()->prepare($sql);
        $this->bindData($statement, $data);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);

        return $statement->execute();
    }

    /**
     * Consolida os indicadores principais do dashboard.
     */
    public function dashboardSummary(array $scope = []): array
    {
        $params = [];
        $scopeWhere = $this->buildScopeWhere($scope, $params);
        $where = $scopeWhere !== '' ? "WHERE {$scopeWhere}" : '';

        $sql = "SELECT
                    SUM(CASE WHEN status = 'aberta' THEN 1 ELSE 0 END) AS abertas,
                    SUM(CASE WHEN status = 'em_atendimento' THEN 1 ELSE 0 END) AS em_atendimento,
                    SUM(CASE WHEN status = 'concluida' THEN 1 ELSE 0 END) AS concluidas,
                    SUM(CASE WHEN tecnico_id IS NULL THEN 1 ELSE 0 END) AS sem_tecnico,
                    COUNT(*) AS total
                FROM {$this->table}
                {$where}";

        $statement = $this->database->getConnection()->prepare($sql);
        $this->bindParams($statement, $params);
        $statement->execute();

        $summary = $statement->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'abertas' => (int) ($summary['abertas'] ?? 0),
            'em_atendimento' => (int) ($summary['em_atendimento'] ?? 0),
            'concluidas' => (int) ($summary['concluidas'] ?? 0),
            'sem_tecnico' => (int) ($summary['sem_tecnico'] ?? 0),
            'total' => (int) ($summary['total'] ?? 0),
        ];
    }

    /**
     * Conta as ordens agrupadas por status.
     */
    public function countByStatus(array $scope = []): array
    {
        $params = [];
        $scopeWhere = $this->buildScopeWhere($scope, $params);
        $where = $scopeWhere !== '' ? "WHERE {$scopeWhere}" : '';

        $sql = "SELECT status, COUNT(*) AS total
                FROM {$this->table}
                {$where}
                GROUP BY status";

        $statement = $this->database->getConnection()->prepare($sql);
        $this->bindParams($statement, $params);
        $statement->execute();

        $result = array_fill_keys(array_keys(self::STATUSES), 0);

        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $result[$row['status']] = (int) $row['total'];
        }

        return $result;
    }

    /**
     * Retorna as linhas detalhadas usadas na área de relatórios.
     */
    public function reportRows(array $filters = []): array
    {
        $params = [];
        $where = $this->buildReportWhere($filters, $params);

        $sql = $this->baseSelect() . "
                {$where}
                ORDER BY ordens_servico.data_abertura DESC, ordens_servico.id DESC";

        $statement = $this->database->getConnection()->prepare($sql);
        $this->bindParams($statement, $params);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retorna os totais consolidados usados na área de relatórios.
     */
    public function reportSummary(array $filters = []): array
    {
        $params = [];
        $where = $this->buildReportWhere($filters, $params);

        $sql = "SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN status = 'concluida' THEN 1 ELSE 0 END) AS concluidas,
                    SUM(CASE WHEN tecnico_id IS NULL THEN 1 ELSE 0 END) AS sem_tecnico,
                    AVG(
                        CASE
                            WHEN status = 'concluida' AND data_conclusao IS NOT NULL
                            THEN TIMESTAMPDIFF(MINUTE, data_abertura, data_conclusao)
                            ELSE NULL
                        END
                    ) AS tempo_medio_minutos
                FROM {$this->table}
                {$where}";

        $statement = $this->database->getConnection()->prepare($sql);
        $this->bindParams($statement, $params);
        $statement->execute();

        $summary = $statement->fetch(PDO::FETCH_ASSOC) ?: [];
        $tempoMedioMinutos = $summary['tempo_medio_minutos'] !== null
            ? (float) $summary['tempo_medio_minutos']
            : null;

        return [
            'total' => (int) ($summary['total'] ?? 0),
            'concluidas' => (int) ($summary['concluidas'] ?? 0),
            'sem_tecnico' => (int) ($summary['sem_tecnico'] ?? 0),
            'tempo_medio_minutos' => $tempoMedioMinutos,
        ];
    }

    private function baseSelect(): string
    {
        return "SELECT ordens_servico.*,
                       clientes.nome AS cliente_nome,
                       categorias.nome AS categoria_nome,
                       tecnicos.nome AS tecnico_nome
                FROM {$this->table}
                INNER JOIN clientes ON clientes.id = ordens_servico.cliente_id
                INNER JOIN categorias ON categorias.id = ordens_servico.categoria_id
                LEFT JOIN usuarios AS tecnicos ON tecnicos.id = ordens_servico.tecnico_id";
    }

    private function buildWhere(array $filters, array $scope, array &$params): string
    {
        $conditions = [];
        $scopeWhere = $this->buildScopeWhere($scope, $params);

        if ($scopeWhere !== '') {
            $conditions[] = $scopeWhere;
        }

        foreach (['status', 'cliente_id', 'categoria_id'] as $field) {
            if (($filters[$field] ?? '') !== '') {
                $conditions[] = "ordens_servico.{$field} = :{$field}";
                $params[$field] = $filters[$field];
            }
        }

        if (($filters['tecnico_id'] ?? '') === 'sem_tecnico') {
            $conditions[] = 'ordens_servico.tecnico_id IS NULL';
        } elseif (($filters['tecnico_id'] ?? '') !== '') {
            $conditions[] = 'ordens_servico.tecnico_id = :tecnico_id';
            $params['tecnico_id'] = $filters['tecnico_id'];
        }

        if (($filters['data_inicio'] ?? '') !== '') {
            $conditions[] = 'DATE(ordens_servico.data_abertura) >= :data_inicio';
            $params['data_inicio'] = $filters['data_inicio'];
        }

        if (($filters['data_fim'] ?? '') !== '') {
            $conditions[] = 'DATE(ordens_servico.data_abertura) <= :data_fim';
            $params['data_fim'] = $filters['data_fim'];
        }

        return $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
    }

    private function buildReportWhere(array $filters, array &$params): string
    {
        $conditions = [];

        foreach (['status', 'cliente_id', 'categoria_id', 'prioridade'] as $field) {
            if (($filters[$field] ?? '') !== '') {
                $conditions[] = "ordens_servico.{$field} = :{$field}";
                $params[$field] = $filters[$field];
            }
        }

        if (($filters['tecnico_id'] ?? '') === 'sem_tecnico') {
            $conditions[] = 'ordens_servico.tecnico_id IS NULL';
        } elseif (($filters['tecnico_id'] ?? '') !== '') {
            $conditions[] = 'ordens_servico.tecnico_id = :tecnico_id';
            $params['tecnico_id'] = $filters['tecnico_id'];
        }

        if (($filters['apenas_concluidas'] ?? '') === '1') {
            $conditions[] = "ordens_servico.status = 'concluida'";
        }

        if (($filters['data_inicio'] ?? '') !== '') {
            $conditions[] = 'DATE(ordens_servico.data_abertura) >= :data_inicio';
            $params['data_inicio'] = $filters['data_inicio'];
        }

        if (($filters['data_fim'] ?? '') !== '') {
            $conditions[] = 'DATE(ordens_servico.data_abertura) <= :data_fim';
            $params['data_fim'] = $filters['data_fim'];
        }

        return $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
    }

    private function buildScopeWhere(array $scope, array &$params): string
    {
        if (($scope['perfil'] ?? null) === 'tecnico') {
            $params['scope_tecnico_id'] = $scope['usuario_id'] ?? 0;
            return 'ordens_servico.tecnico_id = :scope_tecnico_id';
        }

        if (($scope['perfil'] ?? null) === 'cliente') {
            $params['scope_cliente_id'] = $scope['cliente_id'] ?? 0;
            return 'ordens_servico.cliente_id = :scope_cliente_id';
        }

        return '';
    }

    private function bindData(\PDOStatement $statement, array $data): void
    {
        $statement->bindValue(':cliente_id', $data['cliente_id'], PDO::PARAM_INT);
        $statement->bindValue(':categoria_id', $data['categoria_id'], PDO::PARAM_INT);
        $statement->bindValue(':tecnico_id', $data['tecnico_id'] ?: null, $data['tecnico_id'] ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $statement->bindValue(':titulo', $data['titulo']);
        $statement->bindValue(':descricao', $data['descricao']);
        $statement->bindValue(':status', $data['status']);
        $statement->bindValue(':prioridade', $data['prioridade']);
    }

    private function bindParams(\PDOStatement $statement, array $params): void
    {
        foreach ($params as $key => $value) {
            $type = str_ends_with($key, '_id') || in_array($key, ['id', 'cliente_id', 'tecnico_id', 'categoria_id'], true)
                ? PDO::PARAM_INT
                : PDO::PARAM_STR;
            $statement->bindValue(':' . $key, $value, $type);
        }
    }
}
