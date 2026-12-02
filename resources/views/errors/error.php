<?php
/** @var \App\Core\View $this */
$this->layout('layouts/base', ['title' => $title, 'bodyClass' => 'auth-body']);
$icons = [403 => 'bi-shield-lock', 404 => 'bi-signpost-split', 419 => 'bi-hourglass-split', 429 => 'bi-speedometer', 405 => 'bi-slash-circle'];
?>
<main id="main-content" class="auth-wrapper">
    <div class="auth-card card shadow border-0 text-center">
        <div class="card-body p-4 p-md-5">
            <i class="bi <?= e($icons[$status] ?? 'bi-exclamation-triangle') ?> display-4 text-primary" aria-hidden="true"></i>
            <p class="text-muted small mt-3 mb-1">Error <?= (int) $status ?></p>
            <h1 class="h4 mb-3"><?= e($title) ?></h1>
            <p class="mb-4"><?= e($message) ?></p>
            <a href="/" class="btn btn-primary"><i class="bi bi-house me-1" aria-hidden="true"></i>Ir al inicio</a>
            <?php if (!empty($debug)): ?>
                <div class="text-start mt-4">
                    <div class="alert alert-secondary small mb-0"><strong>Modo depuración (APP_DEBUG=true)</strong><pre class="mb-0 mt-2 text-wrap"><?= e($debug::class . ': ' . $debug->getMessage() . "\n" . $debug->getFile() . ':' . $debug->getLine() . "\n\n" . $debug->getTraceAsString()) ?></pre></div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>
