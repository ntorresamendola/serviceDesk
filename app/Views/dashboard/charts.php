<?php ob_start(); ?>
<?php // Área dedicada aos gráficos operacionais do dashboard. ?>
<?php
$statusTotals = $statusTotals ?? [];
$priorityTotals = $priorityTotals ?? [];
$monthlyTotals = $monthlyTotals ?? [];
$categoryTotals = $categoryTotals ?? [];
$technicianTotals = $technicianTotals ?? [];
$clientTotals = $clientTotals ?? [];
$perfil = $perfil ?? null;
$showTechnicianChart = $perfil !== 'tecnico';
$statusLabels = $statusLabels ?? [];
$priorityLabels = $priorityLabels ?? [];

$chartStatusPayload = [
    'labels' => array_values($statusLabels),
    'data' => array_map(
        static fn (string $status): int => (int) ($statusTotals[$status] ?? 0),
        array_keys($statusLabels)
    ),
];
$chartPriorityPayload = [
    'labels' => array_values($priorityLabels),
    'data' => array_map(
        static fn (string $priority): int => (int) ($priorityTotals[$priority] ?? 0),
        array_keys($priorityLabels)
    ),
];
$chartMonthlyPayload = [
    'labels' => array_column($monthlyTotals, 'label'),
    'data' => array_map('intval', array_column($monthlyTotals, 'total')),
];
$chartCategoryPayload = [
    'labels' => array_column($categoryTotals, 'label'),
    'data' => array_map('intval', array_column($categoryTotals, 'total')),
];
$chartTechnicianPayload = [
    'labels' => array_column($technicianTotals, 'label'),
    'data' => array_map('intval', array_column($technicianTotals, 'total')),
];
$chartClientPayload = [
    'labels' => array_column($clientTotals, 'label'),
    'data' => array_map('intval', array_column($clientTotals, 'total')),
];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Gráficos</h1>
        <p class="text-muted mb-0">Indicadores visuais das ordens no seu escopo de acesso.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= url('/dashboard'); ?>">Voltar ao dashboard</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card dashboard-panel h-100">
            <div class="card-body">
                <h2 class="h5 mb-1">Ordens por status</h2>
                <p class="text-muted mb-3">Distribuição das ordens no seu escopo atual.</p>
                <div class="chart-frame chart-frame-bar">
                    <canvas id="ordersByStatusChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card dashboard-panel h-100">
            <div class="card-body">
                <h2 class="h5 mb-1">Ordens por prioridade</h2>
                <p class="text-muted mb-3">Proporção por nível de urgência.</p>
                <div class="chart-frame chart-frame-doughnut">
                    <canvas id="ordersByPriorityChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-6">
        <div class="card dashboard-panel h-100">
            <div class="card-body">
                <h2 class="h5 mb-1">Evolução mensal de ordens</h2>
                <p class="text-muted mb-3">Volume de ordens abertas nos últimos meses.</p>
                <div class="chart-frame">
                    <canvas id="ordersByMonthChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-6">
        <div class="card dashboard-panel h-100">
            <div class="card-body">
                <h2 class="h5 mb-1">Ordens por categoria</h2>
                <p class="text-muted mb-3">Categorias com maior volume no escopo atual.</p>
                <div class="chart-frame">
                    <canvas id="ordersByCategoryChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <?php if ($showTechnicianChart): ?>
        <div class="col-xl-6">
            <div class="card dashboard-panel h-100">
                <div class="card-body">
                    <h2 class="h5 mb-1">Ordens por técnico</h2>
                    <p class="text-muted mb-3">Distribuição das ordens entre técnicos ou fila sem atribuição.</p>
                    <div class="chart-frame">
                        <canvas id="ordersByTechnicianChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="col-xl-6">
        <div class="card dashboard-panel h-100">
            <div class="card-body">
                <h2 class="h5 mb-1">Volume por cliente</h2>
                <p class="text-muted mb-3">Clientes com maior quantidade de ordens no escopo atual.</p>
                <div class="chart-frame">
                    <canvas id="ordersByClientChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= url('/assets/js/chart.umd.min.js'); ?>"></script>
