<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);
$invalid = static fn (string $key): string => field_error($key) ? ' is-invalid' : '';
$err = static fn (string $key): string => ($m = field_error($key)) ? '<div class="invalid-feedback">' . e($m) . '</div>' : '';
?>
<ul class="nav nav-pills gap-2 mb-4">
    <li class="nav-item"><a class="nav-link active" href="/admin/cursos">Cursos y niveles</a></li>
    <li class="nav-item"><a class="nav-link" href="/admin/paralelos">Paralelos</a></li>
    <li class="nav-item"><a class="nav-link" href="/admin/periodos">Períodos</a></li>
</ul>

<div class="row g-4">
    <div class="col-xl-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Nuevo curso</div>
            <div class="card-body">
                <form method="post" action="/admin/cursos" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="course-level">Nivel educativo <span class="text-danger">*</span></label>
                        <select class="form-select<?= $invalid('educational_level_id') ?>" id="course-level" name="educational_level_id" required>
                            <option value="">Selecciona…</option>
                            <?php foreach ($levels as $l): ?>
                                <option value="<?= (int) $l['id'] ?>"<?= (string) old('educational_level_id') === (string) $l['id'] ? ' selected' : '' ?>><?= e($l['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $err('educational_level_id') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="course-name">Nombre <span class="text-danger">*</span></label>
                        <input class="form-control<?= $invalid('name') ?>" id="course-name" name="name" maxlength="80" required value="<?= e(old('name')) ?>">
                        <?= $err('name') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="course-code">Código</label>
                        <input class="form-control<?= $invalid('code') ?>" id="course-code" name="code" maxlength="40" value="<?= e(old('code')) ?>" aria-describedby="course-code-help">
                        <?= $err('code') ?>
                        <div id="course-code-help" class="form-text">Opcional. Se genera a partir del nombre si se deja vacío.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="course-order">Orden</label>
                        <input type="number" min="0" class="form-control<?= $invalid('sort_order') ?>" id="course-order" name="sort_order" value="<?= e(old('sort_order', '0')) ?>">
                        <?= $err('sort_order') ?>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" value="1" id="course-active" name="is_active"<?= old('is_active') ? ' checked' : '' ?>>
                        <label class="form-check-label" for="course-active">Activar de inmediato</label>
                    </div>
                    <button type="submit" class="btn btn-primary">Crear curso</button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Niveles educativos</div>
            <div class="card-body">
                <form method="post" action="/admin/niveles" class="mb-4" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="form-label" for="level-name">Nombre <span class="text-danger">*</span></label>
                        <input class="form-control form-control-sm<?= $invalid('name') ?>" id="level-name" name="name" maxlength="100" required value="<?= e(old('name')) ?>">
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="level-code">Código <span class="text-danger">*</span></label>
                        <input class="form-control form-control-sm<?= $invalid('code') ?>" id="level-code" name="code" maxlength="30" required value="<?= e(old('code')) ?>">
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="level-order">Orden</label>
                        <input type="number" min="0" class="form-control form-control-sm" id="level-order" name="sort_order" value="<?= e(old('sort_order', '0')) ?>">
                    </div>
                    <button type="submit" class="btn btn-sm btn-outline-primary">Agregar nivel</button>
                </form>
                <ul class="list-group list-group-flush">
                    <?php foreach ($levels as $l): ?>
                        <li class="list-group-item px-0">
                            <form method="post" action="/admin/niveles/<?= (int) $l['id'] ?>" class="row g-2 align-items-end">
                                <?= csrf_field() ?><?= method_field('PUT') ?>
                                <div class="col-5">
                                    <label class="visually-hidden" for="lvl-name-<?= (int) $l['id'] ?>">Nombre</label>
                                    <input class="form-control form-control-sm" id="lvl-name-<?= (int) $l['id'] ?>" name="name" value="<?= e($l['name']) ?>" maxlength="100" required>
                                </div>
                                <div class="col-3">
                                    <label class="visually-hidden" for="lvl-code-<?= (int) $l['id'] ?>">Código</label>
                                    <input class="form-control form-control-sm" id="lvl-code-<?= (int) $l['id'] ?>" name="code" value="<?= e($l['code']) ?>" maxlength="30" required>
                                </div>
                                <div class="col-2">
                                    <label class="visually-hidden" for="lvl-order-<?= (int) $l['id'] ?>">Orden</label>
                                    <input type="number" class="form-control form-control-sm" id="lvl-order-<?= (int) $l['id'] ?>" name="sort_order" value="<?= (int) $l['sort_order'] ?>">
                                </div>
                                <div class="col-2">
                                    <input type="hidden" name="is_active" value="0">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" value="1" name="is_active" id="lvl-active-<?= (int) $l['id'] ?>"<?= (int) $l['is_active'] ? ' checked' : '' ?>>
                                        <label class="form-check-label small" for="lvl-active-<?= (int) $l['id'] ?>">Act.</label>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-link p-0">Guardar</button>
                                </div>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Cursos del catálogo</span>
                <span class="small text-muted"><?= count($courses) ?> registro(s)</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Curso</th>
                            <th scope="col">Nivel</th>
                            <th scope="col">Estado</th>
                            <th scope="col" class="text-end">Respuestas</th>
                            <th scope="col" class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($courses === []): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No hay cursos registrados.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($courses as $c): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($c['name']) ?></div>
                                <div class="small text-muted"><code><?= e($c['code']) ?></code> · orden <?= (int) $c['sort_order'] ?></div>
                                <details class="mt-2">
                                    <summary class="small text-primary" style="cursor:pointer">Editar</summary>
                                    <form method="post" action="/admin/cursos/<?= (int) $c['id'] ?>" class="row g-2 mt-1">
                                        <?= csrf_field() ?><?= method_field('PUT') ?>
                                        <div class="col-md-4">
                                            <select class="form-select form-select-sm" name="educational_level_id" required>
                                                <?php foreach ($levels as $l): ?>
                                                    <option value="<?= (int) $l['id'] ?>"<?= (int) $c['educational_level_id'] === (int) $l['id'] ? ' selected' : '' ?>><?= e($l['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <input class="form-control form-control-sm" name="name" value="<?= e($c['name']) ?>" maxlength="80" required>
                                        </div>
                                        <div class="col-md-3">
                                            <input class="form-control form-control-sm" name="code" value="<?= e($c['code']) ?>" maxlength="40" required>
                                        </div>
                                        <div class="col-md-1">
                                            <input type="number" class="form-control form-control-sm" name="sort_order" value="<?= (int) $c['sort_order'] ?>">
                                        </div>
                                        <div class="col-md-1">
                                            <button type="submit" class="btn btn-sm btn-outline-primary w-100">OK</button>
                                        </div>
                                    </form>
                                </details>
                            </td>
                            <td><?= e($c['level_name']) ?></td>
                            <td>
                                <?php if ((int) $c['is_active']): ?>
                                    <span class="badge text-bg-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end"><?= (int) $c['responses_count'] ?></td>
                            <td class="text-end text-nowrap">
                                <form method="post" action="/admin/cursos/<?= (int) $c['id'] ?>/estado" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="<?= (int) $c['is_active'] ? 'Desactivar' : 'Activar' ?>">
                                        <i class="bi <?= (int) $c['is_active'] ? 'bi-toggle-on' : 'bi-toggle-off' ?>" aria-hidden="true"></i>
                                        <span class="visually-hidden"><?= (int) $c['is_active'] ? 'Desactivar' : 'Activar' ?></span>
                                    </button>
                                </form>
                                <form method="post" action="/admin/cursos/<?= (int) $c['id'] ?>" class="d-inline" onsubmit="return confirm('¿Eliminar este curso? Solo es posible si no tiene respuestas.');">
                                    <?= csrf_field() ?><?= method_field('DELETE') ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar"<?= (int) $c['responses_count'] > 0 ? ' disabled' : '' ?>>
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
                Los cursos con respuestas no se eliminan: desactívalos para ocultarlos del formulario público.
                <?php if ($currentPeriodId): ?>
                    · <a href="/admin/paralelos?period_id=<?= (int) $currentPeriodId ?>">Administrar paralelos del período vigente</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
