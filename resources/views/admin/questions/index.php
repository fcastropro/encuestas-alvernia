<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);

$sid = (int) $survey['id'];
$vid = (int) $version['id'];
$sections = $structure['sections'] ?? [];
$versionBadge = ['draft' => 'text-bg-secondary', 'published' => 'text-bg-success', 'retired' => 'text-bg-light border'];
$versionLabel = ['draft' => 'Borrador', 'published' => 'Publicada (vigente)', 'retired' => 'Retirada'];
$vStatus = (string) $version['status'];
$invalid = static fn (string $key): string => field_error($key) ? ' is-invalid' : '';
$err = static fn (string $key): string => ($m = field_error($key)) ? '<div class="invalid-feedback d-block">' . e($m) . '</div>' : '';
$draftVersion = null;
foreach ($versionsList as $ver) {
    if ($ver['status'] === 'draft') {
        $draftVersion = $ver;
        break;
    }
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
    <div>
        <nav aria-label="Miga de pan" class="mb-1">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="/admin/encuestas">Encuestas</a></li>
                <li class="breadcrumb-item"><a href="/admin/encuestas/<?= $sid ?>"><?= e($survey['title']) ?></a></li>
                <li class="breadcrumb-item active" aria-current="page">Secciones y preguntas</li>
            </ol>
        </nav>
        <h2 class="h4 mb-1"><?= e($survey['title']) ?></h2>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge <?= e($versionBadge[$vStatus] ?? 'text-bg-light') ?>">
                v<?= (int) $version['version_number'] ?> · <?= e($versionLabel[$vStatus] ?? $vStatus) ?>
            </span>
            <?php if ($versionResponses > 0): ?>
                <span class="small text-muted"><?= (int) $versionResponses ?> respuesta(s) en esta versión</span>
            <?php endif; ?>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="/admin/encuestas/<?= $sid ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver a la encuesta
        </a>
        <a href="/admin/encuestas/<?= $sid ?>/vista-previa?version=<?= $vid ?>" class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener">
            <i class="bi bi-eye" aria-hidden="true"></i> Vista previa
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-3">
        <form method="get" action="/admin/encuestas/<?= $sid ?>/preguntas" class="row g-2 align-items-end">
            <div class="col-md-6 col-lg-4">
                <label class="form-label small mb-1" for="version">Versión a administrar</label>
                <select class="form-select" id="version" name="version" data-autosubmit>
                    <?php foreach ($versionsList as $ver): ?>
                        <option value="<?= (int) $ver['id'] ?>"<?= (int) $ver['id'] === $vid ? ' selected' : '' ?>>
                            v<?= (int) $ver['version_number'] ?> —
                            <?= e($versionLabel[$ver['status']] ?? $ver['status']) ?>
                            (<?= (int) $ver['questions_count'] ?> preguntas)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-secondary">Cambiar</button>
            </div>
        </form>
    </div>
</div>

<?php if ($editable): ?>
    <?php if ($vStatus === 'draft'): ?>
        <div class="alert alert-info small d-flex gap-2 align-items-start" role="status">
            <i class="bi bi-pencil-square mt-1" aria-hidden="true"></i>
            <div>
                Estás editando una <strong>versión en borrador</strong>. Los cambios no afectan las respuestas ya recibidas.
                Cuando la estructura esté lista, publícala desde el detalle de la encuesta.
            </div>
        </div>
    <?php elseif ($vStatus === 'published'): ?>
        <div class="alert alert-warning small d-flex gap-2 align-items-start" role="status">
            <i class="bi bi-exclamation-triangle mt-1" aria-hidden="true"></i>
            <div>
                Esta versión está <strong>publicada</strong> y aún no tiene respuestas, por eso puedes corregirla.
                Tras la primera respuesta quedará bloqueada; para cambios posteriores crea una nueva versión.
            </div>
        </div>
    <?php endif; ?>
<?php else: ?>
    <div class="alert alert-secondary small d-flex gap-2 align-items-start" role="status">
        <i class="bi bi-lock mt-1" aria-hidden="true"></i>
        <div>
            <div class="fw-semibold mb-1">Solo lectura</div>
            <p class="mb-2"><?= e($lockReason ?? 'Esta versión no se puede modificar.') ?></p>
            <?php if ($draftVersion && (int) $draftVersion['id'] !== $vid): ?>
                <a class="btn btn-sm btn-primary" href="/admin/encuestas/<?= $sid ?>/preguntas?version=<?= (int) $draftVersion['id'] ?>">
                    Ir al borrador v<?= (int) $draftVersion['version_number'] ?>
                </a>
            <?php elseif (!$hasDraft && can('surveys.publish') && $vStatus === 'published'): ?>
                <form method="post" action="/admin/encuestas/<?= $sid ?>/versiones" class="d-inline"
                      data-confirm="Se creará una nueva versión en borrador copiando la estructura vigente.">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="bi bi-layers" aria-hidden="true"></i> Crear nueva versión
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?= $err('section') ?>
<?= $err('question') ?>
<?= $err('conditions') ?>

<?php if ($editable): ?>
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">Nueva sección</div>
    <div class="card-body">
        <form method="post" action="/admin/encuestas/<?= $sid ?>/secciones" class="row g-3" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="version_id" value="<?= $vid ?>">
            <div class="col-md-5">
                <label class="form-label" for="new-section-title">Título <span class="text-danger">*</span></label>
                <input class="form-control<?= $invalid('title') ?>" id="new-section-title" name="title" maxlength="200" required value="<?= e(old('title')) ?>">
                <?= $err('title') ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="new-section-category">Categoría de métricas</label>
                <select class="form-select<?= $invalid('category_key') ?>" id="new-section-category" name="category_key">
                    <option value="">Sin categoría</option>
                    <?php foreach ($categories as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= (string) old('category_key') === (string) $key ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $err('category_key') ?>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <div class="form-check form-switch mb-2">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="new-section-active" name="is_active" value="1"
                        <?= (string) old('is_active', '1') === '1' ? ' checked' : '' ?>>
                    <label class="form-check-label" for="new-section-active">Sección activa</label>
                </div>
            </div>
            <div class="col-12">
                <label class="form-label" for="new-section-description">Descripción</label>
                <textarea class="form-control<?= $invalid('description') ?>" id="new-section-description" name="description" rows="2" maxlength="2000"><?= e(old('description')) ?></textarea>
                <?= $err('description') ?>
            </div>
            <?php if ($sources !== []): ?>
                <div class="col-12">
                    <details>
                        <summary class="small text-primary" style="cursor:pointer">Condiciones de visualización (opcional)</summary>
                        <p class="form-text mb-2">La sección solo se mostrará si se cumplen estas condiciones. Debe depender de preguntas de una sección anterior.</p>
                        <div class="conditions-editor" data-sources="<?= e(json_encode($sources, JSON_UNESCAPED_UNICODE)) ?>">
                            <div class="conditions-rows d-grid gap-2"></div>
                            <button type="button" class="btn btn-sm btn-outline-secondary mt-2" data-add-condition>
                                <i class="bi bi-plus-lg" aria-hidden="true"></i> Añadir condición
                            </button>
                        </div>
                    </details>
                </div>
            <?php endif; ?>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Crear sección
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($sections === []): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center text-muted py-5">
            <i class="bi bi-layout-text-sidebar-reverse fs-1 d-block mb-2" aria-hidden="true"></i>
            <p class="mb-0">Todavía no hay secciones en esta versión.<?= $editable ? ' Crea la primera arriba.' : '' ?></p>
        </div>
    </div>
<?php endif; ?>

<?php foreach ($sections as $sIndex => $section): ?>
    <?php
    $sectionId = (int) $section['id'];
    $questions = $section['questions'] ?? [];
    $sectionActive = (int) $section['is_active'] === 1;
    $categoryLabel = $section['category_key'] !== null && isset($categories[$section['category_key']])
        ? $categories[$section['category_key']]
        : null;
    ?>
    <div class="card border-0 shadow-sm mb-3 builder-section" id="seccion-<?= $sectionId ?>">
        <div class="card-header bg-white">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div class="min-w-0">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h3 class="h6 mb-0"><?= e($section['title']) ?></h3>
                        <?php if (!$sectionActive): ?>
                            <span class="badge text-bg-secondary">Inactiva</span>
                        <?php endif; ?>
                        <?php if ($categoryLabel): ?>
                            <span class="badge text-bg-light border"><?= e($categoryLabel) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($section['description']): ?>
                        <p class="small text-muted mb-0"><?= e($section['description']) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($section['conditions'])): ?>
                        <ul class="small text-muted mb-0 mt-1 ps-3">
                            <?php foreach ($section['conditions'] as $cond): ?>
                                <li>
                                    Visible si
                                    «<?= e(trim(($cond['depends_number'] ? $cond['depends_number'] . '. ' : '') . $cond['depends_text'])) ?>»
                                    <?= $cond['operator'] === 'not_selected' ? 'no tiene seleccionada' : 'tiene seleccionada' ?>
                                    «<?= e($cond['option_label']) ?>»
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                <?php if ($editable): ?>
                    <div class="d-flex flex-wrap gap-1">
                        <form method="post" action="/admin/secciones/<?= $sectionId ?>/mover" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="direction" value="up">
                            <button type="submit" class="btn btn-sm btn-outline-secondary" title="Subir sección"<?= $sIndex === 0 ? ' disabled' : '' ?>>
                                <i class="bi bi-arrow-up" aria-hidden="true"></i><span class="visually-hidden">Subir</span>
                            </button>
                        </form>
                        <form method="post" action="/admin/secciones/<?= $sectionId ?>/mover" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="direction" value="down">
                            <button type="submit" class="btn btn-sm btn-outline-secondary" title="Bajar sección"<?= $sIndex === count($sections) - 1 ? ' disabled' : '' ?>>
                                <i class="bi bi-arrow-down" aria-hidden="true"></i><span class="visually-hidden">Bajar</span>
                            </button>
                        </form>
                        <a class="btn btn-sm btn-outline-primary" href="/admin/secciones/<?= $sectionId ?>/preguntas/crear">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i> Pregunta
                        </a>
                        <form method="post" action="/admin/secciones/<?= $sectionId ?>" class="d-inline"
                              data-confirm="¿Eliminar la sección «<?= e($section['title']) ?>» y todas sus preguntas?">
                            <?= csrf_field() ?><?= method_field('DELETE') ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar sección">
                                <i class="bi bi-trash" aria-hidden="true"></i><span class="visually-hidden">Eliminar</span>
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($editable): ?>
            <div class="border-bottom px-3 py-2 bg-light-subtle">
                <details>
                    <summary class="small fw-semibold text-primary" style="cursor:pointer">Editar sección</summary>
                    <form method="post" action="/admin/secciones/<?= $sectionId ?>" class="row g-3 mt-1 mb-2" novalidate>
                        <?= csrf_field() ?><?= method_field('PUT') ?>
                        <div class="col-md-5">
                            <label class="form-label" for="section-title-<?= $sectionId ?>">Título</label>
                            <input class="form-control" id="section-title-<?= $sectionId ?>" name="title" maxlength="200" required value="<?= e($section['title']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="section-category-<?= $sectionId ?>">Categoría</label>
                            <select class="form-select" id="section-category-<?= $sectionId ?>" name="category_key">
                                <option value="">Sin categoría</option>
                                <?php foreach ($categories as $key => $label): ?>
                                    <option value="<?= e($key) ?>"<?= (string) $section['category_key'] === (string) $key ? ' selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <div class="form-check form-switch mb-2">
                                <input type="hidden" name="is_active" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="section-active-<?= $sectionId ?>" name="is_active" value="1"
                                    <?= $sectionActive ? ' checked' : '' ?>>
                                <label class="form-check-label" for="section-active-<?= $sectionId ?>">Activa</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="section-description-<?= $sectionId ?>">Descripción</label>
                            <textarea class="form-control" id="section-description-<?= $sectionId ?>" name="description" rows="2" maxlength="2000"><?= e((string) $section['description']) ?></textarea>
                        </div>
                        <?php if ($sources !== []): ?>
                            <div class="col-12">
                                <label class="form-label">Condiciones de visualización</label>
                                <div class="conditions-editor" data-sources="<?= e(json_encode($sources, JSON_UNESCAPED_UNICODE)) ?>"
                                     data-initial="<?= e(json_encode(array_map(static fn ($c) => [
                                         'depends_on' => $c['depends_on'],
                                         'option_id' => $c['option_id'],
                                         'operator' => $c['operator'],
                                     ], $section['conditions'] ?? []), JSON_UNESCAPED_UNICODE)) ?>">
                                    <div class="conditions-rows d-grid gap-2"></div>
                                    <button type="button" class="btn btn-sm btn-outline-secondary mt-2" data-add-condition>
                                        <i class="bi bi-plus-lg" aria-hidden="true"></i> Añadir condición
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>
                        <div class="col-12">
                            <button type="submit" class="btn btn-sm btn-primary">Guardar sección</button>
                        </div>
                    </form>
                </details>
            </div>
        <?php endif; ?>

        <div class="list-group list-group-flush">
            <?php if ($questions === []): ?>
                <div class="list-group-item text-muted small py-4 text-center">
                    Sin preguntas en esta sección.
                    <?php if ($editable): ?>
                        <a href="/admin/secciones/<?= $sectionId ?>/preguntas/crear">Crear la primera</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php foreach ($questions as $qIndex => $q): ?>
                <?php
                $qid = (int) $q['id'];
                $qActive = (int) $q['is_active'] === 1;
                $typeLabel = $types[$q['type']] ?? $q['type'];
                ?>
                <div class="list-group-item<?= $qActive ? '' : ' bg-light' ?>" id="pregunta-<?= $qid ?>">
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <div class="min-w-0 flex-grow-1">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <?php if ($q['number_label']): ?>
                                    <span class="fw-semibold text-primary"><?= e($q['number_label']) ?>.</span>
                                <?php endif; ?>
                                <span class="fw-semibold"><?= e($q['text']) ?></span>
                                <?php if (!$qActive): ?>
                                    <span class="badge text-bg-secondary">Desactivada</span>
                                <?php endif; ?>
                                <?php if ((int) $q['is_required'] === 1): ?>
                                    <span class="badge text-bg-light border">Obligatoria</span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-muted d-flex flex-wrap gap-2">
                                <span class="badge-code badge text-bg-light border"><?= e($q['code']) ?></span>
                                <span><?= e($typeLabel) ?></span>
                                <?php if (!empty($q['options'])): ?>
                                    <span><?= count($q['options']) ?> opción(es)</span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($q['conditions'])): ?>
                                <ul class="small text-muted mb-0 mt-1 ps-3">
                                    <?php foreach ($q['conditions'] as $cond): ?>
                                        <li>
                                            Visible si
                                            «<?= e(trim(($cond['depends_number'] ? $cond['depends_number'] . '. ' : '') . $cond['depends_text'])) ?>»
                                            <?= $cond['operator'] === 'not_selected' ? 'no tiene seleccionada' : 'tiene seleccionada' ?>
                                            «<?= e($cond['option_label']) ?>»
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                        <?php if ($editable): ?>
                            <div class="d-flex flex-wrap gap-1 align-items-start">
                                <form method="post" action="/admin/preguntas/<?= $qid ?>/mover" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="direction" value="up">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="Subir"<?= $qIndex === 0 ? ' disabled' : '' ?>>
                                        <i class="bi bi-arrow-up" aria-hidden="true"></i><span class="visually-hidden">Subir</span>
                                    </button>
                                </form>
                                <form method="post" action="/admin/preguntas/<?= $qid ?>/mover" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="direction" value="down">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="Bajar"<?= $qIndex === count($questions) - 1 ? ' disabled' : '' ?>>
                                        <i class="bi bi-arrow-down" aria-hidden="true"></i><span class="visually-hidden">Bajar</span>
                                    </button>
                                </form>
                                <a class="btn btn-sm btn-outline-primary" href="/admin/preguntas/<?= $qid ?>/editar" title="Editar">
                                    <i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Editar</span>
                                </a>
                                <form method="post" action="/admin/preguntas/<?= $qid ?>/estado" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="<?= $qActive ? 'Desactivar' : 'Activar' ?>">
                                        <i class="bi <?= $qActive ? 'bi-toggle-on' : 'bi-toggle-off' ?>" aria-hidden="true"></i>
                                        <span class="visually-hidden"><?= $qActive ? 'Desactivar' : 'Activar' ?></span>
                                    </button>
                                </form>
                                <form method="post" action="/admin/preguntas/<?= $qid ?>" class="d-inline"
                                      data-confirm="¿Eliminar la pregunta «<?= e(mb_strimwidth($q['text'], 0, 80, '…')) ?>»?">
                                    <?= csrf_field() ?><?= method_field('DELETE') ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar">
                                        <i class="bi bi-trash" aria-hidden="true"></i><span class="visually-hidden">Eliminar</span>
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endforeach; ?>

