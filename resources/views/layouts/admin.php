<?php
/** @var \App\Core\View $this */
$this->layout('layouts/base', ['title' => $title ?? null, 'bodyClass' => 'admin-body']);
$user = app(\App\Services\AuthService::class)->user();
$current = app(\App\Core\Request::class)->path();
$menu = [
    ['/admin/resultados', 'bi-bar-chart-line', 'Resultados', 'statistics.view'],
    ['/admin/preguntas', 'bi-list-ol', 'Preguntas', 'surveys.view'],
    ['/admin/qr', 'bi-qr-code', 'Código QR', 'qr.manage'],
];
$isActive = static function (string $href) use ($current): bool {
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
                <div class="small text-white-50">Encuesta del bar</div>
            </div>
        </div>
        <nav class="sidebar-nav flex-grow-1 px-2 pb-3">
            <ul class="nav flex-column">
                <?php foreach ($menu as [$href, $icon, $label, $perm]): if (!can($perm)) { continue; } ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $isActive($href) ? ' active' : '' ?>" href="<?= e($href) ?>"<?= $isActive($href) ? ' aria-current="page"' : '' ?>>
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
                    <li><span class="dropdown-item-text small text-muted"><?= e($user['username'] ?? '') ?></span></li>
                    <li><hr class="dropdown-divider"></li>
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
            <?= $this->insert('components/flash') ?>
            <?= $this->section('content') ?>
        </main>
    </div>
</div>
