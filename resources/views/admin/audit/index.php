<?php
/** @var \App\Core\View $this */
$this->layout('layouts/admin', ['title' => $title]);
$queryBase = array_filter($filters, static fn ($v) => $v !== null && $v !== '');
?>
<form method="get" class="card border-0 shadow-sm mb-3">
    <div class="card-body p-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1" for="accion">Acción</label>
                <select class="form-select form-select-sm" id="accion" name="accion">
                    <option value="">Todas</option>
                    <?php foreach ($actions as $action): ?>
                        <option value="<?= e($action) ?>"<?= $filters['accion'] === $action ? ' selected' : '' ?>><?= e($action) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1" for="usuario">Usuario</label>
                <input class="form-control form-control-sm" id="usuario" name="usuario" maxlength="50" value="<?= e($filters['usuario']) ?>" placeholder="Nombre de usuario">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="desde">Desde</label>
                <input type="date" class="form-control form-control-sm" id="desde" name="desde" value="<?= e($filters['desde']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="hasta">Hasta</label>
                <input type="date" class="form-control form-control-sm" id="hasta" name="hasta" value="<?= e($filters['hasta']) ?>">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1">Filtrar</button>
                <a href="/admin/auditoria" class="btn btn-sm btn-outline-secondary">Limpiar</a>
            </div>
        </div>
    </div>
</form>

<p class="small text-muted"><?= (int) $total ?> registro(s) · página <?= (int) $page ?> de <?= (int) $pages ?></p>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Fecha</th>
                    <th scope="col">Usuario</th>
                    <th scope="col">Acción</th>
                    <th scope="col">Descripción</th>
                    <th scope="col">Entidad</th>
                    <th scope="col">IP</th>
                    <th scope="col">Metadatos</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($rows === []): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No hay registros para los filtros seleccionados.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td class="small text-nowrap"><?= e(local_datetime($row['created_at'])) ?></td>
                    <td><?= $row['username'] ? '<code>' . e($row['username']) . '</code>' : '<span class="text-muted">—</span>' ?></td>
                    <td><span class="badge text-bg-light border"><?= e($row['action']) ?></span></td>
                    <td class="small"><?= e($row['description'] ?? '') ?></td>
                    <td class="small">
                        <?php if ($row['entity_type']): ?>
                            <?= e($row['entity_type']) ?><?= $row['entity_id'] !== null && $row['entity_id'] !== '' ? ' #' . e((string) $row['entity_id']) : '' ?>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                    <td class="small"><?= e($row['ip_address'] ?? '—') ?></td>
                    <td class="small">
                        <?php if (!empty($row['metadata_display'])): ?>
                            <code class="user-select-all"><?= e(json_encode($row['metadata_display'], JSON_UNESCAPED_UNICODE)) ?></code>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($pages > 1): ?>
    <nav class="mt-3" aria-label="Paginación de auditoría">
        <ul class="pagination pagination-sm mb-0">
            <?php for ($p = 1; $p <= $pages; $p++): ?>
                <?php
                $q = $queryBase;
                if ($p > 1) {
                    $q['page'] = $p;
                }
                $href = '/admin/auditoria' . ($q !== [] ? '?' . http_build_query($q) : '');
                ?>
                <li class="page-item<?= $p === $page ? ' active' : '' ?>">
                    <a class="page-link" href="<?= e($href) ?>"<?= $p === $page ? ' aria-current="page"' : '' ?>><?= $p ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>
