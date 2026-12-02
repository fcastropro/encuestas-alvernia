<?php /** @var \App\Core\View $this */ $this->layout('layouts/public', ['title' => $title]); ?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <h1 class="h3 mb-4"><i class="bi bi-shield-lock me-2 text-primary" aria-hidden="true"></i>Aviso de privacidad</h1>
                <?php if (!$reviewed): ?>
                    <div class="alert alert-warning small">Este aviso es un borrador pendiente de revisión por parte de la institución.</div>
                <?php endif; ?>
                <div class="privacy-text"><?= nl2br(e($notice)) ?></div>
                <a href="/" class="btn btn-outline-primary mt-4" data-history-back><i class="bi bi-arrow-left" aria-hidden="true"></i> Volver</a>
            </div>
        </div>
    </div>
</div>
