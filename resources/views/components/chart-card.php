<?php /** @var string $id @var string $title */ ?>
<div class="chart-card card">
    <div class="card-header d-flex justify-content-between align-items-start gap-2">
        <span><?= e($title) ?></span>
        <span class="chart-meta text-nowrap" data-chart-meta="<?= e($id) ?>"></span>
    </div>
    <div class="card-body">
        <?php if (!empty($note)): ?><p class="small text-muted mb-2"><?= e($note) ?></p><?php endif; ?>
        <div class="chart-wrap<?= !empty($tall) ? ' tall' : '' ?>">
            <canvas id="<?= e($id) ?>" role="img" aria-label="<?= e($title) ?>"></canvas>
            <div class="chart-empty d-none" data-chart-empty="<?= e($id) ?>">
                <i class="bi bi-bar-chart fs-2 mb-2" aria-hidden="true"></i>
                <span data-chart-empty-text>Sin datos para los filtros seleccionados.</span>
            </div>
        </div>
    </div>
</div>
