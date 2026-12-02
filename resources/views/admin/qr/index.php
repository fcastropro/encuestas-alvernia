<?php
/** @var \App\Core\View $this */
use App\Services\SurveyStatusService;

$this->layout('layouts/admin', ['title' => $title]);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="text-muted mb-0 small">Genera códigos QR y afiches imprimibles para las encuestas vigentes.</p>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Encuesta</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Enlace público</th>
                    <th scope="col" class="text-end">Respuestas</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($surveys === []): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No hay encuestas vigentes.</td></tr>
            <?php endif; ?>
            <?php foreach ($surveys as $s): ?>
                <?php $sid = (int) $s['id']; ?>
                <tr>
                    <td>
                        <a href="/admin/encuestas/<?= $sid ?>/qr" class="fw-semibold text-decoration-none"><?= e($s['title']) ?></a>
                        <div class="small text-muted">/encuesta/<?= e($s['slug']) ?></div>
                    </td>
                    <td><span class="badge <?= e(SurveyStatusService::badgeClass($s['status'])) ?>"><?= e(SurveyStatusService::label($s['status'])) ?></span></td>
                    <td class="small"><code class="user-select-all"><?= e(public_url('/encuesta/' . $s['slug'])) ?></code></td>
                    <td class="text-end"><?= (int) $s['responses_count'] ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="/admin/encuestas/<?= $sid ?>/qr" title="Ver QR"><i class="bi bi-qr-code" aria-hidden="true"></i><span class="visually-hidden">Ver QR</span></a>
                        <a class="btn btn-sm btn-outline-secondary" href="/admin/encuestas/<?= $sid ?>/afiche" target="_blank" rel="noopener" title="Afiche"><i class="bi bi-printer" aria-hidden="true"></i><span class="visually-hidden">Afiche</span></a>
                        <a class="btn btn-sm btn-outline-secondary" href="/admin/encuestas/<?= $sid ?>/qr.png" title="Descargar PNG"><i class="bi bi-download" aria-hidden="true"></i><span class="visually-hidden">PNG</span></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
