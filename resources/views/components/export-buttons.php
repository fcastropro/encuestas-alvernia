<?php
/** Botones de exportación que conservan los filtros aplicados. @var array<string, mixed> $filters */
if (!can('reports.export')) {
    return;
}
$hidden = '';
foreach ($filters as $key => $value) {
    if ($value !== null && $value !== '') {
        $hidden .= '<input type="hidden" name="' . e($key) . '" value="' . e($value) . '">';
    }
}
?>
<div class="d-flex gap-2 flex-wrap no-print">
    <form method="post" action="/admin/reportes/pdf" data-download="1">
        <?= csrf_field() ?><?= $hidden ?>
        <button type="submit" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Exportar PDF</button>
    </form>
    <form method="post" action="/admin/reportes/excel" data-download="1">
        <?= csrf_field() ?><?= $hidden ?>
        <button type="submit" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel" aria-hidden="true"></i> Exportar Excel</button>
    </form>
</div>
