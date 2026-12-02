<?php /** @var \App\Core\View $this */ $this->layout('layouts/auth', ['title' => $title]); ?>
<form method="post" action="/admin/login" novalidate class="needs-validation" autocomplete="on">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label for="username" class="form-label">Usuario</label>
        <div class="input-group input-group-lg">
            <span class="input-group-text"><i class="bi bi-person" aria-hidden="true"></i></span>
            <input type="text" class="form-control" id="username" name="username" value="<?= e(old('username')) ?>" required maxlength="50" autocomplete="username" autocapitalize="none" spellcheck="false" autofocus>
        </div>
    </div>
    <div class="mb-4">
        <label for="password" class="form-label">Contraseña</label>
        <div class="input-group input-group-lg">
            <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
            <input type="password" class="form-control" id="password" name="password" required maxlength="128" autocomplete="current-password">
            <button class="btn btn-outline-secondary" type="button" data-toggle-password="#password" aria-label="Mostrar u ocultar contraseña"><i class="bi bi-eye" aria-hidden="true"></i></button>
        </div>
    </div>
    <button type="submit" class="btn btn-primary btn-lg w-100" data-loading-text="Verificando...">
        <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i> Iniciar sesión
    </button>
</form>
<p class="text-center small text-muted mt-4 mb-0">Acceso exclusivo para personal autorizado. Los intentos de acceso quedan registrados.</p>
