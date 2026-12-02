<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <p class="text-muted small mb-0"><?= e($survey['title']) ?></p>
        <?php if (!empty($hasDraft)): ?>
            <span class="badge text-bg-warning">Borrador pendiente de publicar</span>
        <?php else: ?>
            <span class="badge text-bg-success">Versión publicada v<?= (int) $version['version_number'] ?></span>
        <?php endif; ?>
    </div>
    <div class="d-flex gap-2">
        <?php if (!empty($hasDraft) && can('surveys.publish')): ?>
            <form method="post" action="/admin/preguntas/publicar">
                <?= csrf_field() ?>
                <button class="btn btn-success" type="submit"><i class="bi bi-cloud-upload" aria-hidden="true"></i> Publicar cambios</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if (!$editable && $lockReason): ?>
    <div class="alert alert-warning"><?= e($lockReason) ?></div>
<?php endif; ?>

<?php if ($editable): ?>
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h6">Agregar pregunta</h2>
        <form method="post" action="/admin/preguntas" class="row g-2 align-items-end">
            <?= csrf_field() ?>
            <div class="col-md-5">
                <label class="form-label small" for="new-text">Texto</label>
                <input type="text" class="form-control" id="new-text" name="text" required maxlength="500">
            </div>
            <div class="col-md-3">
                <label class="form-label small" for="new-type">Tipo</label>
                <select class="form-select" id="new-type" name="type" required>
                    <?php foreach ($types as $k => $label): ?>
                        <option value="<?= e($k) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small" for="new-number">N.º</label>
                <input type="text" class="form-control" id="new-number" name="number_label" maxlength="10">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Agregar</button>
            </div>
            <input type="hidden" name="is_required" value="1">
            <input type="hidden" name="allow_na" value="1">
            <input type="hidden" name="include_in_metrics" value="1">
            <input type="hidden" name="options[0][code]" value="opt_a">
            <input type="hidden" name="options[0][label]" value="Opción A">
            <input type="hidden" name="options[1][code]" value="opt_b">
            <input type="hidden" name="options[1][label]" value="Opción B">
        </form>
        <p class="small text-muted mt-2 mb-0">Para selección única/múltiple puede editar las opciones después de crear la pregunta.</p>
    </div>
</div>
<?php endif; ?>