<?php $this->start('scripts'); ?>
<script nonce="<?= e(csp_nonce()) ?>">
(function () {
    'use strict';

    function fillOptions(select, options, selected) {
        select.innerHTML = '<option value="">Selecciona una opción…</option>';
        (options || []).forEach(function (opt) {
            const o = document.createElement('option');
            o.value = String(opt.id);
            o.textContent = opt.label;
            if (String(selected) === String(opt.id)) o.selected = true;
            select.appendChild(o);
        });
    }

    function bindConditionRow(row, sources) {
        const depends = row.querySelector('[data-depends]');
        const option = row.querySelector('[data-option]');
        const sync = function () {
            const src = sources.find(function (s) { return String(s.id) === String(depends.value); });
            fillOptions(option, src ? src.options : [], option.dataset.pending || option.value);
            option.dataset.pending = '';
        };
        depends.addEventListener('change', sync);
        sync();
        row.querySelector('[data-remove-condition]')?.addEventListener('click', function () {
            row.remove();
        });
    }

    function addConditionRow(editor, data) {
        const sources = JSON.parse(editor.dataset.sources || '[]');
        const index = editor.querySelectorAll('.condition-row').length;
        const row = document.createElement('div');
        row.className = 'condition-row border rounded p-2 bg-white';
        row.innerHTML =
            '<div class="row g-2 align-items-end">' +
            '<div class="col-md-5"><label class="form-label small mb-1">Pregunta</label>' +
            '<select class="form-select form-select-sm" name="conditions[' + index + '][depends_on]" data-depends required>' +
            '<option value="">Selecciona…</option>' +
            sources.map(function (s) {
                return '<option value="' + s.id + '"' + (data && String(data.depends_on) === String(s.id) ? ' selected' : '') + '>' +
                    s.label.replace(/</g, '&lt;') + '</option>';
            }).join('') +
            '</select></div>' +
            '<div class="col-md-3"><label class="form-label small mb-1">Operador</label>' +
            '<select class="form-select form-select-sm" name="conditions[' + index + '][operator]">' +
            '<option value="selected"' + (!data || data.operator !== 'not_selected' ? ' selected' : '') + '>Seleccionó</option>' +
            '<option value="not_selected"' + (data && data.operator === 'not_selected' ? ' selected' : '') + '>No seleccionó</option>' +
            '</select></div>' +
            '<div class="col-md-3"><label class="form-label small mb-1">Opción</label>' +
            '<select class="form-select form-select-sm" name="conditions[' + index + '][option_id]" data-option required></select></div>' +
            '<div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger w-100" data-remove-condition title="Quitar">' +
            '<i class="bi bi-x-lg" aria-hidden="true"></i></button></div></div>';
        const optionSelect = row.querySelector('[data-option]');
        if (data && data.option_id) optionSelect.dataset.pending = String(data.option_id);
        editor.querySelector('.conditions-rows').appendChild(row);
        bindConditionRow(row, sources);
        reindexConditions(editor);
    }

    function reindexConditions(editor) {
        editor.querySelectorAll('.condition-row').forEach(function (row, index) {
            row.querySelectorAll('[name^="conditions["]').forEach(function (el) {
                el.name = el.name.replace(/conditions\[\d+]/, 'conditions[' + index + ']');
            });
        });
    }

    document.querySelectorAll('.conditions-editor').forEach(function (editor) {
        const initial = JSON.parse(editor.dataset.initial || '[]');
        initial.forEach(function (row) { addConditionRow(editor, row); });
        editor.querySelector('[data-add-condition]')?.addEventListener('click', function () {
            addConditionRow(editor, null);
        });
    });
})();
</script>
<?php $this->stop(); ?>
