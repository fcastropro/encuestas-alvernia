<?php
/**
 * Filtros administrativos (GET). $filters: filtros normalizados; $options: StatisticsService::filterOptions(); $full: todos los filtros.
 * @var array<string, mixed> $filters
 * @var array<string, mixed> $options
 */
$full = $full ?? true;
$action = $action ?? app(\App\Core\Request::class)->path();
$sel = static fn ($a, $b): string => (string) $a === (string) $b && $a !== null && $a !== '' ? ' selected' : '';
?>
<form method="get" action="<?= e($action) ?>" class="filter-card card mb-4 no-print" aria-label="Filtros de estadísticas">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1" for="f-survey">Encuesta</label>
                <select class="form-select" id="f-survey" name="survey_id" data-autosubmit>
                    <?php foreach ($options['surveys'] as $s): ?>
                        <option value="<?= (int) $s['id'] ?>"<?= $sel($filters['survey_id'], $s['id']) ?>><?= e($s['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1" for="f-from">Fecha inicial</label>
                <input type="date" class="form-control" id="f-from" name="date_from" value="<?= e($filters['date_from']) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1" for="f-to">Fecha final</label>
                <input type="date" class="form-control" id="f-to" name="date_to" value="<?= e($filters['date_to']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="f-group">Grupo</label>
                <select class="form-select" id="f-group" name="group">
                    <option value="">Todos</option>
                    <?php foreach ($options['groups'] as $code => $label): ?>
                        <option value="<?= e($code) ?>"<?= $sel($filters['group'], $code) ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="f-period">Período académico</label>
                <select class="form-select" id="f-period" name="period_id">
                    <option value="">Todos</option>
                    <?php foreach ($options['periods'] as $p): ?>
                        <option value="<?= (int) $p['id'] ?>"<?= $sel($filters['period_id'], $p['id']) ?>><?= e($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($full): ?>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1" for="f-version">Versión</label>
                    <select class="form-select" id="f-version" name="version_id">
                        <option value="">Todas</option>
                        <?php foreach ($options['versions'] as $v): ?>
                            <option value="<?= (int) $v['id'] ?>"<?= $sel($filters['version_id'], $v['id']) ?>>v<?= (int) $v['version_number'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1" for="f-level">Nivel educativo</label>
                    <select class="form-select" id="f-level" name="level_id">
                        <option value="">Todos</option>
                        <?php foreach ($options['levels'] as $l): ?>
                            <option value="<?= (int) $l['id'] ?>"<?= $sel($filters['level_id'], $l['id']) ?>><?= e($l['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1" for="f-course">Curso</label>
                    <select class="form-select" id="f-course" name="course_id" data-sections-target="#f-section">
                        <option value="">Todos</option>
                        <?php foreach ($options['courses'] as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" data-level="<?= (int) $c['educational_level_id'] ?>"<?= $sel($filters['course_id'], $c['id']) ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1" for="f-section">Paralelo</label>
                    <select class="form-select" id="f-section" name="section_id">
                        <option value="">Todos</option>
                        <?php foreach ($options['sections'] as $s): ?>
                            <option value="<?= (int) $s['id'] ?>"<?= $sel($filters['section_id'], $s['id']) ?>><?= e($s['name'] . ' (' . $s['period'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1" for="f-frequency">Frecuencia de consumo</label>
                    <select class="form-select" id="f-frequency" name="frequency">
                        <option value="">Todas</option>
                        <?php foreach ($options['frequencies'] as $code => $label): ?>
                            <option value="<?= e($code) ?>"<?= $sel($filters['frequency'], $code) ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1" for="f-satisfaction">Satisfacción general</label>
                    <select class="form-select" id="f-satisfaction" name="satisfaction">
                        <option value="">Todos los niveles</option>
                        <?php foreach ($options['likert'] as $v => $meta): ?>
                            <option value="<?= (int) $v ?>"<?= $sel($filters['satisfaction'], $v) ?>><?= (int) $v ?> · <?= e($meta['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1" for="f-category">Categoría</label>
                    <select class="form-select" id="f-category" name="category">
                        <option value="">Todas</option>
                        <?php foreach ($options['categories'] as $code => $label): ?>
                            <option value="<?= e($code) ?>"<?= $sel($filters['category'], $code) ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label small mb-1" for="f-question">Pregunta</label>
                    <select class="form-select" id="f-question" name="question">
                        <option value="">Todas</option>
                        <?php foreach ($options['questions'] as $code => $label): ?>
                            <option value="<?= e($code) ?>"<?= $sel($filters['question'], $code) ?>><?= e(mb_strimwidth($label, 0, 90, '…')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="col-md-<?= $full ? '4' : '12' ?> d-flex gap-2 justify-content-end">
                <a class="btn btn-outline-secondary" href="<?= e($action) ?>?survey_id=<?= (int) $filters['survey_id'] ?>"><i class="bi bi-x-circle" aria-hidden="true"></i> Limpiar filtros</a>
                <button type="submit" class="btn btn-primary" data-allow-resubmit="1"><i class="bi bi-funnel" aria-hidden="true"></i> Aplicar</button>
            </div>
        </div>
    </div>
</form>
