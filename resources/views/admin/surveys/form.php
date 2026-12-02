<?php
/** @var \App\Core\View $this */
use App\Helpers\DateHelper;

$this->layout('layouts/admin', ['title' => $title]);
$v = static fn (string $key, mixed $default = '') => old($key, $survey[$key] ?? $default);
$invalid = static fn (string $key): string => field_error($key) ? ' is-invalid' : '';
$err = static fn (string $key): string => ($m = field_error($key)) ? '<div class="invalid-feedback">' . e($m) . '</div>' : '';
$dt = static fn (string $key): string => (string) old($key, $survey ? DateHelper::utcToInput($survey[$key]) : '');
$action = $survey ? '/admin/encuestas/' . (int) $survey['id'] : '/admin/encuestas';
?>
<form method="post" action="<?= e($action) ?>" class="card border-0 shadow-sm" novalidate>
    <?= csrf_field() ?>
    <?php if ($survey): ?><?= method_field('PUT') ?><?php endif; ?>
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label" for="title">Título <span class="text-danger">*</span></label>
                <input class="form-control<?= $invalid('title') ?>" id="title" name="title" maxlength="200" required value="<?= e($v('title')) ?>">
                <?= $err('title') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="slug">Identificador para la URL</label>
                <div class="input-group">
                    <span class="input-group-text">/encuesta/</span>
                    <input class="form-control<?= $invalid('slug') ?>" id="slug" name="slug" maxlength="120" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="<?= e($v('slug')) ?>" <?= $slugLocked ? 'readonly' : '' ?> aria-describedby="slug-help">
                    <?= $err('slug') ?>
                </div>
                <div id="slug-help" class="form-text"><?= $slugLocked ? 'No se puede cambiar porque la encuesta ya tiene respuestas (el QR impreso dejaría de funcionar).' : 'Se genera a partir del título si se deja vacío. Solo minúsculas, números y guiones.' ?></div>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="series_key">Serie (comparación histórica)</label>
                <input class="form-control<?= $invalid('series_key') ?>" id="series_key" name="series_key" maxlength="60" value="<?= e($v('series_key')) ?>" aria-describedby="series-help">
                <?= $err('series_key') ?>
                <div id="series-help" class="form-text">Ediciones con la misma serie se comparan entre sí (p. ej. <code>bar</code>).</div>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="academic_period_id">Período académico</label>
                <select class="form-select<?= $invalid('academic_period_id') ?>" id="academic_period_id" name="academic_period_id">
                    <option value="">Período vigente</option>
                    <?php foreach ($periods as $p): ?>
                        <option value="<?= (int) $p['id'] ?>"<?= (string) $v('academic_period_id') === (string) $p['id'] ? ' selected' : '' ?>><?= e($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $err('academic_period_id') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="starts_at">Fecha y hora de inicio</label>
                <input type="datetime-local" class="form-control<?= $invalid('starts_at') ?>" id="starts_at" name="starts_at" value="<?= e($dt('starts_at')) ?>">
                <?= $err('starts_at') ?>
                <div class="form-text">Hora de Ecuador (America/Guayaquil). Opcional para encuestas activadas manualmente.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="ends_at">Fecha y hora de cierre</label>
                <input type="datetime-local" class="form-control<?= $invalid('ends_at') ?>" id="ends_at" name="ends_at" value="<?= e($dt('ends_at')) ?>">
                <?= $err('ends_at') ?>
                <div class="form-text">Al llegar esta fecha la encuesta deja de recibir respuestas automáticamente.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="description">Descripción</label>
                <textarea class="form-control<?= $invalid('description') ?>" id="description" name="description" rows="3" maxlength="2000"><?= e($v('description')) ?></textarea>
                <?= $err('description') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="objective">Objetivo</label>
                <textarea class="form-control<?= $invalid('objective') ?>" id="objective" name="objective" rows="3" maxlength="2000"><?= e($v('objective')) ?></textarea>
                <?= $err('objective') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="welcome_message">Mensaje de bienvenida</label>
                <textarea class="form-control<?= $invalid('welcome_message') ?>" id="welcome_message" name="welcome_message" rows="7" maxlength="5000"><?= e($v('welcome_message')) ?></textarea>
                <?= $err('welcome_message') ?>
                <div class="form-text">El primer párrafo se muestra como título. Separe párrafos con una línea en blanco.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="thank_you_message">Mensaje de agradecimiento</label>
                <textarea class="form-control<?= $invalid('thank_you_message') ?>" id="thank_you_message" name="thank_you_message" rows="7" maxlength="3000"><?= e($v('thank_you_message')) ?></textarea>
                <?= $err('thank_you_message') ?>
            </div>
        </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end gap-2 p-3">
        <a href="<?= $survey ? '/admin/encuestas/' . (int) $survey['id'] : '/admin/encuestas' ?>" class="btn btn-outline-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg" aria-hidden="true"></i> Guardar</button>
    </div>
</form>
