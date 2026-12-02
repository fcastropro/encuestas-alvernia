<?php
/** @var \App\Core\View $this */
$this->layout('layouts/base', ['title' => $title ?? null, 'bodyClass' => 'admin-body']);
$user = app(\App\Services\AuthService::class)->user();
$current = app(\App\Core\Request::class)->path();
$menu = [
    ['/admin/dashboard', 'bi-speedometer2', 'Dashboard', 'dashboard.view'],
    ['/admin/encuestas', 'bi-ui-checks', 'Encuestas', 'surveys.view'],
    ['/admin/encuestas/preguntas', 'bi-list-ol', 'Secciones y preguntas', 'surveys.view'],
    ['/admin/cursos', 'bi-mortarboard', 'Cursos y paralelos', 'catalog.manage'],
    ['/admin/respuestas', 'bi-inbox', 'Respuestas', 'responses.view'],
    ['/admin/sugerencias', 'bi-chat-left-text', 'Sugerencias', 'suggestions.view'],
    ['/admin/estadisticas', 'bi-bar-chart-line', 'Estadísticas', 'statistics.view'],
    ['/admin/reportes', 'bi-file-earmark-arrow-down', 'Reportes', 'reports.export'],
    ['/admin/qr', 'bi-qr-code', 'Códigos QR', 'qr.manage'],
    ['/admin/usuarios', 'bi-people', 'Administradores', 'users.manage'],
    ['/admin/configuracion', 'bi-gear', 'Configuración', 'settings.manage'],
    ['/admin/auditoria', 'bi-journal-text', 'Auditoría', 'audit.view'],
];
$isActive = static function (string $href) use ($current): bool {
    if ($href === '/admin/encuestas/preguntas') {
        return (bool) preg_match('#^/admin/(encuestas/\d+/preguntas|secciones|preguntas)#', $current);
    }
    if ($href === '/admin/encuestas') {
        return str_starts_with($current, '/admin/encuestas') && !preg_match('#/preguntas$#', $current);
    }
    if ($href === '/admin/cursos') {
        return (bool) preg_match('#^/admin/(cursos|paralelos|periodos)#', $current);
    }
    if ($href === '/admin/usuarios') {
        return (bool) preg_match('#^/admin/(usuarios|roles)#', $current);
    }
    return str_starts_with($current, $href);
};
?>
<div class="admin-shell">
    <aside class="admin-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="adminSidebar" aria-label="Menú de administración">
        <div class="offcanvas-header d-lg-none">
            <span class="fw-semibold text-white">Menú</span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Cerrar menú"></button>
        </div>
        <div class="sidebar-brand d-flex align-items-center gap-2 px-3 py-3">
            <?= $this->insert('components/brand', ['size' => 38]) ?>
            <div class="lh-sm">
                <div class="fw-bold text-white"><?= e(setting('institution_name', 'Colegio Alvernia')) ?></div>
                <div class="small text-white-50"><?= e(setting('system_name', 'Encuestas')) ?></div>
            </div>
        </div>
        <nav class="sidebar-nav flex-grow-1 px-2 pb-3">
            <ul class="nav flex-column">
                <?php foreach ($menu as [$href, $icon, $label, $perm]): if (!can($perm)) { continue; } ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $isActive($href) ? ' active' : '' ?>" href="<?= e($href === '/admin/encuestas/preguntas' ? '/admin/encuestas?vista=preguntas' : $href) ?>"<?= $isActive($href) ? ' aria-current="page"' : '' ?>>
                            <i class="bi <?= e($icon) ?>" aria-hidden="true"></i><span><?= e($label) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
                <li class="nav-item mt-2">
                    <form method="post" action="/admin/logout">
                        <?= csrf_field() ?>
                        <button type="submit" class="nav-link w-100 text-start border-0 bg-transparent"><i class="bi bi-box-arrow-right" aria-hidden="true"></i><span>Cerrar sesión</span></button>
                    </form>
                </li>
            </ul>
        </nav>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar d-flex align-items-center gap-2 px-3 px-md-4">
            <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Abrir menú">
                <i class="bi bi-list" aria-hidden="true"></i>
            </button>
            <h1 class="h5 mb-0 flex-grow-1 text-truncate"><?= e($title ?? 'Administración') ?></h1>
            <div class="dropdown">
                <button class="btn btn-light dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person-circle fs-5" aria-hidden="true"></i>
                    <span class="d-none d-sm-inline"><?= e($user['name'] ?? '') ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow">
                    <li><span class="dropdown-item-text small text-muted"><?= e($user['username'] ?? '') ?> · <?= e($user['role_name'] ?? '') ?></span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="/admin/perfil"><i class="bi bi-person me-2" aria-hidden="true"></i>Mi perfil</a></li>
                    <li><a class="dropdown-item" href="/admin/cambiar-contrasena"><i class="bi bi-key me-2" aria-hidden="true"></i>Cambiar contraseña</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="post" action="/admin/logout" class="px-2">
                            <?= csrf_field() ?>
                            <button class="dropdown-item rounded" type="submit"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Cerrar sesión</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>
        <main id="main-content" class="admin-content p-3 p-md-4">
            <?php if (!setting('privacy_notice_reviewed', false) && can('settings.manage')): ?>
                <div class="alert alert-warning small d-flex gap-2 align-items-center" role="status">
                    <i class="bi bi-shield-exclamation" aria-hidden="true"></i>
                    <span>El aviso de privacidad es un borrador pendiente de revisión institucional. <a href="/admin/configuracion#privacidad">Revisarlo en Configuración</a>.</span>
                </div>
            <?php endif; ?>
            <?= $this->insert('components/flash') ?>
            <?= $this->section('content') ?>
        </main>
    </div>
</div>
