<?php
/**
 * Vista opcional de afiche vía plantilla. El controlador usa PosterService::renderHtml()
 * para servir el HTML imprimible completo (incluye estilos y QR embebido).
 * @var \App\Core\View $this
 */
echo $html ?? '';
