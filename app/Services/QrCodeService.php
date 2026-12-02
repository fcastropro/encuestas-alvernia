<?php

declare(strict_types=1);

namespace App\Services;

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use RuntimeException;

/**
 * Generación y caché de códigos QR (PNG/SVG) para enlaces públicos de encuestas.
 */
final class QrCodeService
{
    public function publicUrlForSurvey(array $survey): string
    {
        $slug = (string) ($survey['slug'] ?? '');
        return public_url('/encuesta/' . $slug);
    }

    public function png(string $url, int $size = 400): string
    {
        return $this->cached($url, $size, 'png', function () use ($url, $size): string {
            $qr = new QrCode(data: $url, size: $size, margin: 10);
            return (new PngWriter())->write($qr)->getString();
        });
    }

    public function svg(string $url, int $size = 400): string
    {
        return $this->cached($url, $size, 'svg', function () use ($url, $size): string {
            $qr = new QrCode(data: $url, size: $size, margin: 10);
            return (new SvgWriter())->write($qr)->getString();
        });
    }

    /** @param callable(): string $generator */
    private function cached(string $url, int $size, string $ext, callable $generator): string
    {
        $size = max(100, min(1200, $size));
        $dir = storage_path('qr');
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('No se pudo crear el directorio de caché QR.');
        }
        $hash = hash('sha256', $url . '|' . $size . '|' . $ext);
        $path = $dir . DIRECTORY_SEPARATOR . $hash . '.' . $ext;
        if (is_file($path) && filesize($path) > 0) {
            $cached = file_get_contents($path);
            if ($cached !== false) {
                return $cached;
            }
        }
        $bytes = $generator();
        file_put_contents($path, $bytes, LOCK_EX);
        return $bytes;
    }
}
