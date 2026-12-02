<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);
$invalid = static fn (string $key): string => field_error($key) ? ' is-invalid' : '';
$err = static fn (string $key): string => ($m = field_error($key)) ? '<div class="invalid-feedback">' . e($m) . '</div>' : '';
?>
<ul class="nav nav-pills gap-2 mb-4">
    <li class="nav-item"><a class="nav-link" href="/admin/cursos">Cursos y niveles</a></li>
    <li class="nav-item"><a class="nav-link active" href="/admin/paralelos">Paralelos</a></li>
    <li class="nav-item"><a class="nav-link" href="/admin/periodos">Períodos</a></li>
</ul>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <form method="get" class="d-flex gap-2 align-items-end">
        <div>
            <label class="form-label small mb-1" for="period_id">Período académico</label>
            <select class="form-select" id="period_id" name="period_id" data-autosubmit>
                <?php foreach ($periods as $p): ?>
                    <option value="<?= (int) $p['id'] ?>"<?= (int) $periodId === (int) $p['id'] ? ' selected' : '' ?>>
                        <?= e($p['name']) ?><?= (int) $p['is_current'] ? ' (vigente)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
    </form>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Nuevo paralelo</div>
            <div class="card-body">
                <?php if ($courses === [] || $periodId === null): ?>
                    <p class="text-muted small mb-0">Activa al menos un curso y selecciona un período para crear paralelos.</p>
                <?php else: ?>
                    <form method="post" action="/admin/paralelos" novalidate>
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="section-period">Período <span class="text-danger">*</span></label>
                            <select class="form-select<?= $invalid('academic_period_id') ?>" id="section-period" name="academic_period_id" required>
                                <?php foreach ($periods as $p): ?>
                                    <option value="<?= (int) $p['id'] ?>"<?= (string) old('academic_period_id', $periodId) === (string) $p['id'] ? ' selected' : '' ?>><?= e($p['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= $err('academic_period_id') ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="section-course">Curso <span class="text-danger">*</span></label>
                            <select class="form-select<?= $invalid('course_id') ?>" id="section-course" name="course_id" required>
                                <option value="">Selecciona…</option>
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>"<?= (string) old('course_id') === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['level_name'] . ' · ' . $c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= $err('course_id') ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="section-name">Paralelo <span class="text-danger">*</span></label>
                            <input class="form-control<?= $invalid('name') ?>" id="section-name" name="name" maxlength="20" required value="<?= e(old('name')) ?>" placeholder="A, B, C…">
                            <?= $err('name') ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="section-order">Orden</label>
                            <input type="number" min="0" class="form-control<?= $invalid('sort_order') ?>" id="section-order" name="sort_order" value="<?= e(old('sort_order', '0')) ?>">
                            <?= $err('sort_order') ?>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" value="1" id="section-active" name="is_active"<?= old('is_active', '1') ? ' checked' : '' ?>>
                            <label class="form-check-label" for="section-active">Activo</label>
                        </div>
                        <button type="submit" class="btn btn-primary">Crear paralelo</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Paralelos del período</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Curso</th>
                            <th scope="col">Paralelo</th>
                            <th scope="col">Estado</th>
                            <th scope="col" class="text-end">Respuestas</th>
                            <th scope="col" class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($sections === []): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No hay paralelos para este período.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($sections as $s): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($s['course_name']) ?></div>
                                <div class="small text-muted"><?= e($s['period_name']) ?></div>
                            </td>
                            <td>
                                <details>
                                    <summary class="fw-semibold" style="cursor:pointer"><?= e($s['name']) ?></summary>
                                    <form method="post" action="/admin/paralelos/<?= (int) $s['id'] ?>" class="row g-2 mt-2">
                                        <?= csrf_field() ?><?= method_field('PUT') ?>
                                        <div class="col-12">
                                            <select class="form-select form-select-sm" name="course_id" required>
                                                <?php foreach ($courses as $c): ?>
                                                    <option value="<?= (int) $c['id'] ?>"<?= (int) $s['course_id'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
                                                <?php endforeach; ?>
                                                <?php if (!array_filter($courses, static fn ($c) => (int) $c['id'] === (int) $s['course_id'])): ?>
                                                    <option value="<?= (int) $s['course_id'] ?>" selected><?= e($s['course_name']) ?> (inactivo)</option>
                                                <?php endif; ?>
                                            </select>
                                        </div>
                                        <div class="col-6">
                                            <select class="form-select form-select-sm" name="academic_period_id" required>
                                                <?php foreach ($periods as $p): ?>
                                                    <option value="<?= (int) $p['id'] ?>"<?= (int) $s['academic_period_id'] === (int) $p['id'] ? ' selected' : '' ?>><?= e($p['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-3">
                                            <input class="form-control form-control-sm" name="name" value="<?= e($s['name']) ?>" maxlength="20" required>
                                        </div>
                                        <div class="col-3">
                                            <input type="number" class="form-control form-control-sm" name="sort_order" value="<?= (int) $s['sort_order'] ?>">
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-sm btn-outline-primary">Guardar cambios</button>
                                        </div>
                                    </form>
                                </details>
                            </td>
                            <td>
                                <?php if ((int) $s['is_active']): ?>
                                    <span class="badge text-bg-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end"><?= (int) $s['responses_count'] ?></td>
                            <td class="text-end text-nowrap">
                                <form method="post" action="/admin/paralelos/<?= (int) $s['id'] ?>/estado" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="<?= (int) $s['is_active'] ? 'Desactivar' : 'Activar' ?>">
                                        <i class="bi <?= (int) $s['is_active'] ? 'bi-toggle-on' : 'bi-toggle-off' ?>" aria-hidden="true"></i>
                                        <span class="visually-hidden"><?= (int) $s['is_active'] ? 'Desactivar' : 'Activar' ?></span>
                                    </button>
                                </form>
                                <form method="post" action="/admin/paralelos/<?= (int) $s['id'] ?>" class="d-inline" onsubmit="return confirm('¿Eliminar este paralelo? Solo es posible si no tiene respuestas.');">
                                    <?= csrf_field() ?><?= method_field('DELETE') ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar"<?= (int) $s['responses_count'] > 0 ? ' disabled' : '' ?>>
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                        <span class="visually-hidden">Eliminar</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white small text-muted">
                Los paralelos con respuestas no se eliminan: desactívalos para ocultarlos del formulario público.
            </div>
        </div>
    </div>
</div>
