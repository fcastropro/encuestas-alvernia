<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Genera imágenes PNG de gráficos simples con GD para embeber en reportes PDF (sin JavaScript).
 */
final class ReportChartRenderer
{
    /** @var list<string> */
    private const COLORS = [
        '#0b2545', '#13315c', '#1b3a4b', '#8da9c4', '#5c7a99',
        '#2a9d8f', '#e9c46a', '#f4a261', '#e76f51', '#6d597a',
        '#355070', '#6d6875', '#b56576', '#e56b6f', '#eaac8b',
    ];

    /**
     * @param array<int, array{label: string, value: float|int, color?: string}> $slices
     */
    public function pie(array $slices, int $width = 420, int $height = 320, bool $doughnut = false): string
    {
        $slices = array_values(array_filter($slices, static fn ($s) => (float) ($s['value'] ?? 0) > 0));
        $img = $this->canvas($width, $height);
        $bg = imagecolorallocate($img, 255, 255, 255);
        imagefilledrectangle($img, 0, 0, $width - 1, $height - 1, $bg);

        if ($slices === []) {
            $this->drawEmpty($img, $width, $height, 'Sin datos');
            return $this->png($img);
        }

        $total = array_sum(array_map(static fn ($s) => (float) $s['value'], $slices));
        $cx = (int) ($width * 0.38);
        $cy = (int) ($height / 2);
        $radius = (int) min($cx - 20, $cy - 20);
        $start = -90.0;

        foreach ($slices as $i => $slice) {
            $pct = ((float) $slice['value'] / $total) * 360.0;
            $end = $start + $pct;
            $color = $this->allocate($img, $slice['color'] ?? self::COLORS[$i % count(self::COLORS)]);
            if ($pct >= 0.5) {
                imagefilledarc($img, $cx, $cy, $radius * 2, $radius * 2, (int) round($start), (int) round($end), $color, IMG_ARC_PIE);
            }
            $start = $end;
        }

        if ($doughnut) {
            $hole = (int) ($radius * 0.55);
            $white = imagecolorallocate($img, 255, 255, 255);
            imagefilledellipse($img, $cx, $cy, $hole * 2, $hole * 2, $white);
        }

        $legendX = (int) ($width * 0.68);
        $legendY = 24;
        $black = imagecolorallocate($img, 40, 50, 60);
        foreach ($slices as $i => $slice) {
            $color = $this->allocate($img, $slice['color'] ?? self::COLORS[$i % count(self::COLORS)]);
            imagefilledrectangle($img, $legendX, $legendY, $legendX + 12, $legendY + 12, $color);
            $label = $this->truncate((string) $slice['label'], 22);
            $pct = $total > 0 ? round(((float) $slice['value'] / $total) * 100, 1) : 0;
            imagestring($img, 2, $legendX + 18, $legendY - 1, $this->latin1($label . ' (' . $pct . '%)'), $black);
            $legendY += 18;
            if ($legendY > $height - 20) {
                break;
            }
        }

        return $this->png($img);
    }

    /**
     * @param array<int, array{label: string, value: float|int, color?: string}> $slices
     */
    public function doughnut(array $slices, int $width = 420, int $height = 320): string
    {
        return $this->pie($slices, $width, $height, true);
    }

    /**
     * @param array<int, array{label: string, value: float|int|null, color?: string}> $bars
     */
    public function horizontalBars(array $bars, int $width = 640, int $height = 0, string $unit = '%'): string
    {
        $bars = array_values($bars);
        $rowH = 28;
        $padTop = 16;
        $padBottom = 16;
        $height = $height > 0 ? $height : max(120, $padTop + $padBottom + max(1, count($bars)) * $rowH);
        $img = $this->canvas($width, $height);
        $bg = imagecolorallocate($img, 255, 255, 255);
        imagefilledrectangle($img, 0, 0, $width - 1, $height - 1, $bg);

        if ($bars === []) {
            $this->drawEmpty($img, $width, $height, 'Sin datos');
            return $this->png($img);
        }

        $labelW = (int) ($width * 0.38);
        $barLeft = $labelW + 8;
        $barRight = $width - 56;
        $barMaxW = max(40, $barRight - $barLeft);
        $max = 0.0;
        foreach ($bars as $b) {
            if ($b['value'] !== null) {
                $max = max($max, (float) $b['value']);
            }
        }
        if ($max <= 0) {
            $max = 100.0;
        }

        $black = imagecolorallocate($img, 40, 50, 60);
        $muted = imagecolorallocate($img, 120, 130, 140);
        $track = imagecolorallocate($img, 230, 235, 240);

        foreach ($bars as $i => $bar) {
            $y = $padTop + $i * $rowH;
            $label = $this->truncate((string) $bar['label'], 32);
            imagestring($img, 2, 8, $y + 4, $this->latin1($label), $black);
            imagefilledrectangle($img, $barLeft, $y + 4, $barRight, $y + 16, $track);

            if ($bar['value'] === null) {
                imagestring($img, 2, $barLeft, $y + 3, $this->latin1('Oculto'), $muted);
                continue;
            }

            $value = (float) $bar['value'];
            $w = (int) round(($value / $max) * $barMaxW);
            $color = $this->allocate($img, $bar['color'] ?? self::COLORS[$i % count(self::COLORS)]);
            if ($w > 0) {
                imagefilledrectangle($img, $barLeft, $y + 4, $barLeft + $w, $y + 16, $color);
            }
            $text = $unit === '%' ? number_format($value, 1, '.', '') . '%' : (string) (int) round($value);
            imagestring($img, 2, $barRight + 6, $y + 3, $this->latin1($text), $black);
        }

        return $this->png($img);
    }

    /** @return \GdImage */
    private function canvas(int $width, int $height)
    {
        if (!function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('La extensión GD es necesaria para generar gráficos del reporte.');
        }
        $img = imagecreatetruecolor($width, $height);
        if ($img === false) {
            throw new RuntimeException('No se pudo crear el lienzo del gráfico.');
        }
        imagealphablending($img, true);
        return $img;
    }

    /** @param \GdImage $img */
    private function png($img): string
    {
        ob_start();
        imagepng($img);
        imagedestroy($img);
        return (string) ob_get_clean();
    }

    /** @param \GdImage $img */
    private function allocate($img, string $hex): int
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        return imagecolorallocate($img, $r, $g, $b) ?: imagecolorallocate($img, 11, 37, 69);
    }

    /** @param \GdImage $img */
    private function drawEmpty($img, int $width, int $height, string $message): void
    {
        $gray = imagecolorallocate($img, 120, 130, 140);
        imagestring($img, 3, (int) ($width / 2 - 30), (int) ($height / 2 - 7), $this->latin1($message), $gray);
    }

    private function truncate(string $text, int $max): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        return mb_substr($text, 0, $max - 1) . '…';
    }

    private function latin1(string $text): string
    {
        $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);
        return $converted !== false ? $converted : $text;
    }
}
