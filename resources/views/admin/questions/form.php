<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);

$sid = (int) $survey['id'];
$sectionId = (int) $section['id'];
$vid = (int) $section['survey_version_id'];
$isEdit = $question !== null;
$choiceTypes = ['single_choice', 'multiple_choice', 'dropdown', 'yes_no'];
$textTypes = ['short_text', 'long_text'];

$v = static function (string $key, mixed $default = '') use ($question) {
    return old($key, $question[$key] ?? $default);
};
$invalid = static fn (string $key): string => field_error($key) ? ' is-invalid' : '';
$err = static fn (string $key): string => ($m = field_error($key)) ? '<div class="invalid-feedback d-block">' . e($m) . '</div>' : '';
$checked = static function (string $key, mixed $default = '0') use ($v): string {
    return (string) $v($key, $default) === '1' ? ' checked' : '';
};

$currentType = (string) $v('type', 'single_choice');
$oldOptions = old('options');
if (!is_array($oldOptions)) {
    $oldOptions = $question['options'] ?? [];
}
if ($oldOptions === [] && $currentType === 'yes_no' && !$isEdit) {
    $oldOptions = [
        ['code' => 'yes', 'label' => 'Sí', 'is_active' => 1],
        ['code' => 'no', 'label' => 'No', 'is_active' => 1],
    ];
}
$oldConditions = old('conditions');
if (!is_array($oldConditions)) {
    $oldConditions = array_map(static fn ($c) => [
        'depends_on' => $c['depends_on'],
        'option_id' => $c['option_id'],
        'operator' => $c['operator'],
    ], $question['conditions'] ?? []);
}

$action = $isEdit
    ? '/admin/preguntas/' . (int) $question['id']
    : '/admin/secciones/' . $sectionId . '/preguntas';
$backUrl = '/admin/encuestas/' . $sid . '/preguntas?version=' . $vid . ($isEdit ? '#pregunta-' . (int) $question['id'] : '#seccion-' . $sectionId);
?>
<nav aria-label="Miga de pan" class="mb-2">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="/admin/encuestas">Encuestas</a></li>
        <li class="breadcrumb-item"><a href="/admin/encuestas/<?= $sid ?>"><?= e($survey['title']) ?></a></li>
        <li class="breadcrumb-item"><a href="<?= e($backUrl) ?>">Secciones y preguntas</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= $isEdit ? 'Editar' : 'Nueva' ?></li>
    </ol>
</nav>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 mb-1"><?= e($title) ?></h2>
        <p class="small text-muted mb-0">
            Sección: <strong><?= e($section['title']) ?></strong>
            · Encuesta: <?= e($survey['title']) ?>
        </p>
    </div>
    <a href="<?= e($backUrl) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver al constructor
    </a>
</div>

<?= $err('options') ?>
<?= $err('conditions') ?>

