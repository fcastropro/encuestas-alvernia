<?php
/** Variables CSS institucionales configurables desde Administración > Configuración. */
$color = static function (string $key, string $fallback): string {
    $value = (string) setting($key, $fallback);
    return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : $fallback;
};
?>
<style nonce="<?= e(csp_nonce()) ?>">
    :root {
        --alv-primary: <?= $color('color_primary', '#0b2545') ?>;
        --alv-secondary: <?= $color('color_secondary', '#13315c') ?>;
        --alv-accent: <?= $color('color_accent', '#8da9c4') ?>;
        --alv-bg: <?= $color('color_background', '#f3f5f8') ?>;
    }
</style>
