<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);
$data = $data ?? [];
$total = (int) ($data['total'] ?? 0);
$sat = $data['satisfaction_pct'];
$avg = $data['avg'];
$fmt = static fn ($v) => $v === null ? 'Sin datos' : number_format((float) $v, 2) . '%';
$fmtAvg = static fn ($v) => $v === null ? 'Sin datos' : number_format((float) $v, 2);
$chartPayload = [
    'consumption' => $data['consumption']['options'] ?? [],
    'overall' => $data['overall']['distribution'] ?? [],
    'perQuestion' => array_map(static fn ($q) => [
        'label' => $q['label'] ?? $q['code'],
        'pct' => $q['satisfaction_pct'],
        'avg' => $q['avg'],
        'valid' => $q['valid'] ?? 0,
    ], $data['per_question'] ?? []),
    'improvements' => $data['improvements']['options'] ?? [],
    'likert' => $likert,
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <p class="text-muted small mb-1"><?= e($survey['title']) ?></p>
        <p class="small text-muted mb-0">Actualizado: <?= e($data['generated_at'] ?? '') ?></p>
    </div>
    <form method="post" action="/admin/resultados/excel" class="d-inline">
        <?= csrf_field() ?>
        <input type="hidden" name="date_from" value="<?= e((string) ($filters['date_from'] ?? '')) ?>">
        <input type="hidden" name="date_to" value="<?= e((string) ($filters['date_to'] ?? '')) ?>">
        <button type="submit" class="btn btn-outline-success" <?= $total === 0 ? 'disabled' : '' ?>>
            <i class="bi bi-file-earmark-excel" aria-hidden="true"></i> Descargar Excel
        </button>
    </form>
</div>

<form method="get" class="row g-2 align-items-end mb-4">
    <div class="col-sm-4 col-md-3">
        <label class="form-label small" for="date_from">Desde</label>
        <input type="date" class="form-control" id="date_from" name="date_from" value="<?= e((string) ($filters['date_from'] ?? '')) ?>">
    </div>
    <div class="col-sm-4 col-md-3">
        <label class="form-label small" for="date_to">Hasta</label>
        <input type="date" class="form-control" id="date_to" name="date_to" value="<?= e((string) ($filters['date_to'] ?? '')) ?>">
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-primary">Filtrar</button>
        <a href="/admin/resultados" class="btn btn-outline-secondary">Limpiar</a>
    </div>
</form>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Encuestas recibidas</div>
                <div class="display-6 fw-bold"><?= $total ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Satisfacción general</div>
                <div class="display-6 fw-bold"><?= e($fmt($sat)) ?></div>
                <div class="small text-muted">Respuestas 4 y 5 / válidas</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Promedio / 5</div>
                <div class="display-6 fw-bold"><?= e($fmtAvg($avg)) ?></div>
                <div class="small text-muted">Válidas: <?= (int) ($data['overall']['valid'] ?? 0) ?></div>
            </div>
        </div>
    </div>
</div>

<?php if ($total === 0): ?>
    <div class="alert alert-info">Sin datos: aún no hay respuestas para el filtro seleccionado.</div>
<?php else: ?>
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h6">Consumo de productos del bar</h2>
                <canvas id="chart-consumption" height="220" aria-label="Gráfico de consumo"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h6">Satisfacción general</h2>
                <canvas id="chart-overall" height="220" aria-label="Gráfico de satisfacción general"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h6">Satisfacción por pregunta</h2>
                <canvas id="chart-questions" height="280" aria-label="Gráfico por pregunta"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h6">Aspectos a mejorar</h2>
                <canvas id="chart-improvements" height="280" aria-label="Gráfico de mejoras"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h6 mb-3">Detalle por pregunta</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Pregunta</th>
                        <th class="text-end">Válidas</th>
                        <th class="text-end">Promedio</th>
                        <th class="text-end">Satisfacción</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach (($data['per_question'] ?? []) as $q): ?>
                    <tr>
                        <td><?= e($q['label'] ?? $q['code']) ?></td>
                        <td class="text-end"><?= (int) ($q['valid'] ?? 0) ?></td>
                        <td class="text-end"><?= e($fmtAvg($q['avg'] ?? null)) ?></td>
                        <td class="text-end"><?= e($fmt($q['satisfaction_pct'] ?? null)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <h2 class="h6 mb-3">Sugerencias recibidas</h2>
        <?php if (($data['suggestions'] ?? []) === []): ?>
            <p class="text-muted mb-0">No hay sugerencias de texto para el filtro seleccionado.</p>
        <?php else: ?>
            <ul class="list-group list-group-flush">
                <?php foreach ($data['suggestions'] as $s): ?>
                    <li class="list-group-item px-0">
                        <div class="small text-muted mb-1"><?= e($s['date']) ?></div>
                        <div><?= e($s['text']) ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<script type="application/json" id="results-data"><?= json_encode($chartPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('vendor/chartjs/chart.umd.min.js')) ?>" nonce="<?= e(csp_nonce()) ?>"></script>
<script src="<?= e(asset('js/admin-results.js')) ?>" nonce="<?= e(csp_nonce()) ?>"></script>
<?php $this->stop(); ?>
<?php endif; ?>
