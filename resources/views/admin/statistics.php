<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);
$query = http_build_query(array_filter($filters, static fn ($v) => $v !== null && $v !== ''));
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="text-muted mb-0 small">Calculado a partir de la base de datos · Actualizado: <span data-generated-at>—</span></p>
    <?= $this->insert('components/export-buttons', ['filters' => $filters]) ?>
</div>

<?= $this->insert('components/stats-filters', ['filters' => $filters, 'options' => $options, 'full' => true]) ?>

<div id="stats-app" data-api="/admin/api/estadisticas?<?= e($query) ?>" data-terms-api="<?= can('suggestions.view') ? '/admin/api/sugerencias?' . e($query) : '' ?>">
    <div class="alert alert-info d-none" data-state-message role="status"></div>

    <div class="row g-3 mb-4" data-section="kpis">
        <?php foreach ([['total', 'Respuestas'], ['overall_avg', 'Promedio general (1-5)'], ['satisfaction_pct', 'Satisfacción general'], ['recommendation_pct', 'Recomendación']] as [$key, $label]): ?>
            <div class="col-6 col-lg-3">
                <div class="kpi-card card"><div class="card-body">
                    <div class="kpi-value" data-kpi="<?= e($key) ?>">—</div>
                    <div class="kpi-label"><?= e($label) ?></div>
                    <div class="kpi-foot" data-kpi-foot="<?= e($key) ?>"></div>
                </div></div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card chart-card mb-4">
        <div class="card-header">Resultados por categoría</div>
        <div class="card-body p-0"><div class="table-responsive" data-table="categories"></div></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-5"><?= $this->insert('components/chart-card', ['id' => 'chart-overall', 'title' => 'Distribución de satisfacción general']) ?></div>
        <div class="col-lg-7"><?= $this->insert('components/chart-card', ['id' => 'chart-categories', 'title' => 'Satisfacción por categorías (%)']) ?></div>
        <div class="col-12"><?= $this->insert('components/chart-card', ['id' => 'chart-questions', 'title' => 'Satisfacción por pregunta (%)', 'tall' => true]) ?></div>
    </div>

    <div class="card chart-card mb-4">
        <div class="card-header">Resultados por pregunta</div>
        <div class="card-body p-0"><div class="table-responsive" data-table="questions"></div></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6"><?= $this->insert('components/chart-card', ['id' => 'chart-compare-courses', 'title' => 'Satisfacción general por curso (%)', 'note' => 'Solo cursos con al menos ' . $k . ' respuestas válidas.']) ?></div>
        <div class="col-lg-6"><?= $this->insert('components/chart-card', ['id' => 'chart-compare-groups', 'title' => 'Satisfacción general por grupo (%)', 'note' => 'Solo grupos con al menos ' . $k . ' respuestas válidas.']) ?></div>
        <div class="col-lg-4"><?= $this->insert('components/chart-card', ['id' => 'chart-groups', 'title' => 'Participación por grupo']) ?></div>
        <div class="col-lg-4"><?= $this->insert('components/chart-card', ['id' => 'chart-frequency', 'title' => 'Frecuencia de consumo']) ?></div>
        <div class="col-lg-4"><?= $this->insert('components/chart-card', ['id' => 'chart-recommendation', 'title' => 'Recomendación']) ?></div>
        <div class="col-lg-6"><?= $this->insert('components/chart-card', ['id' => 'chart-courses', 'title' => 'Participación por curso']) ?></div>
        <div class="col-lg-6"><?= $this->insert('components/chart-card', ['id' => 'chart-sections', 'title' => 'Participación por paralelo']) ?></div>
        <div class="col-12"><?= $this->insert('components/chart-card', ['id' => 'chart-daily', 'title' => 'Evolución diaria de respuestas']) ?></div>
        <div class="col-lg-6"><?= $this->insert('components/chart-card', ['id' => 'chart-improvements', 'title' => 'Aspectos a mejorar', 'note' => 'Selección múltiple: los porcentajes pueden sumar más de 100 %.', 'tall' => true]) ?></div>
        <div class="col-lg-6"><?= $this->insert('components/chart-card', ['id' => 'chart-reasons', 'title' => 'Motivos para no consumir', 'note' => 'Selección múltiple: los porcentajes pueden sumar más de 100 %.', 'tall' => true]) ?></div>
        <div class="col-12"><?= $this->insert('components/chart-card', ['id' => 'chart-historical', 'title' => 'Comparación histórica (%)']) ?></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card chart-card h-100">
                <div class="card-header"><i class="bi bi-lightbulb text-warning" aria-hidden="true"></i> Oportunidades de mejora</div>
                <div class="card-body p-0"><div class="table-responsive" data-table="opportunities"></div></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card chart-card h-100">
                <div class="card-header"><i class="bi bi-trophy text-success" aria-hidden="true"></i> Fortalezas</div>
                <div class="card-body p-0"><div class="table-responsive" data-table="strengths"></div></div>
            </div>
        </div>
    </div>

    <div class="card chart-card mb-4">
        <div class="card-header">Comparación histórica</div>
        <div class="card-body p-0"><div class="table-responsive" data-table="historical"></div></div>
    </div>

    <?php if (can('suggestions.view')): ?>
        <div class="card chart-card mb-4">
            <div class="card-header">Solicitudes de productos más frecuentes</div>
            <div class="card-body">
                <p class="small text-muted">Términos mencionados por al menos dos participantes en la pregunta de nuevos productos. Es un apoyo para la lectura de comentarios; revise las sugerencias completas en el módulo Sugerencias.</p>
                <div data-terms class="d-flex flex-wrap gap-2"><span class="text-muted small">—</span></div>
            </div>
        </div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header">Metodología de cálculo</div>
        <div class="card-body small">
            <ul class="mb-0">
                <?php foreach ($methodology as $line): ?><li><?= e($line) ?></li><?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('vendor/chartjs/chart.umd.min.js')) ?>" nonce="<?= e(csp_nonce()) ?>"></script>
<script src="<?= e(asset('js/admin-stats.js')) ?>" nonce="<?= e(csp_nonce()) ?>"></script>
<?php $this->stop(); ?>
