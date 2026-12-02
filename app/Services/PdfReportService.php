<?php

declare(strict_types=1);

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

/**
 * Informe PDF institucional a partir de StatisticsService + SuggestionService.
 */
final class PdfReportService
{
    public function __construct(
        private readonly StatisticsService $stats,
        private readonly SuggestionService $suggestions,
        private readonly ReportChartRenderer $charts,
    ) {
    }

    /**
     * @param array<string, int|string|null> $filters
     * @return array{content: string, filename: string, saved_as: ?string}
     */
    public function generate(array $filters, bool $saveCopy = true): array
    {
        $filters = $this->stats->normalizeFilters($filters);
        $data = $this->stats->dashboard($filters);
        $described = $this->stats->describeFilters($filters);
        $reviewed = ($data['state'] ?? '') === 'ok' ? $this->suggestions->reviewedForExport($filters) : [];
        $html = $this->buildHtml($filters, $data, $described, $reviewed);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->setChroot([base_path('public'), storage_path()]);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $content = $dompdf->output() ?? '';

        $surveyTitle = $described['Encuesta'] ?? 'encuesta';
        $slug = preg_replace('/[^a-z0-9-]+/i', '-', $this->slugify($surveyTitle)) ?: 'reporte';
        $filename = 'reporte-' . strtolower($slug) . '-' . date('Ymd-His') . '.pdf';

        $savedAs = null;
        if ($saveCopy && $content !== '') {
            $dir = storage_path('exports');
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new RuntimeException('No se pudo crear el directorio de exportaciones.');
            }
            $savedAs = bin2hex(random_bytes(16)) . '.pdf';
            file_put_contents($dir . DIRECTORY_SEPARATOR . $savedAs, $content, LOCK_EX);
        }

