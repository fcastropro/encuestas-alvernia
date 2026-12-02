<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);
$v = static fn (string $key, mixed $default = '') => old($key, $settings[$key] ?? $default);
$invalid = static fn (string $key): string => field_error($key) ? ' is-invalid' : '';
$err = static fn (string $key): string => ($m = field_error($key)) ? '<div class="invalid-feedback">' . e($m) . '</div>' : '';
$semDefault = array_values((array) ($settings['semaphore'] ?? [90, 80, 70, 60]));
$semaphore = [
    (int) old('semaphore_0', $semDefault[0] ?? 90),
    (int) old('semaphore_1', $semDefault[1] ?? 80),
    (int) old('semaphore_2', $semDefault[2] ?? 70),
    (int) old('semaphore_3', $semDefault[3] ?? 60),
];
?>
<form method="post" action="/admin/configuracion" enctype="multipart/form-data" class="vstack gap-4" novalidate>
    <?= csrf_field() ?>
    <?= method_field('PUT') ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h2 class="h5 mb-3">Identidad institucional</h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="institution_name">Nombre de la institución <span class="text-danger">*</span></label>
                    <input class="form-control<?= $invalid('institution_name') ?>" id="institution_name" name="institution_name" maxlength="150" required value="<?= e($v('institution_name')) ?>">
                    <?= $err('institution_name') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="system_name">Nombre del sistema <span class="text-danger">*</span></label>
                    <input class="form-control<?= $invalid('system_name') ?>" id="system_name" name="system_name" maxlength="150" required value="<?= e($v('system_name')) ?>">
                    <?= $err('system_name') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="logo">Logotipo</label>
                    <input type="file" class="form-control<?= $invalid('logo') ?>" id="logo" name="logo" accept="image/png,image/jpeg,image/webp">
                    <?= $err('logo') ?>
                    <div class="form-text">PNG, JPEG o WebP. Máx. 1 MB. SVG no permitido. Se re-codifica al guardar.</div>
                    <?php if (!empty($settings['logo_path']) && preg_match('#^/uploads/branding/[A-Za-z0-9._-]+$#', (string) $settings['logo_path'])): ?>
                        <div class="mt-2 d-flex align-items-center gap-2">
                            <img src="<?= e($settings['logo_path']) ?>" alt="Logotipo actual" width="48" height="48" class="border rounded bg-white p-1">
                            <span class="small text-muted"><?= e($settings['logo_path']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h2 class="h5 mb-3">Colores</h2>
            <div class="row g-3">
                <?php foreach (['color_primary' => 'Primario', 'color_secondary' => 'Secundario', 'color_accent' => 'Acento', 'color_background' => 'Fondo'] as $key => $label): ?>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="<?= e($key) ?>"><?= e($label) ?></label>
                        <input type="color" class="form-control form-control-color w-100<?= $invalid($key) ?>" id="<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e($v($key, '#000000')) ?>" required>
                        <?= $err($key) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h2 class="h5 mb-3">Textos públicos</h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="welcome_text">Bienvenida <span class="text-danger">*</span></label>
                    <textarea class="form-control<?= $invalid('welcome_text') ?>" id="welcome_text" name="welcome_text" rows="6" maxlength="5000" required><?= e($v('welcome_text')) ?></textarea>
                    <?= $err('welcome_text') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="thank_you_text">Agradecimiento <span class="text-danger">*</span></label>
                    <textarea class="form-control<?= $invalid('thank_you_text') ?>" id="thank_you_text" name="thank_you_text" rows="6" maxlength="5000" required><?= e($v('thank_you_text')) ?></textarea>
                    <?= $err('thank_you_text') ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm" id="privacidad">
        <div class="card-body p-4">
            <h2 class="h5 mb-3">Privacidad</h2>
            <div class="mb-3">
                <label class="form-label" for="privacy_notice">Aviso de privacidad <span class="text-danger">*</span></label>
                <textarea class="form-control<?= $invalid('privacy_notice') ?>" id="privacy_notice" name="privacy_notice" rows="12" maxlength="20000" required><?= e($v('privacy_notice')) ?></textarea>
                <?= $err('privacy_notice') ?>
            </div>
            <div class="form-check">
                <input type="hidden" name="privacy_notice_reviewed" value="0">
                <input class="form-check-input<?= $invalid('privacy_notice_reviewed') ?>" type="checkbox" id="privacy_notice_reviewed" name="privacy_notice_reviewed" value="1"
                    <?= !empty(old('privacy_notice_reviewed', $settings['privacy_notice_reviewed'] ?? false)) ? ' checked' : '' ?>>
                <label class="form-check-label" for="privacy_notice_reviewed">El aviso fue revisado y aprobado por la institución</label>
                <?= $err('privacy_notice_reviewed') ?>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h2 class="h5 mb-3">Operación y semáforo</h2>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label" for="min_group_size">Tamaño mínimo de grupo</label>
                    <input type="number" class="form-control<?= $invalid('min_group_size') ?>" id="min_group_size" name="min_group_size" min="3" max="50" required value="<?= e((string) $v('min_group_size', 5)) ?>">
                    <?= $err('min_group_size') ?>
                    <div class="form-text">No se muestran estadísticas bajo este umbral.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="retention_months">Retención (meses)</label>
                    <input type="number" class="form-control<?= $invalid('retention_months') ?>" id="retention_months" name="retention_months" min="6" max="120" required value="<?= e((string) $v('retention_months', 36)) ?>">
                    <?= $err('retention_months') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label d-block">Participación previa</label>
                    <div class="form-check form-switch mt-2">
                        <input type="hidden" name="previous_participation_warning" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="previous_participation_warning" name="previous_participation_warning" value="1"
                            <?= !empty(old('previous_participation_warning', $settings['previous_participation_warning'] ?? true)) ? ' checked' : '' ?>>
                        <label class="form-check-label" for="previous_participation_warning">Mostrar advertencia si el navegador ya participó</label>
                    </div>
                </div>
                <?php
                $labels = ['Excelente (≥)', 'Bueno (≥)', 'Aceptable (≥)', 'Bajo (≥)'];
                foreach ($labels as $i => $label):
                ?>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="semaphore_<?= $i ?>"><?= e($label) ?></label>
                        <input type="number" class="form-control<?= $invalid('semaphore_' . $i) ?>" id="semaphore_<?= $i ?>" name="semaphore_<?= $i ?>" min="0" max="100" required value="<?= e((string) ($semaphore[$i] ?? 0)) ?>">
                        <?= $err('semaphore_' . $i) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg" aria-hidden="true"></i> Guardar configuración</button>
    </div>
</form>
