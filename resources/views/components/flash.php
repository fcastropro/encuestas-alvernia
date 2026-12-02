<?php
$session = app(\App\Core\Session::class);
$types = ['success' => ['success', 'bi-check-circle-fill'], 'error' => ['danger', 'bi-exclamation-octagon-fill'], 'warning' => ['warning', 'bi-exclamation-triangle-fill'], 'info' => ['info', 'bi-info-circle-fill']];
foreach ($types as $key => [$class, $icon]):
    $message = $session->getFlash($key);
    if (!is_string($message) || $message === '') {
        continue;
    }
?>
    <div class="alert alert-<?= $class ?> alert-dismissible fade show d-flex align-items-start gap-2" role="<?= $key === 'error' ? 'alert' : 'status' ?>">
        <i class="bi <?= $icon ?> mt-1" aria-hidden="true"></i>
        <div class="flex-grow-1"><?= nl2br(e($message)) ?></div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
<?php endforeach; ?>
<?php $errors = $session->getFlash('_errors', []); if (is_array($errors) && $errors !== []): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $err): ?><li><?= e(is_array($err) ? implode(' ', $err) : $err) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
