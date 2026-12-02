<?php
/** @var \App\Core\View $this */
$this->layout('layouts/public', ['title' => $title]);
$message = trim((string) ($survey['thank_you_message'] ?: setting('thank_you_text', '')));
$paragraphs = preg_split("/\n\s*\n/", $message) ?: [];
$heading = array_shift($paragraphs) ?? '¡Gracias por compartir tu opinión!';
?>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm text-center thanks-card">
            <div class="card-body p-4 p-md-5">
                <div class="thanks-icon mx-auto mb-3" aria-hidden="true"><i class="bi bi-check-lg"></i></div>
                <h1 class="h3 fw-bold mb-3" tabindex="-1" data-autofocus><?= e($heading) ?></h1>
                <?php foreach ($paragraphs as $p): ?>
                    <p class="mb-3"><?= nl2br(e($p)) ?></p>
                <?php endforeach; ?>
                <a href="/" class="btn btn-outline-primary mt-2"><i class="bi bi-house" aria-hidden="true"></i> Ir al inicio</a>
            </div>
        </div>
    </div>
</div>