        return ['content' => $content, 'filename' => $filename, 'saved_as' => $savedAs];
    }

    /**
     * @param array<string, int|string|null> $filters
     * @param array<string, mixed> $data
     * @param array<string, string> $described
     * @param array<int, array<string, mixed>> $reviewed
     */
    private function buildHtml(array $filters, array $data, array $described, array $reviewed): string
    {
        $institution = htmlspecialchars((string) setting('institution_name', 'Colegio Alvernia'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $system = htmlspecialchars((string) setting('system_name', 'Encuestas Institucionales'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $generated = htmlspecialchars((string) ($data['generated_at'] ?? date('d/m/Y H:i')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $survey = htmlspecialchars($described['Encuesta'] ?? 'Sin encuesta', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $logo = $this->logoDataUri();
        $state = (string) ($data['state'] ?? 'empty');
        $k = (int) ($data['k'] ?? $this->stats->k());

        $filterRows = '';
        foreach ($described as $label => $value) {
            $filterRows .= '<tr><th>' . htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . '</th><td>' . htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td></tr>';
        }
        if ($filterRows === '') {
            $filterRows = '<tr><td colspan="2">Sin filtros adicionales</td></tr>';
        }

        $body = match ($state) {
            'ok' => $this->bodyOk($data, $reviewed, $k),
            'suppressed' => '<div class="alert">' . htmlspecialchars((string) ($data['message'] ?? "Resultados ocultos: menos de {$k} respuestas."), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</div>',
            default => '<div class="alert">' . htmlspecialchars((string) ($data['message'] ?? 'Sin datos para los filtros seleccionados.'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</div>',
        };

        $methodology = '';
        foreach ((array) ($data['methodology'] ?? $this->stats->methodology($k)) as $line) {
            $methodology .= '<li>' . htmlspecialchars((string) $line, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</li>';
        }

        $logoBlock = $logo !== '' ? '<img class="logo" src="' . $logo . '" alt="Logo">' : '';

        return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
  @page { margin: 18mm 14mm 18mm 14mm; }
  body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; color: #1e293b; line-height: 1.35; }
  h1 { font-size: 20pt; color: #0b2545; margin: 0 0 4mm; }
  h2 { font-size: 13pt; color: #0b2545; border-bottom: 1.5px solid #8da9c4; padding-bottom: 2mm; margin: 8mm 0 3mm; page-break-after: avoid; }
  h3 { font-size: 11pt; color: #13315c; margin: 5mm 0 2mm; }
  .cover { text-align: center; padding-top: 28mm; page-break-after: always; }
  .cover .logo { max-height: 28mm; margin-bottom: 8mm; }
  .cover .sub { color: #475569; font-size: 11pt; margin: 2mm 0; }
  .meta { color: #64748b; font-size: 9pt; margin-top: 12mm; }
  table { width: 100%; border-collapse: collapse; margin: 2mm 0 4mm; }
  th, td { border: 1px solid #cbd5e1; padding: 2.2mm 2.5mm; vertical-align: top; text-align: left; }
  th { background: #eef2f7; color: #0b2545; font-weight: 700; }
  .kpi { width: 100%; margin: 3mm 0 5mm; }
  .kpi td { width: 25%; text-align: center; border: 1px solid #cbd5e1; background: #f8fafc; }
  .kpi .v { font-size: 16pt; font-weight: 700; color: #0b2545; }
  .kpi .l { font-size: 8pt; color: #64748b; }
  .chart { text-align: center; margin: 3mm 0 5mm; page-break-inside: avoid; }
  .chart img { max-width: 100%; height: auto; }
  .alert { background: #fff7ed; border: 1px solid #fdba74; padding: 4mm; color: #9a3412; }
  .muted { color: #64748b; font-size: 9pt; }
  .sem { display: inline-block; padding: 0.5mm 2mm; border-radius: 2mm; font-size: 8pt; color: #fff; }
  ul { margin: 1mm 0 3mm 4mm; padding: 0; }
  li { margin-bottom: 1mm; }
  .footer-note { margin-top: 8mm; font-size: 8pt; color: #94a3b8; }
</style>
</head>
<body>
  <div class="cover">
    {$logoBlock}
    <div class="sub">{$institution}</div>
    <h1>Informe de resultados</h1>
    <div class="sub">{$system}</div>
    <p style="font-size:14pt;margin-top:10mm;"><strong>{$survey}</strong></p>
    <div class="meta">Generado el {$generated}</div>
  </div>

  <h2>1. Resumen ejecutivo</h2>
  <p>Este informe presenta los resultados agregados de la encuesta institucional según los filtros aplicados. Las métricas se calculan con el mismo criterio del módulo de estadísticas.</p>
  <h3>Filtros aplicados</h3>
  <table><tbody>{$filterRows}</tbody></table>

  {$body}

  <h2>Metodología</h2>
  <ul>{$methodology}</ul>
  <p class="footer-note">Documento generado automáticamente. Los porcentajes se muestran con dos decimales. La encuesta es anónima.</p>
</body>
</html>
HTML;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<int, array<string, mixed>> $reviewed
     */
    private function bodyOk(array $data, array $reviewed, int $k): string
    {
        $kpis = (array) ($data['kpis'] ?? []);
        $fmtPct = static fn (?float $v): string => $v === null ? 'Sin datos' : number_format($v, 2, ',', '.') . ' %';
        $fmtNum = static fn (?float $v): string => $v === null ? 'Sin datos' : number_format($v, 2, ',', '.');

        $html = '<div class="kpi"><table><tr>';
        $html .= '<td><div class="v">' . (int) ($kpis['total'] ?? 0) . '</div><div class="l">Respuestas</div></td>';
        $html .= '<td><div class="v">' . htmlspecialchars($fmtNum($kpis['overall_avg'] ?? null), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</div><div class="l">Promedio general (1-5)</div></td>';
        $html .= '<td><div class="v">' . htmlspecialchars($fmtPct($kpis['satisfaction_pct'] ?? null), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</div><div class="l">Satisfacción general</div></td>';
        $html .= '<td><div class="v">' . htmlspecialchars($fmtPct($kpis['recommendation_pct'] ?? null), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</div><div class="l">Recomendación</div></td>';
        $html .= '</tr></table></div>';

        $best = $kpis['best_category']['label'] ?? null;
        $worst = $kpis['worst_category']['label'] ?? null;
        if ($best || $worst) {
            $html .= '<p>';
            if ($best) {
                $html .= '<strong>Fortaleza destacada:</strong> ' . htmlspecialchars((string) $best, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '. ';
            }
            if ($worst) {
                $html .= '<strong>Oportunidad de mejora:</strong> ' . htmlspecialchars((string) $worst, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '.';
            }
            $html .= '</p>';
        }

        // Overall distribution chart
        $overall = (array) ($data['overall']['distribution'] ?? []);
        $likert = (array) config('surveys.likert');
        $pieSlices = [];
        foreach ([5, 4, 3, 2, 1] as $level) {
            $pieSlices[] = [
                'label' => (string) ($likert[$level]['label'] ?? (string) $level),
                'value' => (int) ($overall[$level] ?? 0),
                'color' => (string) ($likert[$level]['color'] ?? '#8da9c4'),
            ];
        }
        $html .= '<h2>2. Indicadores clave</h2>';
        $html .= '<div class="chart"><img src="' . $this->dataUri($this->charts->doughnut($pieSlices)) . '" alt="Distribución de satisfacción"></div>';

        // Categories
        $html .= '<h2>3. Resultados por categoría</h2>';
        $catBars = [];
        $html .= '<table><thead><tr><th>Categoría</th><th>Satisfacción</th><th>Promedio</th><th>Válidas</th><th>Nivel</th></tr></thead><tbody>';
        foreach ((array) ($data['categories'] ?? []) as $cat) {
            $pct = $cat['satisfaction_pct'] ?? null;
            $sem = $cat['semaphore'] ?? ['label' => 'Sin datos', 'color' => '#78909c'];
            $html .= '<tr><td>' . htmlspecialchars((string) $cat['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td>'
                . '<td>' . htmlspecialchars($fmtPct($pct), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td>'
                . '<td>' . htmlspecialchars($fmtNum($cat['avg'] ?? null), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td>'
                . '<td>' . (int) ($cat['valid'] ?? 0) . '</td>'
                . '<td><span class="sem" style="background:' . htmlspecialchars((string) $sem['color'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">'
                . htmlspecialchars((string) $sem['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</span></td></tr>';
            $catBars[] = ['label' => (string) $cat['label'], 'value' => $pct, 'color' => (string) ($sem['color'] ?? '#0b2545')];
        }
        $html .= '</tbody></table>';
        if ($catBars !== []) {
            $html .= '<div class="chart"><img src="' . $this->dataUri($this->charts->horizontalBars($catBars, 620)) . '" alt="Satisfacción por categoría"></div>';
        }

        // Questions
        $html .= '<h2>4. Resultados por pregunta</h2>';
        $html .= '<table><thead><tr><th>Pregunta</th><th>Categoría</th><th>Satisfacción</th><th>Promedio</th><th>Nivel</th></tr></thead><tbody>';
        $qBars = [];
        foreach ((array) ($data['questions'] ?? []) as $q) {
            $pct = $q['satisfaction_pct'] ?? null;
            $sem = $q['semaphore'] ?? ['label' => 'Sin datos', 'color' => '#78909c'];
            $html .= '<tr><td>' . htmlspecialchars((string) $q['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td>'
                . '<td>' . htmlspecialchars((string) ($q['category'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td>'
                . '<td>' . htmlspecialchars($fmtPct($pct), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td>'
                . '<td>' . htmlspecialchars($fmtNum($q['avg'] ?? null), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td>'
                . '<td>' . htmlspecialchars((string) $sem['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td></tr>';
            $qBars[] = ['label' => (string) $q['label'], 'value' => $pct, 'color' => (string) ($sem['color'] ?? '#13315c')];
        }
        $html .= '</tbody></table>';
        if ($qBars !== []) {
            $html .= '<div class="chart"><img src="' . $this->dataUri($this->charts->horizontalBars(array_slice($qBars, 0, 15), 620)) . '" alt="Satisfacción por pregunta"></div>';
        }

        // Participation
        $html .= '<h2>5. Participación</h2>';
        $html .= $this->participationTable('Por grupo', (array) ($data['participation']['group'] ?? []));
        $html .= $this->participationTable('Por curso', (array) ($data['participation']['course'] ?? []));
        $html .= $this->participationTable('Por frecuencia de consumo', (array) ($data['participation']['frequency'] ?? []));

        $groupSlices = [];
        foreach ((array) ($data['participation']['group'] ?? []) as $g) {
            if (!empty($g['suppressed']) || ($g['count'] ?? null) === null) {
                continue;
            }
            $groupSlices[] = ['label' => (string) $g['label'], 'value' => (int) $g['count']];
        }
        if ($groupSlices !== []) {
            $html .= '<div class="chart"><img src="' . $this->dataUri($this->charts->pie($groupSlices)) . '" alt="Participación por grupo"></div>';
        }

        // Improvements
        $html .= '<h2>6. Aspectos a mejorar</h2>';
        $imp = (array) ($data['improvements']['options'] ?? []);
        if ($imp === []) {
            $html .= '<p class="muted">Sin datos de aspectos a mejorar.</p>';
        } else {
            $html .= '<table><thead><tr><th>Aspecto</th><th>Selecciones</th><th>%</th></tr></thead><tbody>';
            $impBars = [];
            foreach ($imp as $opt) {
                $html .= '<tr><td>' . htmlspecialchars((string) $opt['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td>'
                    . '<td>' . (int) $opt['count'] . '</td>'
                    . '<td>' . htmlspecialchars($fmtPct($opt['pct'] ?? null), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td></tr>';
                $impBars[] = ['label' => (string) $opt['label'], 'value' => $opt['pct'], 'color' => '#e76f51'];
            }
            $html .= '</tbody></table>';
            $html .= '<div class="chart"><img src="' . $this->dataUri($this->charts->horizontalBars($impBars, 620)) . '" alt="Aspectos a mejorar"></div>';
            $html .= '<p class="muted">Selección múltiple: los porcentajes pueden sumar más de 100 %.</p>';
        }

        // Suggestions
        $html .= '<h2>7. Sugerencias revisadas</h2>';
        if ($reviewed === []) {
            $html .= '<p class="muted">No hay sugerencias revisadas para exportar con los filtros actuales (o el conjunto no alcanza el mínimo de privacidad de ' . $k . ' respuestas).</p>';
        } else {
            $html .= '<table><thead><tr><th>Categoría</th><th>Texto depurado</th><th>Fecha</th></tr></thead><tbody>';
            foreach ($reviewed as $row) {
                $html .= '<tr><td>' . htmlspecialchars((string) $row['category'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td>'
                    . '<td>' . htmlspecialchars((string) $row['text'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td>'
                    . '<td>' . htmlspecialchars((string) ($row['date'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td></tr>';
            }
            $html .= '</tbody></table>';
        }

        return $html;
    }

    /** @param array<int, array<string, mixed>> $rows */
    private function participationTable(string $title, array $rows): string
    {
        if ($rows === []) {
            return '<h3>' . htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h3><p class="muted">Sin datos.</p>';
        }
        $html = '<h3>' . htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h3>';
        $html .= '<table><thead><tr><th>Grupo</th><th>Respuestas</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $count = !empty($row['suppressed']) || $row['count'] === null
                ? 'Oculto (&lt; mínimo)'
                : (string) (int) $row['count'];
            $html .= '<tr><td>' . htmlspecialchars((string) $row['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td><td>' . $count . '</td></tr>';
        }
        $html .= '</tbody></table>';
        return $html;
    }

    private function dataUri(string $png): string
    {
        return 'data:image/png;base64,' . base64_encode($png);
    }

    private function logoDataUri(): string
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
        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }

    private function slugify(string $text): string
    {
        $text = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
        $text = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $text) ?? '');
        return trim($text, '-') ?: 'reporte';
    }
}
