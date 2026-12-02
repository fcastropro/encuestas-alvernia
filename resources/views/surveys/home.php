<?php /** @var \App\Core\View $this */ $this->layout('layouts/public', ['title' => $title]); ?>
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="hero-card card border-0 shadow-sm mb-4">
            <div class="card-body p-4 p-md-5">
                <h1 class="h2 fw-bold mb-3"><?= e(setting('system_name', 'Encuestas Institucionales')) ?></h1>
                <p class="lead mb-0"><?= nl2br(e(setting('welcome_text', ''))) ?></p>
            </div>
        </div>
        <h2 class="h5 mb-3">Encuestas disponibles</h2>
        <?php if ($surveys === []): ?>
            <div class="empty-state card border-0 shadow-sm">
                <div class="card-body text-center p-5">
                    <i class="bi bi-clipboard-check display-5 text-muted" aria-hidden="true"></i>
                    <p class="mt-3 mb-0">No hay encuestas abiertas en este momento. ¡Gracias por tu interés!</p>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($surveys as $s): ?>
                    <div class="col-md-6">
                        <a class="survey-card card h-100 border-0 shadow-sm text-decoration-none" href="/encuesta/<?= e($s['slug']) ?>">
                            <div class="card-body p-4">
                                <span class="badge text-bg-success mb-2"><i class="bi bi-broadcast" aria-hidden="true"></i> Abierta</span>
                                <h3 class="h5 text-body"><?= e($s['title']) ?></h3>
                                <p class="text-muted small mb-3"><?= e($s['description']) ?></p>
                                <span class="btn btn-primary">Responder <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
