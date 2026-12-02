<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);
$statusLabels = ['pending' => 'Pendiente', 'reviewed' => 'Revisada', 'discarded' => 'Descartada'];
$redirectQuery = array_filter(array_merge($filters, [
    'status' => $status !== '' ? $status : null,
    'category' => $category !== '' ? $category : null,
    'q' => $q !== '' ? $q : null,
    'question_code' => $questionCode !== '' ? $questionCode : null,
    'page' => $page > 1 ? $page : null,
]), static fn ($v) => $v !== null && $v !== '');
$redirectPath = path('/admin/sugerencias', $redirectQuery);
?>
<p class="text-muted small mb-3">
    Comentarios abiertos para revisión. Por privacidad no se muestran curso, paralelo ni hora exacta junto al texto.
</p>

<?= $this->insert('components/stats-filters', ['filters' => $filters, 'options' => $options, 'full' => false, 'action' => '/admin/sugerencias']) ?>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <form method="get" action="/admin/sugerencias" class="card border-0 shadow-sm">
            <div class="card-body">
                <?php foreach ($filters as $key => $value): if ($value === null || $value === '') { continue; } ?>
                    <input type="hidden" name="<?= e($key) ?>" value="<?= e((string) $value) ?>">
                <?php endforeach; ?>
                <div class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small mb-1" for="status">Estado</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">Todos</option>
                            <?php foreach ($statusLabels as $code => $label): ?>
                                <option value="<?= e($code) ?>"<?= $status === $code ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1" for="category">Categoría</label>
                        <select class="form-select" id="category" name="category">
                            <option value="">Todas</option>
                            <?php foreach ($categories as $code => $label): ?>
                                <option value="<?= e($code) ?>"<?= $category === $code ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1" for="q">Buscar texto</label>
                        <input type="search" class="form-control" id="q" name="q" value="<?= e($q) ?>" maxlength="100">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Términos frecuentes (menú)</div>
            <div class="card-body">
                <?php if ($frequentTerms === []): ?>
                    <p class="small text-muted mb-0">Sin datos suficientes (mínimo <?= (int) $k ?> respuestas) o sin comentarios de menú.</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0 small">
                        <?php foreach ($frequentTerms as $term): ?>
                            <li class="d-flex justify-content-between border-bottom py-1">
                                <span><?= e($term['term']) ?></span>
                                <span class="text-muted"><?= (int) $term['count'] ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
            <?php if ($canExport): ?>
                <div class="card-footer bg-white">
                    <form method="post" action="/admin/sugerencias/exportar">
                        <?= csrf_field() ?>
                        <?php foreach ($filters as $key => $value): if ($value === null || $value === '') { continue; } ?>
                            <input type="hidden" name="<?= e($key) ?>" value="<?= e((string) $value) ?>">
                        <?php endforeach; ?>
                        <button type="submit" class="btn btn-outline-success btn-sm w-100">
                            <i class="bi bi-download" aria-hidden="true"></i> Exportar revisadas (CSV)
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="h6 mb-0"><?= (int) $total ?> sugerencia(s)</h2>
</div>

<?php if ($rows === []): ?>
    <div class="alert alert-light border">No hay sugerencias para los filtros seleccionados.</div>
<?php endif; ?>

<?php foreach ($rows as $row): ?>
    <?php
    $rawText = trim((string) ($row['text_value'] ?: $row['other_text'] ?: ''));
    $badge = match ($row['status']) {
        'reviewed' => 'success',
        'discarded' => 'secondary',
        default => 'warning',
    };
    ?>
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                <div>
                    <span class="badge text-bg-<?= $badge ?>"><?= e($statusLabels[$row['status']] ?? $row['status']) ?></span>
                    <?php if ($row['category']): ?>
                        <span class="badge text-bg-light border"><?= e($categories[$row['category']] ?? $row['category']) ?></span>
                    <?php endif; ?>
                    <span class="small text-muted ms-1"><?= e($row['question_code']) ?> · <?= e($row['submitted_date']) ?></span>
                </div>
                <?php if ($row['reviewer']): ?>
                    <div class="small text-muted">Revisó: <?= e($row['reviewer']) ?><?= $row['reviewed_at'] ? ' · ' . e(local_datetime($row['reviewed_at'])) : '' ?></div>
                <?php endif; ?>
            </div>
            <div class="small text-muted mb-1"><?= e(($row['number_label'] ? $row['number_label'] . '. ' : '') . $row['question_text']) ?></div>
            <blockquote class="border-start border-3 ps-3 mb-3"><?= nl2br(e($rawText)) ?></blockquote>

            <?php if ($canManage): ?>
                <form method="post" action="/admin/sugerencias/<?= (int) $row['answer_id'] ?>" class="row g-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="redirect" value="<?= e($redirectPath) ?>">
                    <div class="col-md-2">
                        <label class="form-label small mb-1" for="status-<?= (int) $row['answer_id'] ?>">Estado</label>
                        <select class="form-select form-select-sm" id="status-<?= (int) $row['answer_id'] ?>" name="status" required>
                            <?php foreach ($statusLabels as $code => $label): ?>
                                <option value="<?= e($code) ?>"<?= $row['status'] === $code ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1" for="cat-<?= (int) $row['answer_id'] ?>">Categoría</label>
                        <select class="form-select form-select-sm" id="cat-<?= (int) $row['answer_id'] ?>" name="category">
                            <option value="">Sin clasificar</option>
                            <?php foreach ($categories as $code => $label): ?>
                                <option value="<?= e($code) ?>"<?= (string) $row['category'] === (string) $code ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1" for="san-<?= (int) $row['answer_id'] ?>">Texto depurado (exportación)</label>
                        <textarea class="form-control form-control-sm" id="san-<?= (int) $row['answer_id'] ?>" name="sanitized_text" rows="2" maxlength="5000"><?= e($row['sanitized_text'] ?: $rawText) ?></textarea>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1" for="note-<?= (int) $row['answer_id'] ?>">Nota interna</label>
                        <textarea class="form-control form-control-sm" id="note-<?= (int) $row['answer_id'] ?>" name="admin_note" rows="2" maxlength="500"><?= e($row['admin_note'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-sm btn-primary">Guardar revisión</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

<?php if ($pages > 1): ?>
    <nav class="d-flex justify-content-between align-items-center" aria-label="Paginación">
        <span class="small text-muted">Página <?= (int) $page ?> de <?= (int) $pages ?></span>
        <ul class="pagination pagination-sm mb-0">
            <?php if ($page > 1): ?>
                <li class="page-item"><a class="page-link" href="<?= e(path('/admin/sugerencias', $redirectQuery + ['page' => $page - 1])) ?>">Anterior</a></li>
            <?php endif; ?>
            <?php if ($page < $pages): ?>
                <li class="page-item"><a class="page-link" href="<?= e(path('/admin/sugerencias', $redirectQuery + ['page' => $page + 1])) ?>">Siguiente</a></li>
            <?php endif; ?>
        </ul>
    </nav>
<?php endif; ?>
