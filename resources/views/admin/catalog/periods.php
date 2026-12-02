<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);
$invalid = static fn (string $key): string => field_error($key) ? ' is-invalid' : '';
$err = static fn (string $key): string => ($m = field_error($key)) ? '<div class="invalid-feedback">' . e($m) . '</div>' : '';
?>
<ul class="nav nav-pills gap-2 mb-4">
    <li class="nav-item"><a class="nav-link" href="/admin/cursos">Cursos y niveles</a></li>
    <li class="nav-item"><a class="nav-link" href="/admin/paralelos">Paralelos</a></li>
    <li class="nav-item"><a class="nav-link active" href="/admin/periodos">Períodos</a></li>
</ul>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Nuevo período</div>
            <div class="card-body">
                <form method="post" action="/admin/periodos" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="period-name">Nombre <span class="text-danger">*</span></label>
                        <input class="form-control<?= $invalid('name') ?>" id="period-name" name="name" maxlength="50" required value="<?= e(old('name')) ?>" placeholder="2025-2026">
                        <?= $err('name') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="period-start">Fecha de inicio <span class="text-danger">*</span></label>
                        <input type="date" class="form-control<?= $invalid('start_date') ?>" id="period-start" name="start_date" required value="<?= e(old('start_date')) ?>">
                        <?= $err('start_date') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="period-end">Fecha de fin <span class="text-danger">*</span></label>
                        <input type="date" class="form-control<?= $invalid('end_date') ?>" id="period-end" name="end_date" required value="<?= e(old('end_date')) ?>">
                        <?= $err('end_date') ?>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" value="1" id="period-current" name="is_current"<?= old('is_current') ? ' checked' : '' ?>>
                        <label class="form-check-label" for="period-current">Marcar como vigente</label>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" value="1" id="period-active" name="is_active"<?= old('is_active', '1') ? ' checked' : '' ?>>
                        <label class="form-check-label" for="period-active">Activo</label>
                    </div>
                    <button type="submit" class="btn btn-primary">Crear período</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Períodos académicos</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Período</th>
                            <th scope="col">Vigencia</th>
                            <th scope="col">Estado</th>
                            <th scope="col" class="text-end">Paralelos</th>
                            <th scope="col" class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($periods === []): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No hay períodos registrados.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($periods as $p): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold">
                                    <?= e($p['name']) ?>
                                    <?php if ((int) $p['is_current']): ?><span class="badge text-bg-primary ms-1">Vigente</span><?php endif; ?>
                                </div>
                                <details class="mt-2">
                                    <summary class="small text-primary" style="cursor:pointer">Editar</summary>
                                    <form method="post" action="/admin/periodos/<?= (int) $p['id'] ?>" class="row g-2 mt-1">
                                        <?= csrf_field() ?><?= method_field('PUT') ?>
                                        <div class="col-md-4">
                                            <input class="form-control form-control-sm" name="name" value="<?= e($p['name']) ?>" maxlength="50" required>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="date" class="form-control form-control-sm" name="start_date" value="<?= e($p['start_date']) ?>" required>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="date" class="form-control form-control-sm" name="end_date" value="<?= e($p['end_date']) ?>" required>
                                        </div>
                                        <div class="col-md-2">
                                            <input type="hidden" name="is_active" value="0">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" value="1" name="is_active" id="p-active-<?= (int) $p['id'] ?>"<?= (int) $p['is_active'] ? ' checked' : '' ?>>
                                                <label class="form-check-label small" for="p-active-<?= (int) $p['id'] ?>">Activo</label>
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-outline-primary mt-1">OK</button>
                                        </div>
                                    </form>
                                </details>
                            </td>
                            <td class="small">
                                <?= e(date('d/m/Y', strtotime((string) $p['start_date']))) ?>
                                —
                                <?= e(date('d/m/Y', strtotime((string) $p['end_date']))) ?>
                            </td>
                            <td>
                                <?php if ((int) $p['is_active']): ?>
                                    <span class="badge text-bg-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="/admin/paralelos?period_id=<?= (int) $p['id'] ?>"><?= (int) $p['sections_count'] ?></a>
                            </td>
                            <td class="text-end">
                                <?php if (!(int) $p['is_current']): ?>
                                    <form method="post" action="/admin/periodos/<?= (int) $p['id'] ?>/vigente" class="d-inline" onsubmit="return confirm('¿Marcar este período como vigente? Se desmarcará el actual.');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Marcar vigente</button>
                                    </form>
                                <?php else: ?>
                                    <span class="small text-muted">Período actual</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white small text-muted">
                El período vigente se usa por defecto al crear paralelos y en las encuestas sin período asignado.
            </div>
        </div>
    </div>
</div>
