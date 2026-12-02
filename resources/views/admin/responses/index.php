<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);
$queryBase = array_filter(array_merge($filters, ['q' => $q !== '' ? $q : null]), static fn ($v) => $v !== null && $v !== '');
?>
<p class="text-muted small mb-3">
    Listado anónimo de participaciones. El detalle individual requiere permiso adicional y se oculta si el grupo+curso tiene menos de <?= (int) $k ?> respuestas.
</p>

<?= $this->insert('components/stats-filters', ['filters' => $filters, 'options' => $options, 'full' => true, 'action' => '/admin/respuestas']) ?>

<form method="get" action="/admin/respuestas" class="card border-0 shadow-sm mb-3">
    <div class="card-body py-3">
        <?php foreach ($filters as $key => $value): if ($value === null || $value === '') { continue; } ?>
            <input type="hidden" name="<?= e($key) ?>" value="<?= e((string) $value) ?>">
        <?php endforeach; ?>
        <div class="row g-2 align-items-end">
            <div class="col-md-8">
                <label class="form-label small mb-1" for="q">Buscar</label>
                <input type="search" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="UUID, curso, paralelo, grupo o frecuencia" maxlength="80">
            </div>
            <div class="col-md-4 d-flex gap-2 justify-content-end">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search" aria-hidden="true"></i> Buscar</button>
            </div>
        </div>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Respuestas</span>
        <span class="small text-muted"><?= (int) $total ?> registro(s)</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Fecha</th>
                    <th scope="col">Encuesta</th>
                    <th scope="col">Grupo</th>
                    <th scope="col">Curso / paralelo</th>
                    <th scope="col">Frecuencia</th>
                    <th scope="col">Identificador</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($rows === []): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No hay respuestas para los filtros seleccionados.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="small text-nowrap"><?= e(local_datetime($r['submitted_at'])) ?></td>
                    <td>
                        <div class="fw-semibold"><?= e($r['survey_title']) ?></div>
                        <div class="small text-muted">v<?= (int) $r['version_number'] ?></div>
                    </td>
                    <td><?= e($r['participant_group_label'] ?: '—') ?></td>
                    <td>
                        <?php if ($r['course_name']): ?>
                            <?= e($r['course_name']) ?><?= $r['section_name'] ? ' · ' . e($r['section_name']) : '' ?>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($r['frequency_label'] ?: '—') ?></td>
                    <td><code class="small"><?= e($r['public_id']) ?></code></td>
                    <td class="text-end">
                        <?php if ($canViewDetail): ?>
                            <a class="btn btn-sm btn-outline-primary" href="/admin/respuestas/<?= e($r['public_id']) ?>">Ver</a>
                        <?php else: ?>
                            <span class="small text-muted">Sin permiso de detalle</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center">
            <span class="small text-muted">Página <?= (int) $page ?> de <?= (int) $pages ?></span>
            <nav aria-label="Paginación">
                <ul class="pagination pagination-sm mb-0">
                    <?php if ($page > 1): ?>
                        <li class="page-item"><a class="page-link" href="<?= e(path('/admin/respuestas', $queryBase + ['page' => $page - 1])) ?>">Anterior</a></li>
                    <?php endif; ?>
                    <?php if ($page < $pages): ?>
                        <li class="page-item"><a class="page-link" href="<?= e(path('/admin/respuestas', $queryBase + ['page' => $page + 1])) ?>">Siguiente</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>
