<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);
$currentSection = null;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <a href="/admin/respuestas?survey_id=<?= (int) $response['survey_id'] ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left" aria-hidden="true"></i> Volver al listado</a>
    </div>
    <div class="small text-muted">Combo grupo+curso: <?= (int) $comboCount ?> respuesta(s) · umbral k=<?= (int) $k ?></div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="small text-muted">Encuesta</div>
                <div class="fw-semibold"><?= e($response['survey_title']) ?> <span class="text-muted fw-normal">v<?= (int) $response['version_number'] ?></span></div>
            </div>
            <div class="col-md-4">
                <div class="small text-muted">Enviada</div>
                <div><?= e(local_datetime($response['submitted_at'])) ?></div>
            </div>
            <div class="col-md-4">
                <div class="small text-muted">Identificador público</div>
                <code><?= e($response['public_id']) ?></code>
            </div>
            <div class="col-md-3">
                <div class="small text-muted">Grupo</div>
                <div><?= e($response['participant_group_label'] ?: '—') ?></div>
            </div>
            <div class="col-md-3">
                <div class="small text-muted">Curso / paralelo</div>
                <div>
                    <?php if ($response['course_name']): ?>
                        <?= e($response['course_name']) ?><?= $response['section_name'] ? ' · ' . e($response['section_name']) : '' ?>
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-3">
                <div class="small text-muted">Frecuencia</div>
                <div><?= e($response['frequency_label'] ?: '—') ?></div>
            </div>
            <div class="col-md-3">
                <div class="small text-muted">Período</div>
                <div><?= e($response['period_name'] ?: '—') ?></div>
            </div>
        </div>
        <p class="small text-muted mb-0 mt-3">No se almacena ni muestra dirección IP ni huella de dispositivo.</p>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Respuestas por pregunta</div>
    <div class="list-group list-group-flush">
        <?php if ($answers === []): ?>
            <div class="list-group-item text-muted">Sin respuestas registradas.</div>
        <?php endif; ?>
        <?php foreach ($answers as $a): ?>
            <?php if ($currentSection !== $a['section_title']): $currentSection = $a['section_title']; ?>
                <div class="list-group-item bg-light fw-semibold"><?= e($currentSection) ?></div>
            <?php endif; ?>
            <div class="list-group-item">
                <div class="small text-muted mb-1">
                    <?php if ($a['number_label']): ?><span class="me-1"><?= e($a['number_label']) ?>.</span><?php endif; ?>
                    <code class="me-1"><?= e($a['code']) ?></code>
                    <span class="badge text-bg-light border"><?= e($a['type']) ?></span>
                </div>
                <div class="fw-semibold mb-1"><?= e($a['question_text']) ?></div>
                <div><?= nl2br(e($a['display'])) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
