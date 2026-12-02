<?php
$logo = (string) setting('logo_path', '');
$institution = (string) setting('institution_name', 'Colegio Alvernia');
$size = $size ?? 44;
?>
<?php if ($logo !== '' && preg_match('#^/uploads/branding/[A-Za-z0-9._-]+$#', $logo)): ?>
    <img src="<?= e($logo) ?>" alt="Logotipo de <?= e($institution) ?>" class="brand-logo" width="<?= (int) $size ?>" height="<?= (int) $size ?>">
<?php else: ?>
    <span class="brand-mark" aria-hidden="true" data-size="<?= (int) $size ?>"><i class="bi bi-mortarboard-fill"></i></span>
<?php endif; ?>
