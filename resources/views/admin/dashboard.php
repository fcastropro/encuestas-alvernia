<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);
$query = http_build_query(array_filter($filters, static fn ($v) => $v !== null && $v !== ''));
$kpis = [
    ['total', 'bi-clipboard-check', 'Encuestas completadas', 'Respuestas registradas'],
    ['overall_avg', 'bi-star-half', 'Calificación general promedio', 'Sobre 5 · pregunta de satisfacción general'],
    ['satisfaction_pct', 'bi-emoji-smile', 'Satisfacción general', 'Respuestas 4 y 5'],
    ['neutral_pct', 'bi-emoji-neutral', 'Respuestas neutrales', 'Respuestas 3'],
    ['dissatisfaction_pct', 'bi-emoji-frown', 'Insatisfacción general', 'Respuestas 1 y 2'],
    ['recommendation_pct', 'bi-hand-thumbs-up', 'Recomendación', 'Sí / (Sí + Tal vez + No)'],
    ['students', 'bi-backpack', 'Estudiantes', 'Participantes'],
    ['teachers', 'bi-person-workspace', 'Docentes', 'Participantes'],
    ['administrative', 'bi-briefcase', 'Personal administrativo', 'Participantes'],
    ['parents', 'bi-people', 'Padres o representantes', 'Participantes'],
    ['suggestions', 'bi-chat-left-text', 'Sugerencias recibidas', 'Participantes con comentarios'],
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="text-muted mb-0 small">Datos en tiempo real desde MySQL · Actualizado: <span data-generated-at>—</span></p>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-primary no-print" data-refresh><i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Actualizar</button>
        <?= $this->insert('components/export-buttons', ['filters' => $filters]) ?>
    </div>
</div>

<?= $this->insert('components/stats-filters', ['filters' => $filters, 'options' => $options, 'full' => false]) ?>

<div id="stats-app" data-api="/admin/api/dashboard?<?= e($query) ?>" data-auto-refresh="60">
    <div class="alert alert-info d-none" data-state-message role="status"></div>

    <div class="row g-3 mb-4" data-section="kpis">
        <?php foreach ($kpis as [$key, $icon, $label, $foot]): ?>
            <div class="col-6 col-md-4 col-xl-3">
                <div class="kpi-card card">
                    <div class="card-body d-flex gap-3">
                        <span class="kpi-icon" aria-hidden="true"><i class="bi <?= e($icon) ?>"></i></span>
                        <div class="min-w-0">
                            <div class="kpi-value" data-kpi="<?= e($key) ?>">—</div>
                            <div class="kpi-label"><?= e($label) ?></div>
                            <div class="kpi-foot" data-kpi-foot="<?= e($key) ?>"><?= e($foot) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        <div class="col-12 col-md-8 col-xl-6">
            <div class="kpi-card card">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="kpi-label mb-1"><i class="bi bi-trophy text-success" aria-hidden="true"></i> Categoría mejor evaluada</div>
                            <div class="fw-semibold" data-kpi="best_category">—</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="kpi-label mb-1"><i class="bi bi-exclamation-triangle text-warning" aria-hidden="true"></i> Mayor oportunidad de mejora</div>
                            <div class="fw-semibold" data-kpi="worst_category">—</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4"><?= $this->insert('components/chart-card', ['id' => 'chart-overall', 'title' => '1. Distribución de satisfacción general']) ?></div>
        <div class="col-lg-8"><?= $this->insert('components/chart-card', ['id' => 'chart-categories', 'title' => '2. Satisfacción por categorías (% respuestas 4 y 5)']) ?></div>
        <div class="col-lg-4"><?= $this->insert('components/chart-card', ['id' => 'chart-groups', 'title' => '3. Participación por grupo']) ?></div>
        <div class="col-lg-4"><?= $this->insert('components/chart-card', ['id' => 'chart-frequency', 'title' => '6. Frecuencia de consumo']) ?></div>
        <div class="col-lg-4"><?= $this->insert('components/chart-card', ['id' => 'chart-recommendation', 'title' => '11. Distribución de recomendación']) ?></div>
        <div class="col-lg-6"><?= $this->insert('components/chart-card', ['id' => 'chart-courses', 'title' => '4. Participación por curso']) ?></div>
        <div class="col-lg-6"><?= $this->insert('components/chart-card', ['id' => 'chart-sections', 'title' => '5. Participación por paralelo']) ?></div>
        <div class="col-12"><?= $this->insert('components/chart-card', ['id' => 'chart-daily', 'title' => '7. Evolución diaria de respuestas']) ?></div>
        <div class="col-12"><?= $this->insert('components/chart-card', ['id' => 'chart-questions', 'title' => '8. Satisfacción por pregunta (%)', 'tall' => true]) ?></div>
        <div class="col-lg-6"><?= $this->insert('components/chart-card', ['id' => 'chart-compare-courses', 'title' => '9. Satisfacción general por curso (%)', 'note' => 'Solo cursos con al menos ' . $k . ' respuestas válidas.']) ?></div>
        <div class="col-lg-6"><?= $this->insert('components/chart-card', ['id' => 'chart-compare-groups', 'title' => '10. Satisfacción general por grupo (%)', 'note' => 'Solo grupos con al menos ' . $k . ' respuestas válidas.']) ?></div>
        <div class="col-lg-6"><?= $this->insert('components/chart-card', ['id' => 'chart-improvements', 'title' => '12. Principales aspectos a mejorar', 'note' => 'Selección múltiple: los porcentajes pueden sumar más de 100 %.', 'tall' => true]) ?></div>
        <div class="col-lg-6"><?= $this->insert('components/chart-card', ['id' => 'chart-reasons', 'title' => '13. Motivos para no consumir en el bar', 'note' => 'Selección múltiple: los porcentajes pueden sumar más de 100 %.', 'tall' => true]) ?></div>
        <div class="col-12"><?= $this->insert('components/chart-card', ['id' => 'chart-historical', 'title' => '14. Comparación histórica entre ediciones o períodos (%)']) ?></div>
    </div>

    <div class="card chart-card mt-4">
        <div class="card-header"><i class="bi bi-lightbulb text-warning" aria-hidden="true"></i> Oportunidades de mejora (preguntas con menor satisfacción)</div>
        <div class="card-body p-0"><div class="table-responsive" data-table="opportunities"></div></div>
    </div>
    <p class="small text-muted mt-3">Los niveles de semaforización (Excelente, Muy bueno, Bueno, Requiere mejora, Crítico) son criterios internos propuestos, no estándares oficiales.</p>
</div>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('vendor/chartjs/chart.umd.min.js')) ?>" nonce="<?= e(csp_nonce()) ?>"></script>
<script src="<?= e(asset('js/admin-stats.js')) ?>" nonce="<?= e(csp_nonce()) ?>"></script>
<?php $this->stop(); ?>
