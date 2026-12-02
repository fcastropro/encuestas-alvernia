<?php
/** @var array<string, mixed> $q */
$id = (int) $q['id'];
$type = (string) $q['type'];
$required = (int) $q['is_required'] === 1;
$likert = (array) config('surveys.likert');
$helpId = 'q' . $id . '-help';
$errorId = 'q' . $id . '-error';
$describedBy = trim((!empty($q['help_text']) || $q['show_privacy_hint'] ? $helpId . ' ' : '') . $errorId);
$labelText = (!empty($q['number_label']) ? $q['number_label'] . '. ' : '') . $q['text'];
?>
<fieldset class="question mb-4" data-question-id="<?= $id ?>" data-type="<?= e($type) ?>" data-required="<?= $required ? '1' : '0' ?>"
          data-conditions="<?= e($conditions) ?>" data-code="<?= e($q['code']) ?>" aria-describedby="<?= e($describedBy) ?>"
          <?php if ($type === 'likert'): ?>data-min="<?= (int) ($q['scale_min'] ?? 1) ?>" data-max="<?= (int) ($q['scale_max'] ?? 5) ?>"<?php endif; ?>>
    <legend class="question-title h6 fw-semibold">
        <?= e($labelText) ?>
        <?php if ($required): ?><span class="text-danger" aria-hidden="true">*</span><span class="visually-hidden">(obligatoria)</span><?php else: ?><span class="badge text-bg-light border fw-normal ms-1">Opcional</span><?php endif; ?>
    </legend>
    <?php if (!empty($q['help_text']) || $q['show_privacy_hint']): ?>
        <div id="<?= e($helpId) ?>" class="form-text mb-2">
            <?= e($q['help_text'] ?? '') ?>
            <?php if ($q['show_privacy_hint']): ?>
                <span class="d-block text-warning-emphasis"><i class="bi bi-shield-exclamation" aria-hidden="true"></i> Por favor, no incluyas nombres ni información personal de estudiantes, docentes o trabajadores.</span>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if (in_array($type, ['single_choice', 'yes_no'], true)): ?>
        <div class="choice-list">
            <?php foreach ($q['options'] as $o): $oid = 'q' . $id . 'o' . (int) $o['id']; ?>
                <div class="choice-item">
                    <input class="btn-check" type="radio" name="q<?= $id ?>" id="<?= e($oid) ?>" value="<?= (int) $o['id'] ?>" data-other="<?= (int) $o['is_other'] ?>">
                    <label class="btn choice-btn" for="<?= e($oid) ?>"><span class="choice-dot" aria-hidden="true"></span><?= e($o['label']) ?></label>
                </div>
            <?php endforeach; ?>
        </div>
    <?php elseif ($type === 'dropdown'): ?>
        <select class="form-select form-select-lg" name="q<?= $id ?>" aria-label="<?= e($q['text']) ?>">
            <option value="">Selecciona una opción</option>
            <?php foreach ($q['options'] as $o): ?>
                <option value="<?= (int) $o['id'] ?>" data-other="<?= (int) $o['is_other'] ?>"><?= e($o['label']) ?></option>
            <?php endforeach; ?>
        </select>
    <?php elseif ($type === 'multiple_choice'): ?>
        <div class="choice-list">
            <?php foreach ($q['options'] as $o): $oid = 'q' . $id . 'o' . (int) $o['id']; ?>
                <div class="choice-item">
                    <input class="btn-check" type="checkbox" name="q<?= $id ?>[]" id="<?= e($oid) ?>" value="<?= (int) $o['id'] ?>"
                           data-exclusive="<?= (int) $o['is_exclusive'] ?>" data-other="<?= (int) $o['is_other'] ?>">
                    <label class="btn choice-btn choice-check" for="<?= e($oid) ?>"><span class="choice-box" aria-hidden="true"><i class="bi bi-check-lg"></i></span><?= e($o['label']) ?></label>
                </div>
            <?php endforeach; ?>
        </div>
    <?php elseif ($type === 'likert'): ?>
        <div class="likert-scale" role="radiogroup" aria-label="<?= e($q['text']) ?>">
            <?php for ($v = (int) ($q['scale_min'] ?? 1); $v <= (int) ($q['scale_max'] ?? 5); $v++): $meta = $likert[$v] ?? ['label' => (string) $v, 'icon' => 'bi-circle', 'color' => '#607d8b']; $oid = 'q' . $id . 'v' . $v; ?>
                <div class="likert-item">
                    <input class="btn-check" type="radio" name="q<?= $id ?>" id="<?= e($oid) ?>" value="<?= $v ?>">
                    <label class="likert-btn likert-<?= $v ?>" for="<?= e($oid) ?>">
                        <i class="bi <?= e($meta['icon']) ?> likert-icon" aria-hidden="true"></i>
                        <span class="likert-value" aria-hidden="true"><?= $v ?></span>
                        <span class="likert-label"><?= e($meta['label']) ?></span>
                    </label>
                </div>
            <?php endfor; ?>
        </div>
        <?php if ((int) $q['allow_na'] === 1): ?>
            <div class="mt-2">
                <input class="btn-check" type="radio" name="q<?= $id ?>" id="q<?= $id ?>na" value="na">
                <label class="btn btn-sm likert-na" for="q<?= $id ?>na"><i class="bi bi-dash-circle" aria-hidden="true"></i> <?= e(config('surveys.likert_na_label')) ?></label>
            </div>
        <?php endif; ?>
    <?php elseif ($type === 'short_text' || $type === 'long_text'): $max = (int) ($q['max_length'] ?? ($type === 'short_text' ? 255 : 1000)); ?>
        <?php if ($type === 'short_text'): ?>
            <input type="text" class="form-control form-control-lg" name="q<?= $id ?>" maxlength="<?= $max ?>" aria-label="<?= e($q['text']) ?>" data-counter="#q<?= $id ?>-counter">
        <?php else: ?>
            <textarea class="form-control" name="q<?= $id ?>" rows="4" maxlength="<?= $max ?>" aria-label="<?= e($q['text']) ?>" data-counter="#q<?= $id ?>-counter"></textarea>
        <?php endif; ?>
        <div class="form-text text-end"><span id="q<?= $id ?>-counter">0</span> / <?= $max ?> caracteres</div>
    <?php elseif ($type === 'course_section'): ?>
        <?php if ($courses === []): ?>
            <p class="text-muted small mb-0">No hay cursos habilitados por el momento; puedes continuar.</p>
        <?php else: ?>
            <div class="row g-2">
                <div class="col-sm-7">
                    <label class="form-label small" for="q<?= $id ?>-course">Curso</label>
                    <select class="form-select form-select-lg" id="q<?= $id ?>-course" data-role="course">
                        <option value="">Selecciona tu curso</option>
                        <?php foreach ($courses as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-5">
                    <label class="form-label small" for="q<?= $id ?>-section">Paralelo</label>
                    <select class="form-select form-select-lg" id="q<?= $id ?>-section" data-role="section" disabled>
                        <option value="">Selecciona el curso primero</option>
                    </select>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (in_array($type, ['single_choice', 'multiple_choice', 'dropdown'], true) && array_filter($q['options'], static fn ($o) => (int) $o['is_other'] === 1)): ?>
        <div class="other-wrapper mt-2 d-none">
            <label class="form-label small" for="q<?= $id ?>-other">Especifica (opcional)</label>
            <input type="text" class="form-control" id="q<?= $id ?>-other" data-role="other" maxlength="255">
            <div class="form-text"><i class="bi bi-shield-exclamation" aria-hidden="true"></i> No incluyas nombres ni datos personales.</div>
        </div>
    <?php endif; ?>
    <div class="invalid-feedback d-block question-error" id="<?= e($errorId) ?>" aria-live="polite"></div>
</fieldset>
