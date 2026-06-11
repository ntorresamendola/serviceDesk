<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Cliente;
use App\Models\OrdemServico;

/**
 * Exibe os indicadores resumidos da operação para cada perfil.
 */
class DashboardController extends Controller
{
    /**
     * Monta os indicadores reais do banco e entrega para a visão do dashboard.
     */
    public function index(): void
    {
        $ordemModel = new OrdemServico();
        $scope = $this->scope();

        $this->view('dashboard/index', [
            'summary' => $ordemModel->dashboardSummary($scope),
            'statusTotals' => $ordemModel->countByStatus($scope),
            'clientesTotal' => Auth::perfil() === 'administrador'
                ? (new Cliente())->countAll()
                : null,
        ]);
    }

    /**
     * Define o escopo de consulta conforme o perfil autenticado.
     */
    private function scope(): array
    {
        $usuario = Auth::user();
        $perfil = $usuario['perfil'] ?? null;

        if ($perfil === 'tecnico') {
            return [
                'perfil' => 'tecnico',
                'usuario_id' => (int) ($usuario['id'] ?? 0),
            ];
        }

        if ($perfil === 'cliente') {
            return [
                'perfil' => 'cliente',
                'cliente_id' => (int) ($usuario['cliente_id'] ?? 0),
            ];
        }

        return [
            'perfil' => $perfil,
        ];
    }
}
