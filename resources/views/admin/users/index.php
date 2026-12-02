<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="text-muted small mb-0">Cuentas administrativas internas. No hay registro público.</p>
    <div class="d-flex gap-2">
        <a href="/admin/roles" class="btn btn-outline-secondary"><i class="bi bi-shield-lock" aria-hidden="true"></i> Roles</a>
        <a href="/admin/usuarios/crear" class="btn btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i> Nuevo administrador</a>
    </div>
</div>

<?php if (is_string($tempPassword ?? null) && $tempPassword !== ''): ?>
    <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2" role="status">
        <i class="bi bi-key" aria-hidden="true"></i>
        <span class="flex-grow-1">Contraseña temporal (muéstrala una sola vez): <code class="user-select-all"><?= e($tempPassword) ?></code></span>
        <button type="button" class="btn btn-sm btn-outline-dark" data-copy="<?= e($tempPassword) ?>">Copiar</button>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Usuario</th>
                    <th scope="col">Nombre</th>
                    <th scope="col">Rol</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Último acceso</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($users === []): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No hay administradores registrados.</td></tr>
            <?php endif; ?>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td>
                        <code><?= e($u['username']) ?></code>
                        <?php if ((int) $u['must_change_password'] === 1): ?>
                            <span class="badge text-bg-warning ms-1">Cambio pendiente</span>
                        <?php endif; ?>
                        <?php if (!empty($u['email'])): ?>
                            <div class="small text-muted"><?= e($u['email']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= e($u['name']) ?></td>
                    <td><?= e($u['role_name']) ?></td>
                    <td>
                        <?php if ((int) $u['is_active'] === 1): ?>
                            <span class="badge text-bg-success">Activo</span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary">Inactivo</span>
                        <?php endif; ?>
                    </td>
                    <td class="small"><?= $u['last_login_at'] ? e(local_datetime($u['last_login_at'])) : '—' ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="/admin/usuarios/<?= (int) $u['id'] ?>/editar" title="Editar">
                            <i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Editar</span>
                        </a>
                        <form method="post" action="/admin/usuarios/<?= (int) $u['id'] ?>/estado" class="d-inline"
                              data-confirm="<?= (int) $u['is_active'] === 1 ? 'Se desactivará el acceso de este administrador.' : 'Se reactivará el acceso de este administrador.' ?>"
                              data-confirm-title="Cambiar estado">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-secondary" title="<?= (int) $u['is_active'] === 1 ? 'Desactivar' : 'Activar' ?>">
                                <i class="bi bi-<?= (int) $u['is_active'] === 1 ? 'pause-circle' : 'play-circle' ?>" aria-hidden="true"></i>
                                <span class="visually-hidden"><?= (int) $u['is_active'] === 1 ? 'Desactivar' : 'Activar' ?></span>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
