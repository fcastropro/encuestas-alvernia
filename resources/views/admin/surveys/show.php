<?php
/** @var \App\Core\View $this */
use App\Services\SurveyStatusService;

$this->layout('layouts/admin', ['title' => $title]);
$sid = (int) $survey['id'];
$transitionLabels = ['draft' => ['Volver a borrador', 'btn-outline-secondary', 'bi-pencil'], 'scheduled' => ['Programar', 'btn-outline-info', 'bi-calendar-event'], 'active' => ['Activar', 'btn-success', 'bi-play-circle'], 'closed' => ['Cerrar', 'btn-warning', 'bi-stop-circle'], 'archived' => ['Archivar', 'btn-outline-dark', 'bi-archive']];
$versionBadge = ['draft' => 'text-bg-secondary', 'published' => 'text-bg-success', 'retired' => 'text-bg-light border'];
$versionLabel = ['draft' => 'Borrador', 'published' => 'Publicada (vigente)', 'retired' => 'Retirada'];
?>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                    <div>
                        <span class="badge <?= e(SurveyStatusService::badgeClass($survey['status'])) ?> fs-6"><?= e(SurveyStatusService::label($survey['status'])) ?></span>
                        <span class="small ms-2 <?= $acceptance['accepting'] ? 'text-success' : 'text-muted' ?>">
                            <i class="bi <?= $acceptance['accepting'] ? 'bi-broadcast' : 'bi-pause-circle' ?>" aria-hidden="true"></i>
                            <?= $acceptance['accepting'] ? 'Recibiendo respuestas' : e($acceptance['reason']) ?>
                        </span>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <?php if (can('surveys.manage')): ?>
                            <a href="/admin/encuestas/<?= $sid ?>/editar" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil" aria-hidden="true"></i> Editar datos</a>
                        <?php endif; ?>
                        <a href="/admin/encuestas/<?= $sid ?>/vista-previa" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye" aria-hidden="true"></i> Vista previa</a>
                    </div>
                </div>
                <dl class="row small mb-0">
                    <dt class="col-sm-3">Enlace público</dt>
                    <dd class="col-sm-9"><code class="user-select-all"><?= e($publicUrl) ?></code> <button type="button" class="btn btn-link btn-sm p-0 ms-1" data-copy="<?= e($publicUrl) ?>"><i class="bi bi-clipboard" aria-hidden="true"></i> Copiar</button></dd>
                    <dt class="col-sm-3">Período</dt><dd class="col-sm-9"><?= e($period ?? 'Período vigente') ?></dd>
                    <dt class="col-sm-3">Inicio</dt><dd class="col-sm-9"><?= $survey['starts_at'] ? e(local_datetime($survey['starts_at'])) : 'Sin fecha (inicio manual)' ?></dd>
                    <dt class="col-sm-3">Cierre</dt><dd class="col-sm-9"><?= $survey['ends_at'] ? e(local_datetime($survey['ends_at'])) : 'Sin fecha (cierre manual)' ?></dd>
                    <dt class="col-sm-3">Serie</dt><dd class="col-sm-9"><?= e($survey['series_key'] ?? '—') ?></dd>
                    <dt class="col-sm-3">Respuestas</dt><dd class="col-sm-9"><?= (int) $responses ?></dd>
                    <?php if ($survey['description']): ?><dt class="col-sm-3">Descripción</dt><dd class="col-sm-9"><?= nl2br(e($survey['description'])) ?></dd><?php endif; ?>
                    <?php if ($survey['objective']): ?><dt class="col-sm-3">Objetivo</dt><dd class="col-sm-9"><?= nl2br(e($survey['objective'])) ?></dd><?php endif; ?>
                </dl>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Versiones</span>
                <?php if (can('surveys.publish') && !$hasDraft && $survey['current_version_id']): ?>
                    <form method="post" action="/admin/encuestas/<?= $sid ?>/versiones" data-confirm="Se creará una nueva versión en borrador copiando la versión vigente. Las respuestas existentes conservan su versión original.">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-outline-primary"><i class="bi bi-layers" aria-hidden="true"></i> Crear nueva versión</button>
                    </form>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Versión</th><th>Estado</th><th>Preguntas</th><th>Respuestas</th><th>Publicada</th><th class="text-end">Acciones</th></tr></thead>
                    <tbody>
                    <?php foreach ($versions as $ver): ?>
                        <tr>
                            <td class="fw-semibold">v<?= (int) $ver['version_number'] ?><?php if ($ver['notes']): ?><div class="small text-muted fw-normal"><?= e($ver['notes']) ?></div><?php endif; ?></td>
                            <td><span class="badge <?= e($versionBadge[$ver['status']]) ?>"><?= e($versionLabel[$ver['status']]) ?></span></td>
                            <td><?= (int) $ver['questions_count'] ?></td>
                            <td><?= (int) $ver['responses_count'] ?></td>
                            <td class="small"><?= $ver['published_at'] ? e(local_datetime($ver['published_at'])) : '—' ?></td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-outline-secondary" href="/admin/encuestas/<?= $sid ?>/preguntas?version=<?= (int) $ver['id'] ?>"><i class="bi bi-list-ol" aria-hidden="true"></i> Preguntas</a>
                                <a class="btn btn-sm btn-outline-secondary" href="/admin/encuestas/<?= $sid ?>/vista-previa?version=<?= (int) $ver['id'] ?>" target="_blank" rel="noopener"><i class="bi bi-eye" aria-hidden="true"></i></a>
                                <?php if ($ver['status'] === 'draft' && can('surveys.publish')): ?>
                                    <form method="post" action="/admin/encuestas/<?= $sid ?>/versiones/<?= (int) $ver['id'] ?>/publicar" class="d-inline" data-confirm="¿Publicar v<?= (int) $ver['version_number'] ?>? Las nuevas respuestas usarán esta versión y la versión anterior quedará retirada.">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-success"><i class="bi bi-upload" aria-hidden="true"></i> Publicar</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <?php if (can('surveys.publish') && $transitions !== []): ?>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-semibold">Cambiar estado</div>
                <div class="card-body d-grid gap-2">
                    <?php foreach ($transitions as $to): [$label, $class, $icon] = $transitionLabels[$to]; ?>
                        <form method="post" action="/admin/encuestas/<?= $sid ?>/estado" data-confirm="¿Cambiar el estado a «<?= e(SurveyStatusService::label($to)) ?>»?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="status" value="<?= e($to) ?>">
                            <button class="btn <?= e($class) ?> w-100"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i> <?= e($label) ?></button>
                        </form>
                    <?php endforeach; ?>
                    <p class="small text-muted mb-0">Programada: recibe respuestas desde la fecha de inicio. Cerrada: deja de recibir respuestas y conserva los resultados.</p>
                </div>
            </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Accesos rápidos</div>
            <div class="list-group list-group-flush">
                <a class="list-group-item list-group-item-action" href="/admin/encuestas/<?= $sid ?>/preguntas"><i class="bi bi-list-ol me-2" aria-hidden="true"></i>Secciones y preguntas</a>
                <?php if (can('qr.manage')): ?><a class="list-group-item list-group-item-action" href="/admin/encuestas/<?= $sid ?>/qr"><i class="bi bi-qr-code me-2" aria-hidden="true"></i>Código QR y afiche</a><?php endif; ?>
                <?php if (can('responses.view')): ?><a class="list-group-item list-group-item-action" href="/admin/respuestas?survey_id=<?= $sid ?>"><i class="bi bi-inbox me-2" aria-hidden="true"></i>Respuestas</a><?php endif; ?>
                <?php if (can('statistics.view')): ?><a class="list-group-item list-group-item-action" href="/admin/estadisticas?survey_id=<?= $sid ?>"><i class="bi bi-bar-chart-line me-2" aria-hidden="true"></i>Estadísticas</a><?php endif; ?>
                <?php if (can('reports.export')): ?><a class="list-group-item list-group-item-action" href="/admin/reportes?survey_id=<?= $sid ?>"><i class="bi bi-file-earmark-arrow-down me-2" aria-hidden="true"></i>Reportes</a><?php endif; ?>
            </div>
        </div>

        <?php if (can('surveys.manage')): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body d-grid gap-2">
                    <form method="post" action="/admin/encuestas/<?= $sid ?>/duplicar" data-confirm="Se creará una copia en borrador con la misma estructura (sin respuestas).">
                        <?= csrf_field() ?>
                        <button class="btn btn-outline-primary w-100"><i class="bi bi-files" aria-hidden="true"></i> Duplicar encuesta</button>
                    </form>
                    <?php if ((int) $responses === 0 && in_array($survey['status'], ['draft', 'archived'], true)): ?>
                        <form method="post" action="/admin/encuestas/<?= $sid ?>" data-confirm="¿Eliminar esta encuesta? Esta acción la retira del sistema.">
                            <?= csrf_field() ?><?= method_field('DELETE') ?>
                            <button class="btn btn-outline-danger w-100"><i class="bi bi-trash" aria-hidden="true"></i> Eliminar</button>
                        </form>
                    <?php else: ?>
                        <p class="small text-muted mb-0">Las encuestas con respuestas no se eliminan: ciérralas o archívalas para conservar el histórico.</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
