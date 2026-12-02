<?php
/** @var \App\Core\View $this */
use App\Services\SurveyStatusService;

$this->layout('layouts/admin', ['title' => $title]);
$statuses = (array) config('surveys.statuses');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="get" class="d-flex gap-2 align-items-center">
        <?php if ($builderMode): ?><input type="hidden" name="vista" value="preguntas"><?php endif; ?>
        <label for="estado" class="small text-muted">Estado</label>
        <select id="estado" name="estado" class="form-select form-select-sm" data-autosubmit>
            <option value="">Vigentes (sin archivadas)</option>
            <?php foreach ($statuses as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= $status === $key ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <?php if (can('surveys.manage')): ?>
        <a href="/admin/encuestas/crear" class="btn btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i> Nueva encuesta</a>
    <?php endif; ?>
</div>

<?php if ($builderMode): ?>
    <p class="text-muted small">Selecciona la encuesta cuyas secciones y preguntas deseas administrar.</p>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Encuesta</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Versión vigente</th>
                    <th scope="col">Período</th>
                    <th scope="col">Vigencia</th>
                    <th scope="col" class="text-end">Respuestas</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($surveys === []): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No hay encuestas para el filtro seleccionado.</td></tr>
            <?php endif; ?>
            <?php foreach ($surveys as $s): ?>
                <tr>
                    <td>
                        <a href="/admin/encuestas/<?= (int) $s['id'] ?>" class="fw-semibold text-decoration-none"><?= e($s['title']) ?></a>
                        <div class="small text-muted">/encuesta/<?= e($s['slug']) ?></div>
                    </td>
                    <td><span class="badge <?= e(SurveyStatusService::badgeClass($s['status'])) ?>"><?= e(SurveyStatusService::label($s['status'])) ?></span></td>
                    <td><?= $s['version_number'] ? 'v' . (int) $s['version_number'] : '<span class="text-muted">Sin publicar</span>' ?></td>
                    <td><?= e($s['period_name'] ?? '—') ?></td>
                    <td class="small">
                        <?= $s['starts_at'] ? 'Desde ' . e(local_datetime($s['starts_at'])) : 'Sin fecha de inicio' ?><br>
                        <?= $s['ends_at'] ? 'Hasta ' . e(local_datetime($s['ends_at'])) : 'Sin fecha de cierre' ?>
                    </td>
                    <td class="text-end"><?= (int) $s['responses_count'] ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="/admin/encuestas/<?= (int) $s['id'] ?>/preguntas" title="Secciones y preguntas"><i class="bi bi-list-ol" aria-hidden="true"></i><span class="visually-hidden">Secciones y preguntas</span></a>
                        <a class="btn btn-sm btn-outline-secondary" href="/admin/encuestas/<?= (int) $s['id'] ?>/vista-previa" title="Vista previa" target="_blank" rel="noopener"><i class="bi bi-eye" aria-hidden="true"></i><span class="visually-hidden">Vista previa</span></a>
                        <?php if (can('statistics.view')): ?>
                            <a class="btn btn-sm btn-outline-secondary" href="/admin/estadisticas?survey_id=<?= (int) $s['id'] ?>" title="Estadísticas"><i class="bi bi-bar-chart" aria-hidden="true"></i><span class="visually-hidden">Estadísticas</span></a>
                        <?php endif; ?>
                        <a class="btn btn-sm btn-outline-secondary" href="/admin/encuestas/<?= (int) $s['id'] ?>" title="Detalle"><i class="bi bi-three-dots" aria-hidden="true"></i><span class="visually-hidden">Detalle</span></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
