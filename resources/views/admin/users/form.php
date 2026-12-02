<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);
$v = static fn (string $key, mixed $default = '') => old($key, $adminUser[$key] ?? $default);
$invalid = static fn (string $key): string => field_error($key) ? ' is-invalid' : '';
$err = static fn (string $key): string => ($m = field_error($key)) ? '<div class="invalid-feedback">' . e($m) . '</div>' : '';
$action = $adminUser ? '/admin/usuarios/' . (int) $adminUser['id'] : '/admin/usuarios';
$min = (int) ($policy['min_length'] ?? 12);
?>
<form method="post" action="<?= e($action) ?>" class="card border-0 shadow-sm mb-4" novalidate autocomplete="off">
    <?= csrf_field() ?>
    <?php if ($adminUser): ?><?= method_field('PUT') ?><?php endif; ?>
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="username">Usuario <span class="text-danger">*</span></label>
                <input class="form-control<?= $invalid('username') ?>" id="username" name="username" maxlength="50"
                       pattern="[a-z0-9._\-]{3,50}" required value="<?= e($v('username')) ?>"
                       <?= $adminUser ? 'readonly' : '' ?> autocomplete="username">
                <?= $err('username') ?>
                <div class="form-text"><?= $adminUser ? 'El usuario no se puede cambiar.' : 'Minúsculas, números, punto, guion o guion bajo.' ?></div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="name">Nombre <span class="text-danger">*</span></label>
                <input class="form-control<?= $invalid('name') ?>" id="name" name="name" maxlength="120" required value="<?= e($v('name')) ?>">
                <?= $err('name') ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="email">Correo</label>
                <input type="email" class="form-control<?= $invalid('email') ?>" id="email" name="email" maxlength="190" value="<?= e($v('email')) ?>">
                <?= $err('email') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="role_id">Rol <span class="text-danger">*</span></label>
                <select class="form-select<?= $invalid('role_id') ?>" id="role_id" name="role_id" required>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= (int) $role['id'] ?>"<?= (string) $v('role_id') === (string) $role['id'] ? ' selected' : '' ?>>
                            <?= e($role['name']) ?><?= (int) $role['is_super'] === 1 ? ' (acceso total)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $err('role_id') ?>
            </div>
            <?php if ($adminUser): ?>
                <div class="col-md-6">
                    <label class="form-label d-block">Estado</label>
                    <div class="form-check form-switch mt-2">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input<?= $invalid('is_active') ?>" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                            <?= (string) old('is_active', (int) ($adminUser['is_active'] ?? 1)) === '1' ? ' checked' : '' ?>>
                        <label class="form-check-label" for="is_active">Cuenta activa</label>
                    </div>
                    <?= $err('is_active') ?>
                </div>
            <?php else: ?>
                <div class="col-md-6">
                    <label class="form-label" for="password">Contraseña temporal <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="password" class="form-control<?= $invalid('password') ?>" id="password" name="password" required
                               minlength="<?= $min ?>" maxlength="128" autocomplete="new-password">
                        <button class="btn btn-outline-secondary" type="button" data-toggle-password="#password" aria-label="Mostrar u ocultar contraseña">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    <?= $err('password') ?>
                    <div class="form-text">Mínimo <?= $min ?> caracteres, con mayúsculas, minúsculas, números y símbolos. Se exigirá cambio en el primer acceso.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password_confirmation">Confirmar contraseña <span class="text-danger">*</span></label>
                    <input type="password" class="form-control<?= $invalid('password_confirmation') ?>" id="password_confirmation"
                           name="password_confirmation" required minlength="<?= $min ?>" maxlength="128" autocomplete="new-password">
                    <?= $err('password_confirmation') ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end gap-2 p-3">
        <a href="/admin/usuarios" class="btn btn-outline-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg" aria-hidden="true"></i> Guardar</button>
    </div>
</form>

<?php if ($adminUser): ?>
<form method="post" action="/admin/usuarios/<?= (int) $adminUser['id'] ?>/restablecer" class="card border-0 shadow-sm"
      novalidate autocomplete="off"
      data-confirm="Se asignará una contraseña temporal y se exigirá cambio en el próximo acceso."
      data-confirm-title="Restablecer contraseña">
    <?= csrf_field() ?>
    <div class="card-body p-4">
        <h2 class="h6 mb-3">Restablecer contraseña</h2>
        <p class="small text-muted">Define una contraseña temporal. No se registrará en auditoría ni en logs.</p>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="reset_password">Contraseña temporal <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input type="password" class="form-control<?= $invalid('password') ?>" id="reset_password" name="password" required
                           minlength="<?= $min ?>" maxlength="128" autocomplete="new-password">
                    <button class="btn btn-outline-secondary" type="button" data-toggle-password="#reset_password" aria-label="Mostrar u ocultar contraseña">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
                <?= $err('password') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="reset_password_confirmation">Confirmar <span class="text-danger">*</span></label>
                <input type="password" class="form-control<?= $invalid('password_confirmation') ?>" id="reset_password_confirmation"
                       name="password_confirmation" required minlength="<?= $min ?>" maxlength="128" autocomplete="new-password">
                <?= $err('password_confirmation') ?>
            </div>
        </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end p-3">
        <button type="submit" class="btn btn-warning"><i class="bi bi-key" aria-hidden="true"></i> Asignar contraseña temporal</button>
    </div>
</form>
<?php endif; ?>
