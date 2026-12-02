<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);
?>
<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <dl class="row mb-0">
            <dt class="col-sm-3">Nombre</dt>
            <dd class="col-sm-9"><?= e($profile['name'] ?? '') ?></dd>

            <dt class="col-sm-3">Usuario</dt>
            <dd class="col-sm-9"><code><?= e($profile['username'] ?? '') ?></code></dd>

            <dt class="col-sm-3">Rol</dt>
            <dd class="col-sm-9"><?= e($profile['role_name'] ?? '') ?></dd>

            <dt class="col-sm-3">Correo</dt>
            <dd class="col-sm-9">
                <?php if (!empty($profile['email'])): ?>
                    <?= e($profile['email']) ?>
                <?php else: ?>
                    <span class="text-muted">Sin correo</span>
                <?php endif; ?>
            </dd>

            <dt class="col-sm-3">Último acceso</dt>
            <dd class="col-sm-9">
                <?php if (!empty($profile['last_login_at'])): ?>
                    <?= e(local_datetime($profile['last_login_at'])) ?>
                <?php else: ?>
                    <span class="text-muted">Sin registros</span>
                <?php endif; ?>
            </dd>
        </dl>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end gap-2 p-3">
        <a href="/admin/cambiar-contrasena" class="btn btn-primary">
            <i class="bi bi-key" aria-hidden="true"></i> Cambiar contraseña
        </a>
    </div>
</div>