<div class="vstack gap-3">
<?php foreach ($questions as $q): ?>
    <div class="card border-0 shadow-sm" id="pregunta-<?= (int) $q['id'] ?>">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                <div>
                    <span class="badge text-bg-light border"><?= e($types[$q['type']] ?? $q['type']) ?></span>
                    <?php if (!(int) $q['is_active']): ?><span class="badge text-bg-secondary">Inactiva</span><?php endif; ?>
                </div>
                <?php if ($editable): ?>
                <div class="btn-group btn-group-sm">
                    <form method="post" action="/admin/preguntas/<?= (int) $q['id'] ?>/mover">
                        <?= csrf_field() ?>
                        <input type="hidden" name="direction" value="up">
                        <button class="btn btn-outline-secondary" type="submit" title="Subir"><i class="bi bi-arrow-up" aria-hidden="true"></i></button>
                    </form>
                    <form method="post" action="/admin/preguntas/<?= (int) $q['id'] ?>/mover">
                        <?= csrf_field() ?>
                        <input type="hidden" name="direction" value="down">
                        <button class="btn btn-outline-secondary" type="submit" title="Bajar"><i class="bi bi-arrow-down" aria-hidden="true"></i></button>
                    </form>
                    <form method="post" action="/admin/preguntas/<?= (int) $q['id'] ?>/estado">
                        <?= csrf_field() ?>
                        <button class="btn btn-outline-secondary" type="submit"><?= (int) $q['is_active'] ? 'Desactivar' : 'Activar' ?></button>
                    </form>
                    <form method="post" action="/admin/preguntas/<?= (int) $q['id'] ?>" onsubmit="return confirm('¿Eliminar esta pregunta?');">
                        <?= csrf_field() ?>
                        <?= method_field('DELETE') ?>
                        <button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash" aria-hidden="true"></i></button>
                    </form>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($editable): ?>
            <form method="post" action="/admin/preguntas/<?= (int) $q['id'] ?>">
                <?= csrf_field() ?>
                <?= method_field('PUT') ?>
                <div class="row g-2">
                    <div class="col-md-2">
                        <label class="form-label small">N.º</label>
                        <input type="text" class="form-control" name="number_label" value="<?= e((string) $q['number_label']) ?>" maxlength="10">
                    </div>
                    <div class="col-md-10">
                        <label class="form-label small">Texto</label>
                        <input type="text" class="form-control" name="text" value="<?= e($q['text']) ?>" required maxlength="500">
                    </div>
                    <?php if (in_array($q['type'], ['long_text', 'short_text'], true)): ?>
                    <div class="col-md-4">
                        <label class="form-label small">Máx. caracteres</label>
                        <input type="number" class="form-control" name="max_length" value="<?= (int) ($q['max_length'] ?: 500) ?>" min="10" max="5000">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="show_privacy_hint" value="1" id="priv-<?= (int) $q['id'] ?>" <?= (int) $q['show_privacy_hint'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="priv-<?= (int) $q['id'] ?>">Aviso de privacidad</label>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if (in_array($q['type'], ['single_choice', 'multiple_choice', 'dropdown', 'yes_no'], true)): ?>
                    <div class="col-12">
                        <label class="form-label small">Opciones (una por línea: código|etiqueta)</label>
                        <textarea class="form-control" name="options_raw" rows="4" data-options-for="<?= (int) $q['id'] ?>"><?php
                            foreach ($q['options'] as $o) {
                                echo e($o['code'] . '|' . $o['label']) . "\n";
                            }
                        ?></textarea>
                        <div class="options-hidden" data-target="<?= (int) $q['id'] ?>"></div>
                    </div>
                    <?php endif; ?>
                    <div class="col-12">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="is_required" value="1" id="req-<?= (int) $q['id'] ?>" <?= (int) $q['is_required'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="req-<?= (int) $q['id'] ?>">Obligatoria</label>
                        </div>
                        <?php if ($q['type'] === 'likert'): ?>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="allow_na" value="1" id="na-<?= (int) $q['id'] ?>" <?= (int) $q['allow_na'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="na-<?= (int) $q['id'] ?>">Permitir “No puedo evaluarlo”</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="include_in_metrics" value="1" id="met-<?= (int) $q['id'] ?>" <?= (int) $q['include_in_metrics'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="met-<?= (int) $q['id'] ?>">Incluir en métricas</label>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-sm btn-primary">Guardar</button>
                    </div>
                </div>
            </form>
            <?php else: ?>
                <strong><?= e(trim(($q['number_label'] ? $q['number_label'] . '. ' : '') . $q['text'])) ?></strong>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
</div>

<?php if ($editable): ?>
<?php $this->start('scripts'); ?>
<script nonce="<?= e(csp_nonce()) ?>">
document.querySelectorAll('textarea[data-options-for]').forEach(function (ta) {
    const form = ta.closest('form');
    form.addEventListener('submit', function () {
        const box = form.querySelector('.options-hidden');
        box.innerHTML = '';
        ta.value.split(/\n+/).map(function (line) { return line.trim(); }).filter(Boolean).forEach(function (line, i) {
            const parts = line.split('|');
            const code = (parts[0] || '').trim();
            const label = (parts[1] || parts[0] || '').trim();
            [['code', code], ['label', label]].forEach(function (pair) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'options[' + i + '][' + pair[0] + ']';
                input.value = pair[1];
                box.appendChild(input);
            });
        });
    });
});
</script>
<?php $this->stop(); ?>
<?php endif; ?>