<form method="post" action="<?= e($action) ?>" class="card border-0 shadow-sm" id="question-form" novalidate
      data-choice-types="<?= e(implode(',', $choiceTypes)) ?>"
      data-text-types="<?= e(implode(',', $textTypes)) ?>"
      data-reserved="<?= e(json_encode(array_values($reserved), JSON_UNESCAPED_UNICODE)) ?>"
      data-sources="<?= e(json_encode($sources, JSON_UNESCAPED_UNICODE)) ?>">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?><?= method_field('PUT') ?><?php endif; ?>

    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="type">Tipo <span class="text-danger">*</span></label>
                <select class="form-select<?= $invalid('type') ?>" id="type" name="type" required>
                    <?php foreach ($types as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= $currentType === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $err('type') ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="code">Código <span class="text-danger">*</span></label>
                <input class="form-control<?= $invalid('code') ?>" id="code" name="code" maxlength="60" required
                       pattern="[a-z][a-z0-9_]{0,59}" value="<?= e($v('code')) ?>"
                       aria-describedby="code-help"
                       <?= $currentType === 'course_section' ? ' readonly' : '' ?>>
                <?= $err('code') ?>
                <div id="code-help" class="form-text">Identificador estable (minúsculas, números y guion bajo). Usado en métricas y reportes.</div>
                <div id="code-reserved-hint" class="form-text text-warning d-none">Este código está reservado para métricas institucionales; úsalo solo si corresponde a esa pregunta semántica.</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="number_label">Numeración</label>
                <input class="form-control<?= $invalid('number_label') ?>" id="number_label" name="number_label" maxlength="10"
                       value="<?= e($v('number_label')) ?>" placeholder="Ej. 3 o 3a">
                <?= $err('number_label') ?>
            </div>

            <div class="col-12">
                <label class="form-label" for="text">Texto de la pregunta <span class="text-danger">*</span></label>
                <input class="form-control<?= $invalid('text') ?>" id="text" name="text" maxlength="500" required value="<?= e($v('text')) ?>">
                <?= $err('text') ?>
            </div>
            <div class="col-12">
                <label class="form-label" for="help_text">Texto de ayuda</label>
                <input class="form-control<?= $invalid('help_text') ?>" id="help_text" name="help_text" maxlength="500" value="<?= e($v('help_text')) ?>">
                <?= $err('help_text') ?>
            </div>

            <div class="col-md-6">
                <label class="form-label" for="survey_section_id">Sección</label>
                <select class="form-select<?= $invalid('survey_section_id') ?>" id="survey_section_id" name="survey_section_id">
                    <?php foreach ($sections as $s): ?>
                        <option value="<?= (int) $s['id'] ?>"<?= (string) $v('survey_section_id', $sectionId) === (string) $s['id'] ? ' selected' : '' ?>>
                            <?= e($s['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $err('survey_section_id') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label d-block">Opciones generales</label>
                <div class="d-flex flex-wrap gap-3 mt-2">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_required" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_required" name="is_required" value="1"<?= $checked('is_required', '1') ?>>
                        <label class="form-check-label" for="is_required">Obligatoria</label>
                    </div>
                    <?php if ($isEdit): ?>
                        <div class="form-check form-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"<?= $checked('is_active', '1') ?>>
                            <label class="form-check-label" for="is_active">Activa</label>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="is_active" value="1">
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div id="panel-course" class="alert alert-light border mt-4 mb-0 d-none" role="status">
            <div class="fw-semibold mb-1"><i class="bi bi-mortarboard me-1" aria-hidden="true"></i> Selección de curso y paralelo</div>
            <p class="small mb-0">
                Esta pregunta usa el catálogo institucional de cursos y paralelos (no opciones fijas).
                El código debe ser <code>course</code>. Administra el catálogo en
                <a href="/admin/cursos">Cursos</a> y <a href="/admin/paralelos">Paralelos</a>.
            </p>
        </div>

        <div id="panel-likert" class="border rounded p-3 mt-4 d-none">
            <h3 class="h6 mb-2">Configuración de escala Likert</h3>
            <p class="small text-muted">La escala va de 1 a 5 (Muy insatisfecho → Muy satisfecho), con etiquetas e iconos institucionales.</p>
            <div class="d-flex flex-wrap gap-3">
                <div class="form-check form-switch">
                    <input type="hidden" name="allow_na" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="allow_na" name="allow_na" value="1"<?= $checked('allow_na') ?>>
                    <label class="form-check-label" for="allow_na">Permitir «No aplica / No puedo evaluarlo»</label>
                </div>
                <div class="form-check form-switch">
                    <input type="hidden" name="include_in_metrics" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="include_in_metrics" name="include_in_metrics" value="1"<?= $checked('include_in_metrics', '1') ?>>
                    <label class="form-check-label" for="include_in_metrics">Incluir en métricas de satisfacción</label>
                </div>
            </div>
        </div>

        <div id="panel-text" class="border rounded p-3 mt-4 d-none">
            <h3 class="h6 mb-3">Configuración de texto</h3>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="max_length">Longitud máxima</label>
                    <input type="number" class="form-control<?= $invalid('max_length') ?>" id="max_length" name="max_length"
                           min="10" max="5000" value="<?= e((string) $v('max_length', $currentType === 'short_text' ? '255' : '1000')) ?>">
                    <?= $err('max_length') ?>
                    <div class="form-text">Entre 10 y 5000 caracteres.</div>
                </div>
                <div class="col-md-8 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input type="hidden" name="show_privacy_hint" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="show_privacy_hint" name="show_privacy_hint" value="1"<?= $checked('show_privacy_hint') ?>>
                        <label class="form-check-label" for="show_privacy_hint">Mostrar aviso de privacidad junto a la pregunta</label>
                    </div>
                </div>
            </div>
        </div>

        <div id="panel-options" class="border rounded p-3 mt-4 d-none">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div>
                    <h3 class="h6 mb-0">Opciones de respuesta</h3>
                    <p class="small text-muted mb-0">Se requieren al menos dos opciones activas. Conserva el <code>id</code> al editar para no romper condiciones existentes.</p>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary" id="add-option">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Añadir opción
                </button>
            </div>
            <?= $err('options') ?>
            <div id="options-rows" class="d-grid gap-2"></div>
        </div>

        <?php if ($sources !== [] || $oldConditions !== []): ?>
            <div id="panel-conditions" class="border rounded p-3 mt-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div>
                        <h3 class="h6 mb-0">Condiciones de visualización</h3>
                        <p class="small text-muted mb-0">La pregunta solo se muestra si se cumplen estas condiciones. Debe depender de una pregunta de selección ubicada antes.</p>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="add-condition"<?= $sources === [] ? ' disabled' : '' ?>>
                        <i class="bi bi-plus-lg" aria-hidden="true"></i> Añadir condición
                    </button>
                </div>
                <?php if ($sources === []): ?>
                    <p class="small text-muted mb-0">Aún no hay preguntas de selección anteriores que puedan usarse como origen.</p>
                <?php endif; ?>
                <div id="conditions-rows" class="d-grid gap-2"></div>
            </div>
        <?php endif; ?>
    </div>

    <div class="card-footer bg-white d-flex justify-content-between flex-wrap gap-2 p-3">
        <a href="<?= e($backUrl) ?>" class="btn btn-outline-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg" aria-hidden="true"></i> <?= $isEdit ? 'Guardar cambios' : 'Crear pregunta' ?>
        </button>
    </div>
</form>

<template id="option-row-template">
    <div class="option-row border rounded p-2 bg-light-subtle">
        <div class="row g-2 align-items-end">
            <input type="hidden" data-field="id" value="">
            <div class="col-md-4">
                <label class="form-label small mb-1">Etiqueta</label>
                <input class="form-control form-control-sm" data-field="label" maxlength="255" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Código</label>
                <input class="form-control form-control-sm" data-field="code" maxlength="60" pattern="[a-z][a-z0-9_]{0,59}" placeholder="auto">
            </div>
            <div class="col-md-4">
                <div class="d-flex flex-wrap gap-2 small pt-1" data-flags>
                    <label class="form-check form-check-inline mb-0"><input class="form-check-input" type="checkbox" data-field="is_active" value="1" checked> Activa</label>
                    <label class="form-check form-check-inline mb-0 flag-exclusive d-none"><input class="form-check-input" type="checkbox" data-field="is_exclusive" value="1"> Exclusiva</label>
                    <label class="form-check form-check-inline mb-0 flag-other d-none"><input class="form-check-input" type="checkbox" data-field="is_other" value="1"> Otro</label>
                    <label class="form-check form-check-inline mb-0 flag-na d-none"><input class="form-check-input" type="checkbox" data-field="is_na" value="1"> N/A</label>
                </div>
            </div>
            <div class="col-md-1">
                <button type="button" class="btn btn-sm btn-outline-danger w-100" data-remove-option title="Quitar">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>
</template>

<?php $this->start('scripts'); ?>
<script nonce="<?= e(csp_nonce()) ?>">
(function () {
    'use strict';

    const form = document.getElementById('question-form');
    if (!form) return;

    const choiceTypes = (form.dataset.choiceTypes || '').split(',');
    const textTypes = (form.dataset.textTypes || '').split(',');
    const reserved = JSON.parse(form.dataset.reserved || '[]');
    const sources = JSON.parse(form.dataset.sources || '[]');
    const typeSelect = document.getElementById('type');
    const codeInput = document.getElementById('code');
    const reservedHint = document.getElementById('code-reserved-hint');
    const optionsRows = document.getElementById('options-rows');
    const optionTemplate = document.getElementById('option-row-template');
    const conditionsRows = document.getElementById('conditions-rows');

    const initialOptions = <?= json_encode(array_values(array_map(static function ($o) {
        return [
            'id' => $o['id'] ?? null,
            'code' => $o['code'] ?? '',
            'label' => $o['label'] ?? '',
            'is_exclusive' => !empty($o['is_exclusive']) ? 1 : 0,
            'is_other' => !empty($o['is_other']) ? 1 : 0,
            'is_na' => !empty($o['is_na']) ? 1 : 0,
            'is_active' => !isset($o['is_active']) || !empty($o['is_active']) ? 1 : 0,
        ];
    }, $oldOptions)), JSON_UNESCAPED_UNICODE) ?>;

    const initialConditions = <?= json_encode(array_values($oldConditions), JSON_UNESCAPED_UNICODE) ?>;

    function currentType() {
        return typeSelect.value;
    }

    function reindexOptions() {
        optionsRows.querySelectorAll('.option-row').forEach(function (row, index) {
            row.querySelectorAll('[data-field]').forEach(function (el) {
                const field = el.dataset.field;
                if (field === 'id') {
                    el.name = 'options[' + index + '][id]';
                    return;
                }
                if (el.type === 'checkbox') {
                    el.name = 'options[' + index + '][' + field + ']';
                    return;
                }
                el.name = 'options[' + index + '][' + field + ']';
            });
            // Hidden 0 for unchecked checkbox fields that the backend expects as bool-ish flags.
            ['is_exclusive', 'is_other', 'is_na', 'is_active'].forEach(function (flag) {
                const cb = row.querySelector('[data-field="' + flag + '"]');
                if (!cb) return;
                let hidden = row.querySelector('input[type="hidden"][data-flag-for="' + flag + '"]');
                if (!hidden && flag !== 'is_active') {
                    // exclusive/other/na: absent means 0; no hidden needed.
                    return;
                }
                if (flag === 'is_active') {
                    if (!hidden) {
                        hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.dataset.flagFor = 'is_active';
                        hidden.value = '0';
                        cb.parentNode.insertBefore(hidden, cb);
                    }
                    hidden.name = 'options[' + index + '][is_active]';
                    cb.name = 'options[' + index + '][is_active]';
                }
            });
        });
        updateOptionFlagsVisibility();
    }

    function updateOptionFlagsVisibility() {
        const type = currentType();
        optionsRows.querySelectorAll('.option-row').forEach(function (row) {
            const exclusive = row.querySelector('.flag-exclusive');
            const other = row.querySelector('.flag-other');
            const na = row.querySelector('.flag-na');
            const showExclusive = type === 'multiple_choice';
            const showOther = ['single_choice', 'multiple_choice', 'dropdown'].includes(type);
            const showNa = ['single_choice', 'dropdown'].includes(type);
            exclusive?.classList.toggle('d-none', !showExclusive);
            other?.classList.toggle('d-none', !showOther);
            na?.classList.toggle('d-none', !showNa);
            if (!showExclusive) {
                const cb = row.querySelector('[data-field="is_exclusive"]');
                if (cb) cb.checked = false;
            }
            if (!showOther) {
                const cb = row.querySelector('[data-field="is_other"]');
                if (cb) cb.checked = false;
            }
            if (!showNa) {
                const cb = row.querySelector('[data-field="is_na"]');
                if (cb) cb.checked = false;
            }
        });
    }

    function addOption(data) {
        const node = optionTemplate.content.firstElementChild.cloneNode(true);
        const set = function (field, value) {
            const el = node.querySelector('[data-field="' + field + '"]');
            if (!el) return;
            if (el.type === 'checkbox') {
                el.checked = !!Number(value);
            } else {
                el.value = value == null ? '' : String(value);
            }
        };
        if (data) {
            set('id', data.id || '');
            set('code', data.code || '');
            set('label', data.label || '');
            set('is_exclusive', data.is_exclusive || 0);
            set('is_other', data.is_other || 0);
            set('is_na', data.is_na || 0);
            set('is_active', data.is_active == null ? 1 : data.is_active);
        }
        node.querySelector('[data-remove-option]').addEventListener('click', function () {
            node.remove();
            reindexOptions();
        });
        optionsRows.appendChild(node);
        reindexOptions();
    }

    function fillOptionSelect(select, options, selected) {
        select.innerHTML = '<option value="">Selecciona…</option>';
        (options || []).forEach(function (opt) {
            const o = document.createElement('option');
            o.value = String(opt.id);
            o.textContent = opt.label;
            if (String(selected) === String(opt.id)) o.selected = true;
            select.appendChild(o);
        });
    }

    function availableSources() {
        const qid = <?= $isEdit ? (int) $question['id'] : 'null' ?>;
        return sources.filter(function (s) {
            return qid === null || Number(s.id) !== Number(qid);
        });
    }

    function reindexConditions() {
        if (!conditionsRows) return;
        conditionsRows.querySelectorAll('.condition-row').forEach(function (row, index) {
            row.querySelectorAll('[data-cname]').forEach(function (el) {
                el.name = 'conditions[' + index + '][' + el.dataset.cname + ']';
            });
        });
    }

    function addCondition(data) {
        if (!conditionsRows) return;
        const list = availableSources();
        const row = document.createElement('div');
        row.className = 'condition-row border rounded p-2 bg-white';
        row.innerHTML =
            '<div class="row g-2 align-items-end">' +
            '<div class="col-md-5"><label class="form-label small mb-1">Pregunta origen</label>' +
            '<select class="form-select form-select-sm" data-cname="depends_on" data-depends required>' +
            '<option value="">Selecciona…</option>' +
            list.map(function (s) {
                const selected = data && String(data.depends_on) === String(s.id) ? ' selected' : '';
                return '<option value="' + s.id + '"' + selected + '>' + String(s.label).replace(/</g, '&lt;') + '</option>';
            }).join('') +
            '</select></div>' +
            '<div class="col-md-3"><label class="form-label small mb-1">Operador</label>' +
            '<select class="form-select form-select-sm" data-cname="operator">' +
            '<option value="selected"' + (!data || data.operator !== 'not_selected' ? ' selected' : '') + '>Seleccionó</option>' +
            '<option value="not_selected"' + (data && data.operator === 'not_selected' ? ' selected' : '') + '>No seleccionó</option>' +
            '</select></div>' +
            '<div class="col-md-3"><label class="form-label small mb-1">Opción</label>' +
            '<select class="form-select form-select-sm" data-cname="option_id" data-option required></select></div>' +
            '<div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger w-100" data-remove-condition title="Quitar">' +
            '<i class="bi bi-x-lg" aria-hidden="true"></i></button></div></div>';

        const depends = row.querySelector('[data-depends]');
        const option = row.querySelector('[data-option]');
        const sync = function () {
            const src = list.find(function (s) { return String(s.id) === String(depends.value); });
            fillOptionSelect(option, src ? src.options : [], option.dataset.pending || option.value);
            option.dataset.pending = '';
        };
        if (data && data.option_id) option.dataset.pending = String(data.option_id);
        depends.addEventListener('change', sync);
        row.querySelector('[data-remove-condition]').addEventListener('click', function () {
            row.remove();
            reindexConditions();
        });
        conditionsRows.appendChild(row);
        sync();
        reindexConditions();
    }

    function setPanelEnabled(panel, enabled) {
        if (!panel) return;
        panel.classList.toggle('d-none', !enabled);
        panel.querySelectorAll('input, select, textarea, button').forEach(function (el) {
            if (el.id === 'add-option' || el.id === 'add-condition') {
                el.disabled = !enabled;
                return;
            }
            el.disabled = !enabled;
            if (!enabled && el.hasAttribute('required')) {
                el.dataset.wasRequired = '1';
                el.removeAttribute('required');
            } else if (enabled && el.dataset.wasRequired === '1') {
                el.setAttribute('required', 'required');
            }
        });
    }

    function syncPanels() {
        const type = currentType();
        const isChoice = choiceTypes.includes(type);
        const isText = textTypes.includes(type);
        const isLikert = type === 'likert';
        const isCourse = type === 'course_section';

        setPanelEnabled(document.getElementById('panel-options'), isChoice);
        setPanelEnabled(document.getElementById('panel-text'), isText);
        setPanelEnabled(document.getElementById('panel-likert'), isLikert);
        document.getElementById('panel-course')?.classList.toggle('d-none', !isCourse);

        if (isCourse) {
            codeInput.value = 'course';
            codeInput.readOnly = true;
        } else if (codeInput.readOnly && codeInput.value === 'course') {
            codeInput.readOnly = false;
        }

        if (isChoice && optionsRows.children.length === 0) {
            if (type === 'yes_no') {
                addOption({ code: 'yes', label: 'Sí', is_active: 1 });
                addOption({ code: 'no', label: 'No', is_active: 1 });
            } else {
                addOption({ label: '', is_active: 1 });
                addOption({ label: '', is_active: 1 });
            }
        }
        updateOptionFlagsVisibility();
        updateReservedHint();
    }

    function updateReservedHint() {
        const show = reserved.includes(codeInput.value.trim()) && currentType() !== 'course_section';
        reservedHint?.classList.toggle('d-none', !show);
    }

    document.getElementById('add-option')?.addEventListener('click', function () {
        addOption({ is_active: 1 });
    });
    document.getElementById('add-condition')?.addEventListener('click', function () {
        addCondition(null);
    });
    typeSelect.addEventListener('change', syncPanels);
    codeInput.addEventListener('input', updateReservedHint);

    initialOptions.forEach(addOption);
    initialConditions.forEach(addCondition);
    syncPanels();
})();
</script>
<?php $this->stop(); ?>
