<?php
/** @var \App\Core\View $this */
$pageTitle = isset($title) ? $title . ' · ' : '';
$systemName = (string) setting('system_name', 'Encuestas Institucionales');
$institution = (string) setting('institution_name', 'Colegio Alvernia');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="theme-color" content="<?= e(setting('color_primary', '#0b2545')) ?>">
    <title><?= e($pageTitle . $systemName . ' – ' . $institution) ?></title>
    <link rel="icon" href="/assets/images/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/css/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/sweetalert2/sweetalert2.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <?= $this->insert('components/theme') ?>
    <?= $this->section('head') ?>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="visually-hidden-focusable skip-link" href="#main-content">Saltar al contenido principal</a>
<?= $this->section('content') ?>
<script src="<?= e(asset('vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>" nonce="<?= e(csp_nonce()) ?>"></script>
<script src="<?= e(asset('vendor/sweetalert2/sweetalert2.min.js')) ?>" nonce="<?= e(csp_nonce()) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>" nonce="<?= e(csp_nonce()) ?>"></script>
<?= $this->section('scripts') ?>
</body>
</html>
