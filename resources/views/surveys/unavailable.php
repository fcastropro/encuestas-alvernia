<?php /** @var \App\Core\View $this */ $this->layout('layouts/public', ['title' => $title]); ?>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm text-center">
            <div class="card-body p-5">
                <i class="bi bi-calendar-x display-4 text-primary" aria-hidden="true"></i>
                <h1 class="h4 mt-3"><?= e($survey['title']) ?></h1>
                <p class="mt-3 mb-4"><?= e($reason) ?></p>
                <a href="/" class="btn btn-primary">Ver encuestas disponibles</a>
            </div>
        </div>
    </div>
</div>
