<?php
/** @var \App\Core\View $this */
$this->layout('layouts/base', ['title' => $title ?? null, 'bodyClass' => 'auth-body']);
?>
<main id="main-content" class="auth-wrapper">
    <div class="auth-card card shadow-lg border-0">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <?= $this->insert('components/brand', ['size' => 64]) ?>
                <h1 class="h4 mt-3 mb-1"><?= e(setting('institution_name', 'Colegio Alvernia')) ?></h1>
                <p class="text-muted mb-0 small"><?= e(setting('system_name', 'Encuestas Institucionales')) ?> · Administración</p>
            </div>
            <?= $this->insert('components/flash') ?>
            <?= $this->section('content') ?>
        </div>
    </div>
</main>
