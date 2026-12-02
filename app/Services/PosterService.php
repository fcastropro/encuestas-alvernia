<?php

declare(strict_types=1);

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Afiche imprimible (HTML/PDF) con código QR de la encuesta.
 */
final class PosterService
{
    public function __construct(private readonly QrCodeService $qr)
    {
    }

    public function renderHtml(array $survey): string
    {
        $institution = (string) setting('institution_name', 'Colegio Alvernia');
        $title = (string) ($survey['title'] ?? 'Encuesta');
        $url = $this->qr->publicUrlForSurvey($survey);
        $png = $this->qr->png($url, 520);
        $qrDataUri = 'data:image/png;base64,' . base64_encode($png);
        $logoHtml = $this->logoHtml();

        $institutionEsc = htmlspecialchars($institution, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $titleEsc = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $urlEsc = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Afiche · {$titleEsc}</title>
<style>
  @page { margin: 1.2cm; size: A4 portrait; }
  * { box-sizing: border-box; }
  body {
    margin: 0; padding: 0;
    font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
    color: #0b2545;
    background: #fff;
  }
  .poster {
    min-height: 260mm;
    border: 3px solid #0b2545;
    padding: 18mm 16mm;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    justify-content: space-between;
  }
  .brand { margin-bottom: 8mm; }
  .brand img { max-height: 28mm; max-width: 70mm; }
  .brand .name { font-size: 16pt; font-weight: 700; margin-top: 4mm; letter-spacing: .02em; }
  .hook { font-size: 28pt; font-weight: 700; color: #13315c; margin: 6mm 0 4mm; line-height: 1.15; }
  .survey-title { font-size: 16pt; margin: 0 0 8mm; color: #334155; }
  .qr { margin: 4mm 0 6mm; }
  .qr img { width: 78mm; height: 78mm; }
  .cta { font-size: 13pt; max-width: 150mm; line-height: 1.45; margin: 0 auto 6mm; }
  .anon { font-size: 10pt; color: #475569; max-width: 140mm; line-height: 1.4; margin: 0 auto; }
  .url { font-size: 8.5pt; color: #64748b; word-break: break-all; margin-top: 8mm; }
  @media print {
    body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .no-print { display: none !important; }
  }
</style>
</head>
<body>
  <div class="poster">
    <div class="brand">
      {$logoHtml}
      <div class="name">{$institutionEsc}</div>
    </div>
    <div>
      <div class="hook">¡Tu opinión cuenta!</div>
      <div class="survey-title">{$titleEsc}</div>
      <div class="qr"><img src="{$qrDataUri}" alt="Código QR de la encuesta"></div>
      <p class="cta">Escanea el código QR y ayúdanos a mejorar el servicio del bar.</p>
      <p class="anon">Tu participación es anónima. No solicitamos nombres, cédula ni datos de contacto.</p>
    </div>
    <div class="url">{$urlEsc}</div>
  </div>
</body>
</html>
HTML;
    }

    public function pdf(array $survey): string
    {
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->setChroot([base_path('public'), storage_path()]);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->renderHtml($survey), 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        return $dompdf->output() ?? '';
    }

    private function logoHtml(): string
    {
        $logo = (string) setting('logo_path', '');
        if ($logo === '' || !preg_match('#^/uploads/branding/[A-Za-z0-9._-]+$#', $logo)) {
            return '';
        }
        $absolute = base_path('public' . $logo);
        if (!is_file($absolute)) {
            return '';
        }
        $bytes = file_get_contents($absolute);
        if ($bytes === false) {
            return '';
        }
        $mime = match (strtolower(pathinfo($absolute, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => 'image/png',
        };
        $dataUri = 'data:' . $mime . ';base64,' . base64_encode($bytes);
        $alt = htmlspecialchars((string) setting('institution_name', 'Institución'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return '<img src="' . $dataUri . '" alt="Logotipo de ' . $alt . '">';
    }
}
