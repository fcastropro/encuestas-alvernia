<?php
/** @var \App\Core\View $this */
use App\Services\SurveyStatusService;

$this->layout('layouts/admin', ['title' => $title]);
$sid = (int) $survey['id'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <div>
        <a href="/admin/qr" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left" aria-hidden="true"></i> Volver</a>
        <span class="badge <?= e(SurveyStatusService::badgeClass($survey['status'])) ?> ms-2"><?= e(SurveyStatusService::label($survey['status'])) ?></span>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-primary" href="<?= e($pngUrl) ?>"><i class="bi bi-filetype-png" aria-hidden="true"></i> Descargar PNG</a>
        <a class="btn btn-outline-primary" href="<?= e($svgUrl) ?>"><i class="bi bi-filetype-svg" aria-hidden="true"></i> Descargar SVG</a>
        <a class="btn btn-outline-secondary" href="<?= e($posterUrl) ?>" target="_blank" rel="noopener"><i class="bi bi-printer" aria-hidden="true"></i> Imprimir afiche</a>
        <a class="btn btn-outline-danger" href="<?= e($posterPdfUrl) ?>"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Afiche PDF</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Vista previa del código QR</div>
            <div class="card-body text-center">
                <img src="<?= e($previewSrc) ?>" alt="Código QR de <?= e($survey['title']) ?>" class="img-fluid" style="max-width: 280px;" width="280" height="280">
                <p class="small text-muted mt-3 mb-0">Escanea este código para abrir la encuesta pública.</p>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Enlace público</div>
            <div class="card-body">
                <p class="fw-semibold mb-2"><?= e($survey['title']) ?></p>
                <div class="input-group">
                    <input type="text" class="form-control font-monospace" id="qr-public-url" value="<?= e($publicUrl) ?>" readonly aria-label="URL pública de la encuesta">
                    <button type="button" class="btn btn-outline-secondary" data-copy="<?= e($publicUrl) ?>" data-copy-target="#qr-public-url">
                        <i class="bi bi-clipboard" aria-hidden="true"></i> Copiar
                    </button>
                </div>
                <p class="small text-muted mt-3 mb-0">Usa este enlace en comunicaciones digitales o imprime el afiche con el código QR para carteleras y puntos de servicio.</p>
            </div>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Consejos de impresión</div>
            <div class="card-body small">
                <ul class="mb-0">
                    <li>El afiche está optimizado para hoja A4 en orientación vertical.</li>
                    <li>Descarga PNG para imágenes de alta resolución; SVG para impresión vectorial.</li>
                    <li>Coloca el QR a una altura cómoda para escanear con el celular.</li>
                    <li>Verifica que el enlace público abra la encuesta antes de imprimir en cantidad.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
