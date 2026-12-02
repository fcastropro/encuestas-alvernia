<?php /** @var \App\Core\View $this */ $this->layout('layouts/auth', ['title' => $title]); ?>
<h2 class="h5 mb-3"><?= $forced ? 'Cambio obligatorio de contraseña' : 'Cambiar contraseña' ?></h2>
<?php if ($forced): ?>
    <p class="small text-muted">Estás usando una contraseña temporal. Define una contraseña personal para continuar.</p>
<?php endif; ?>
<form method="post" action="/admin/cambiar-contrasena" novalidate autocomplete="off">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label for="current_password" class="form-label">Contraseña actual</label>
        <input type="password" class="form-control" id="current_password" name="current_password" required autocomplete="current-password">
    </div>
    <div class="mb-3">
        <label for="new_password" class="form-label">Nueva contraseña</label>
        <div class="input-group">
            <input type="password" class="form-control" id="new_password" name="new_password" required minlength="<?= (int) $policy['min_length'] ?>" maxlength="128" autocomplete="new-password" aria-describedby="passwordHelp">
            <button class="btn btn-outline-secondary" type="button" data-toggle-password="#new_password" aria-label="Mostrar u ocultar contraseña"><i class="bi bi-eye" aria-hidden="true"></i></button>
        </div>
        <div id="passwordHelp" class="form-text">
            Mínimo <?= (int) $policy['min_length'] ?> caracteres, con mayúsculas, minúsculas, números y símbolos. No debe contener tu usuario.
        </div>
    </div>
    <div class="mb-4">
        <label for="new_password_confirmation" class="form-label">Confirmar nueva contraseña</label>
        <input type="password" class="form-control" id="new_password_confirmation" name="new_password_confirmation" required autocomplete="new-password">
    </div>
    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-key me-1" aria-hidden="true"></i> Guardar contraseña</button>
</form>
<form method="post" action="/admin/logout" class="mt-3 text-center">
    <?= csrf_field() ?>
    <button type="submit" class="btn btn-link btn-sm">Cerrar sesión</button>
</form>
<?php if (!$forced): ?>
    <p class="text-center mt-2 mb-0"><a href="/admin/dashboard" class="small">Volver al panel</a></p>
<?php endif; ?>
