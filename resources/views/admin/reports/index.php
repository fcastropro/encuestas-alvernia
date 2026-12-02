<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="text-muted mb-0 small">
        Exporta informes PDF o Excel con los mismos criterios del módulo de estadísticas.
        <?php if ($total < $k): ?>
            <span class="text-warning">El conjunto actual tiene <?= (int) $total ?> respuesta(s); el mínimo de privacidad es <?= (int) $k ?>.</span>
        <?php else: ?>
            Conjunto actual: <strong><?= (int) $total ?></strong> respuestas.
        <?php endif; ?>
    </p>
    <?= $this->insert('components/export-buttons', ['filters' => $filters]) ?>
</div>

<?= $this->insert('components/stats-filters', ['filters' => $filters, 'options' => $options, 'full' => true, 'action' => '/admin/reportes']) ?>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Contenido de los reportes</div>
            <div class="card-body small">
                <p class="mb-2">Ambos formatos incluyen, cuando hay suficientes respuestas:</p>
                <ul class="mb-3">
                    <li>Portada / resumen con filtros aplicados</li>
                    <li>Indicadores clave (respuestas, satisfacción, recomendación)</li>
                    <li>Resultados por categoría y por pregunta</li>
                    <li>Participación (grupo, curso, paralelo, frecuencia)</li>
                    <li>Aspectos a mejorar y sugerencias revisadas</li>
                    <li>Metodología de cálculo</li>
                </ul>
                <p class="mb-0 text-muted">El Excel agrega una hoja de respuestas individuales solo si tienes permiso de detalle y el conjunto supera el mínimo de privacidad. Los textos se escapan para evitar inyección de fórmulas.</p>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Filtros vigentes</div>
            <div class="card-body">
                <?php if ($described === []): ?>
                    <p class="text-muted small mb-0">Solo la encuesta predeterminada. Ajusta los filtros y pulsa «Aplicar».</p>
                <?php else: ?>
                    <dl class="row small mb-0">
                        <?php foreach ($described as $label => $value): ?>
                            <dt class="col-5"><?= e($label) ?></dt>
                            <dd class="col-7"><?= e($value) ?></dd>
                        <?php endforeach; ?>
                    </dl>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
