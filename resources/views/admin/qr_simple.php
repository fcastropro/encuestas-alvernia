<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);
?>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 text-center">
                <h2 class="h5 mb-1"><?= e($survey['title']) ?></h2>
                <p class="text-muted small mb-4">Escanee el código para abrir la encuesta pública.</p>
                <img src="<?= e($previewSrc) ?>" alt="Código QR de la encuesta" class="img-fluid mb-4" style="max-width: 280px;">
                <div class="input-group mb-3">
                    <input type="text" class="form-control" id="public-url" value="<?= e($publicUrl) ?>" readonly aria-label="URL pública">
                    <button type="button" class="btn btn-outline-primary" id="copy-url"><i class="bi bi-clipboard" aria-hidden="true"></i> Copiar</button>
                </div>
                <a class="btn btn-primary" href="/admin/qr.png"><i class="bi bi-download" aria-hidden="true"></i> Descargar PNG</a>
            </div>
        </div>
    </div>
</div>
<?php $this->start('scripts'); ?>
<script nonce="<?= e(csp_nonce()) ?>">
document.getElementById('copy-url')?.addEventListener('click', async function () {
    const input = document.getElementById('public-url');
    try {
        await navigator.clipboard.writeText(input.value);
        this.innerHTML = '<i class="bi bi-check2" aria-hidden="true"></i> Copiado';
    } catch (e) {
        input.select();
        document.execCommand('copy');
    }
});
</script>
<?php $this->stop(); ?>
