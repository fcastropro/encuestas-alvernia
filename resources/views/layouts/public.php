<?php
/** @var \App\Core\View $this */
$this->layout('layouts/base', ['title' => $title ?? null, 'bodyClass' => 'public-body']);
$institution = (string) setting('institution_name', 'Colegio Alvernia');
?>
<header class="public-header">
    <div class="container d-flex align-items-center gap-3 py-3">
        <a href="/" class="d-flex align-items-center gap-3 text-decoration-none text-white">
            <?= $this->insert('components/brand', ['size' => 48]) ?>
            <span>
                <span class="d-block fw-bold fs-5 lh-sm"><?= e($institution) ?></span>
                <span class="d-block small opacity-75"><?= e(setting('system_name', 'Encuestas Institucionales')) ?></span>
            </span>
        </a>
    </div>
</header>
<main id="main-content" class="public-main">
    <div class="container py-4 py-md-5">
        <?= $this->insert('components/flash') ?>
        <?= $this->section('content') ?>
    </div>
</main>
<footer class="public-footer">
    <div class="container py-3 d-flex flex-column flex-sm-row justify-content-between gap-2 small">
        <span>&copy; <?= e(gmdate('Y')) ?> <?= e($institution) ?></span>
        <span><i class="bi bi-shield-lock" aria-hidden="true"></i> Encuesta anónima · <a href="/privacidad">Aviso de privacidad</a></span>
    </div>
</footer>