<script>
    (() => {
        if (!window.Chart) {
            return;
        }

        const statusPayload = <?= json_encode($chartStatusPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        const priorityPayload = <?= json_encode($chartPriorityPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        const monthlyPayload = <?= json_encode($chartMonthlyPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        const categoryPayload = <?= json_encode($chartCategoryPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        const technicianPayload = <?= json_encode($chartTechnicianPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        const clientPayload = <?= json_encode($chartClientPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

        const palette = {
            blue: '#236b83',
            teal: '#2f7d73',
            amber: '#d97706',
            rose: '#be3455',
            slate: '#475569',
            green: '#15803d',
            violet: '#7c3aed',
        };

        const chartDefaults = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: {
                        boxWidth: 14,
                        color: '#334155',
                        font: {
                            size: 12,
                        },
                    },
                },
            },
        };

        // Os gráficos usam dados renderizados pelo PHP para respeitar o perfil logado.
        new Chart(document.getElementById('ordersByStatusChart'), {
            type: 'bar',
            data: {
                labels: statusPayload.labels,
                datasets: [{
                    label: 'Ordens',
                    data: statusPayload.data,
                    backgroundColor: [palette.blue, palette.teal, palette.amber, palette.green, palette.rose],
                    borderRadius: 6,
                }],
            },
            options: {
                ...chartDefaults,
                scales: {
                    x: {
                        ticks: { color: '#475569' },
                        grid: { display: false },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: '#475569',
                            precision: 0,
                        },
                        grid: { color: '#e2e8f0' },
                    },
                },
            },
        });

        new Chart(document.getElementById('ordersByPriorityChart'), {
            type: 'doughnut',
            data: {
                labels: priorityPayload.labels,
                datasets: [{
                    data: priorityPayload.data,
                    backgroundColor: [palette.slate, palette.blue, palette.amber, palette.rose],
                    borderColor: '#ffffff',
                    borderWidth: 2,
                }],
            },
            options: {
                ...chartDefaults,
                cutout: '62%',
                plugins: {
                    ...chartDefaults.plugins,
                    legend: {
                        ...chartDefaults.plugins.legend,
                        position: 'bottom',
                    },
                },
            },
        });

        new Chart(document.getElementById('ordersByMonthChart'), {
            type: 'line',
            data: {
                labels: monthlyPayload.labels,
                datasets: [{
                    label: 'Ordens abertas',
                    data: monthlyPayload.data,
                    borderColor: palette.teal,
                    backgroundColor: 'rgba(47, 125, 115, .14)',
                    borderWidth: 3,
                    fill: true,
                    pointBackgroundColor: palette.teal,
                    pointRadius: 4,
                    tension: .35,
                }],
            },
            options: {
                ...chartDefaults,
                scales: {
                    x: {
                        ticks: { color: '#475569' },
                        grid: { display: false },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: '#475569',
                            precision: 0,
                        },
                        grid: { color: '#e2e8f0' },
                    },
                },
            },
        });

        new Chart(document.getElementById('ordersByCategoryChart'), {
            type: 'bar',
            data: {
                labels: categoryPayload.labels,
                datasets: [{
                    label: 'Ordens',
                    data: categoryPayload.data,
                    backgroundColor: palette.violet,
                    borderRadius: 6,
                }],
            },
            options: {
                ...chartDefaults,
                indexAxis: 'y',
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            color: '#475569',
                            precision: 0,
                        },
                        grid: { color: '#e2e8f0' },
                    },
                    y: {
                        ticks: { color: '#475569' },
                        grid: { display: false },
                    },
                },
            },
        });

        <?php if ($showTechnicianChart): ?>
            new Chart(document.getElementById('ordersByTechnicianChart'), {
                type: 'bar',
                data: {
                    labels: technicianPayload.labels,
                    datasets: [{
                        label: 'Ordens',
                        data: technicianPayload.data,
                        backgroundColor: palette.amber,
                        borderRadius: 6,
                    }],
                },
                options: {
                    ...chartDefaults,
                    indexAxis: 'y',
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: {
                                color: '#475569',
                                precision: 0,
                            },
                            grid: { color: '#e2e8f0' },
                        },
                        y: {
                            ticks: { color: '#475569' },
                            grid: { display: false },
                        },
                    },
                },
            });
        <?php endif; ?>

        new Chart(document.getElementById('ordersByClientChart'), {
            type: 'bar',
            data: {
                labels: clientPayload.labels,
                datasets: [{
                    label: 'Ordens',
                    data: clientPayload.data,
                    backgroundColor: palette.blue,
                    borderRadius: 6,
                }],
            },
            options: {
                ...chartDefaults,
                indexAxis: 'y',
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            color: '#475569',
                            precision: 0,
                        },
                        grid: { color: '#e2e8f0' },
                    },
                    y: {
                        ticks: { color: '#475569' },
                        grid: { display: false },
                    },
                },
            },
        });
    })();
</script>
<?php $content = ob_get_clean(); ?>
<?php require dirname(__DIR__) . '/layouts/main.php'; ?>
