<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);
$v = static fn (string $key, mixed $default = '') => old($key, is_array($editRole) ? ($editRole[$key] ?? $default) : $default);
$invalid = static fn (string $key): string => field_error($key) ? ' is-invalid' : '';
$err = static fn (string $key): string => ($m = field_error($key)) ? '<div class="invalid-feedback d-block">' . e($m) . '</div>' : '';
$modules = [];
foreach ($permissions as $perm) {
    $modules[$perm['module']][] = $perm;
}
$selected = [];
if ($editRole) {
    foreach ($permissions as $perm) {
        if (!empty($matrix[(int) $editRole['id']][(int) $perm['id']])) {
            $selected[(int) $perm['id']] = true;
        }
    }
}
$oldPerms = old('permissions');
if (is_array($oldPerms)) {
    $selected = [];
    foreach ($oldPerms as $id) {
        $selected[(int) $id] = true;
    }
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="text-muted small mb-0">Los permisos sensibles solo aplican al SuperAdministrador.</p>
    <a href="/admin/usuarios" class="btn btn-outline-secondary"><i class="bi bi-people" aria-hidden="true"></i> Administradores</a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Permiso</th>
                    <?php foreach ($roles as $role): ?>
                        <th scope="col" class="text-center">
                            <div><?= e($role['name']) ?></div>
                            <?php if (!(int) $role['is_system']): ?>
                                <a class="small" href="/admin/roles?editar=<?= (int) $role['id'] ?>">Editar</a>
                            <?php elseif (!(int) $role['is_super']): ?>
                                <a class="small" href="/admin/roles?editar=<?= (int) $role['id'] ?>">Permisos</a>
                            <?php else: ?>
                                <span class="small text-muted">Total</span>
                            <?php endif; ?>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($modules as $module => $perms): ?>
                <tr class="table-light"><th colspan="<?= count($roles) + 1 ?>"><?= e($module) ?></th></tr>
                <?php foreach ($perms as $perm): ?>
                    <tr>
                        <td>
                            <?= e($perm['name']) ?>
                            <?php if ((int) $perm['is_sensitive'] === 1): ?>
                                <span class="badge text-bg-danger">Sensible</span>
                            <?php endif; ?>
                            <div class="small text-muted"><code><?= e($perm['slug']) ?></code></div>
                        </td>
                        <?php foreach ($roles as $role): ?>
                            <td class="text-center">
                                <?php
                                $has = (int) $role['is_super'] === 1 || !empty($matrix[(int) $role['id']][(int) $perm['id']]);
                                ?>
                                <i class="bi bi-<?= $has ? 'check-circle-fill text-success' : 'dash text-muted' ?>" aria-hidden="true"></i>
                                <span class="visually-hidden"><?= $has ? 'Sí' : 'No' ?></span>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <form method="post" action="/admin/roles" class="card border-0 shadow-sm h-100" novalidate>
            <?= csrf_field() ?>
            <div class="card-body p-4">
                <h2 class="h6 mb-3">Nuevo rol personalizado</h2>
                <div class="mb-3">
                    <label class="form-label" for="slug">Identificador <span class="text-danger">*</span></label>
                    <input class="form-control<?= $invalid('slug') ?>" id="slug" name="slug" maxlength="50" required pattern="[a-z0-9]+(?:-[a-z0-9]+)*" value="<?= e(old('slug')) ?>" <?= $editRole ? 'disabled' : '' ?>>
                    <?= $err('slug') ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="name">Nombre <span class="text-danger">*</span></label>
                    <input class="form-control<?= $invalid('name') ?>" id="name" name="name" maxlength="100" required value="<?= e(old('name')) ?>" <?= $editRole ? 'disabled' : '' ?>>
                    <?= $err('name') ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="description">Descripción</label>
                    <input class="form-control<?= $invalid('description') ?>" id="description" name="description" maxlength="255" value="<?= e(old('description')) ?>" <?= $editRole ? 'disabled' : '' ?>>
                    <?= $err('description') ?>
                </div>
                <?php if (!$editRole): ?>
                    <fieldset>
                        <legend class="form-label">Permisos</legend>
                        <?php foreach ($modules as $module => $perms): ?>
                            <div class="mb-2">
                                <div class="small fw-semibold text-muted"><?= e($module) ?></div>
                                <?php foreach ($perms as $perm): ?>
                                    <?php if ((int) $perm['is_sensitive'] === 1) {
                                        continue;
                                    } ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="permissions[]" value="<?= (int) $perm['id'] ?>" id="create-perm-<?= (int) $perm['id'] ?>"
                                            <?= !empty($selected[(int) $perm['id']]) ? ' checked' : '' ?>>
                                        <label class="form-check-label" for="create-perm-<?= (int) $perm['id'] ?>"><?= e($perm['name']) ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </fieldset>
                <?php endif; ?>
            </div>
            <?php if (!$editRole): ?>
                <div class="card-footer bg-white d-flex justify-content-end p-3">
                    <button type="submit" class="btn btn-primary">Crear rol</button>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <div class="col-lg-6">
        <?php if ($editRole): ?>
            <form method="post" action="/admin/roles/<?= (int) $editRole['id'] ?>" class="card border-0 shadow-sm h-100" novalidate>
                <?= csrf_field() ?>
                <?= method_field('PUT') ?>
                <div class="card-body p-4">
                    <h2 class="h6 mb-3">Editar: <?= e($editRole['name']) ?></h2>
                    <p class="small text-muted mb-3">Identificador: <code><?= e($editRole['slug']) ?></code>
                        <?= (int) $editRole['is_system'] === 1 ? '· Rol de sistema' : '· Rol personalizado' ?>
                    </p>
                    <div class="mb-3">
                        <label class="form-label" for="edit_name">Nombre <span class="text-danger">*</span></label>
                        <input class="form-control<?= $invalid('name') ?>" id="edit_name" name="name" maxlength="100" required value="<?= e($v('name')) ?>">
                        <?= $err('name') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="edit_description">Descripción</label>
                        <input class="form-control<?= $invalid('description') ?>" id="edit_description" name="description" maxlength="255" value="<?= e($v('description')) ?>">
                        <?= $err('description') ?>
                    </div>
                    <?php if ((int) $editRole['is_super'] === 1): ?>
                        <div class="alert alert-info small mb-0">El SuperAdministrador tiene acceso total; la matriz de permisos no se restringe.</div>
                    <?php else: ?>
                        <fieldset>
                            <legend class="form-label">Permisos</legend>
                            <?php foreach ($modules as $module => $perms): ?>
                                <div class="mb-2">
                                    <div class="small fw-semibold text-muted"><?= e($module) ?></div>
                                    <?php foreach ($perms as $perm): ?>
                                        <?php if ((int) $perm['is_sensitive'] === 1) {
                                            continue;
                                        } ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="permissions[]" value="<?= (int) $perm['id'] ?>" id="edit-perm-<?= (int) $perm['id'] ?>"
                                                <?= !empty($selected[(int) $perm['id']]) ? ' checked' : '' ?>>
                                            <label class="form-check-label" for="edit-perm-<?= (int) $perm['id'] ?>"><?= e($perm['name']) ?></label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </fieldset>
                    <?php endif; ?>
                </div>
                <div class="card-footer bg-white d-flex justify-content-between p-3">
                    <a href="/admin/roles" class="btn btn-outline-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Guardar cambios</button>
                </div>
            </form>
        <?php else: ?>
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4 text-muted small">
                    Selecciona «Editar» o «Permisos» en la matriz para modificar un rol existente.
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
