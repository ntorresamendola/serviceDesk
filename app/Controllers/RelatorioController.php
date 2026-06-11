<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\OrdemServico;
use App\Models\Usuario;
use DateTimeImmutable;

/**
 * Gera a área de relatórios operacionais com filtros e métricas consolidadas.
 */
class RelatorioController extends Controller
{
    /**
     * Exibe os relatórios filtrados e os indicadores resumidos da consulta.
     */
    public function index(): void
    {
        $filters = [
            'data_inicio' => (string) Request::input('data_inicio', ''),
            'data_fim' => (string) Request::input('data_fim', ''),
            'status' => (string) Request::input('status', ''),
            'cliente_id' => (string) Request::input('cliente_id', ''),
            'tecnico_id' => (string) Request::input('tecnico_id', ''),
            'categoria_id' => (string) Request::input('categoria_id', ''),
            'prioridade' => (string) Request::input('prioridade', ''),
            'apenas_concluidas' => (string) Request::input('apenas_concluidas', ''),
        ];
        $errors = $this->validateFilterDates($filters);
        $filters = $this->normalizeDateFilters($filters);

        $ordemModel = new OrdemServico();

        $this->view('relatorios/index', [
            'filters' => $filters,
            'errors' => $errors,
            'summary' => $ordemModel->reportSummary($filters),
            'ordens' => $ordemModel->reportRows($filters),
            'clientes' => (new Cliente())->all(),
            'categorias' => (new Categoria())->active(),
            'tecnicos' => (new Usuario())->activeTechnicians(),
            'statuses' => OrdemServico::STATUSES,
            'prioridades' => OrdemServico::PRIORIDADES,
        ]);
    }

    /**
     * Valida se as datas recebidas no filtro formam um intervalo consistente.
     */
    private function validateFilterDates(array $filters): array
    {
        $errors = [];
        $inicioValida = $this->isValidDate($filters['data_inicio'] ?? '');
        $fimValida = $this->isValidDate($filters['data_fim'] ?? '');

        if (($filters['data_inicio'] ?? '') !== '' && !$inicioValida) {
            $errors[] = 'A data inicial do relatório é inválida.';
        }

        if (($filters['data_fim'] ?? '') !== '' && !$fimValida) {
            $errors[] = 'A data final do relatório é inválida.';
        }

        if ($inicioValida && $fimValida && ($filters['data_inicio'] ?? '') > ($filters['data_fim'] ?? '')) {
            $errors[] = 'A data inicial não pode ser maior que a data final.';
        }

        return $errors;
    }

    /**
     * Normaliza as datas inválidas para evitar que a consulta quebre ou filtre errado.
     */
    private function normalizeDateFilters(array $filters): array
    {
        if (!$this->isValidDate($filters['data_inicio'] ?? '')) {
            $filters['data_inicio'] = '';
        }

        if (!$this->isValidDate($filters['data_fim'] ?? '')) {
            $filters['data_fim'] = '';
        }

        if (($filters['data_inicio'] ?? '') !== '' && ($filters['data_fim'] ?? '') !== '' && $filters['data_inicio'] > $filters['data_fim']) {
            $filters['data_inicio'] = '';
            $filters['data_fim'] = '';
        }

        return $filters;
    }

    /**
     * Confere se um valor segue o formato `Y-m-d` esperado pelos campos de data.
     */
    private function isValidDate(string $value): bool
    {
        if ($value === '') {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
