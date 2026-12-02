<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Helpers\DateHelper;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

/**
 * Exportación Excel multipestaña alineada con StatisticsService.
 */
final class ExcelReportService
{
    public function __construct(
        private readonly StatisticsService $stats,
        private readonly SuggestionService $suggestions,
        private readonly Database $db,
    ) {
    }

    /**
     * @param array<string, int|string|null> $filters
     * @return array{content: string, filename: string, saved_as: ?string}
     */
    public function generate(array $filters, bool $includeResponseDetail = false, bool $saveCopy = true): array
    {
        $filters = $this->stats->normalizeFilters($filters);
        $data = $this->stats->dashboard($filters);
        $described = $this->stats->describeFilters($filters);
        $k = (int) ($data['k'] ?? $this->stats->k());
        $state = (string) ($data['state'] ?? 'empty');
        $reviewed = $state === 'ok' ? $this->suggestions->reviewedForExport($filters) : [];

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator((string) setting('institution_name', 'Colegio Alvernia'))
            ->setTitle('Informe de encuesta')
            ->setDescription('Exportación de resultados agregados');

        $this->sheetResumen($spreadsheet, $data, $described, $state);
        $this->sheetIndicadores($spreadsheet, $data, $state);
        $this->sheetCategorias($spreadsheet, $data, $state);
        $this->sheetPreguntas($spreadsheet, $data, $state);
        $this->sheetParticipacion($spreadsheet, $data, $state);
        $this->sheetCursos($spreadsheet, $data, $state);
        $this->sheetRespuestas($spreadsheet, $filters, $data, $includeResponseDetail, $k, $state);
        $this->sheetSugerencias($spreadsheet, $reviewed, $state, $k);

        $spreadsheet->setActiveSheetIndex(0);

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        if ($tmp === false) {
            throw new RuntimeException('No se pudo crear un archivo temporal para Excel.');
        }
        try {
            (new Xlsx($spreadsheet))->save($tmp);
            $content = (string) file_get_contents($tmp);
        } finally {
            @unlink($tmp);
            $spreadsheet->disconnectWorksheets();
        }

        $surveyTitle = $described['Encuesta'] ?? 'encuesta';
        $slug = strtolower(preg_replace('/[^a-z0-9-]+/i', '-', $surveyTitle) ?: 'reporte');
        $filename = 'reporte-' . trim($slug, '-') . '-' . date('Ymd-His') . '.xlsx';

        $savedAs = null;
        if ($saveCopy && $content !== '') {
            $dir = storage_path('exports');
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new RuntimeException('No se pudo crear el directorio de exportaciones.');
            }
            $savedAs = bin2hex(random_bytes(16)) . '.xlsx';
            file_put_contents($dir . DIRECTORY_SEPARATOR . $savedAs, $content, LOCK_EX);
        }

        return ['content' => $content, 'filename' => $filename, 'saved_as' => $savedAs];
    }

    /** @param array<string, mixed> $data @param array<string, string> $described */
    private function sheetResumen(Spreadsheet $book, array $data, array $described, string $state): void
    {
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Resumen');
        $rows = [
            ['Informe de resultados'],
            ['Institución', setting('institution_name', 'Colegio Alvernia')],
            ['Generado', $data['generated_at'] ?? date('d/m/Y H:i')],
            ['Estado del conjunto', $this->stateLabel($state, $data)],
            [],
            ['Filtros aplicados'],
        ];
        foreach ($described as $label => $value) {
            $rows[] = [$label, $value];
        }
        if ($state === 'ok') {
            $kpis = (array) ($data['kpis'] ?? []);
            $rows[] = [];
            $rows[] = ['Indicadores principales'];
            $rows[] = ['Respuestas', $kpis['total'] ?? 0];
            $rows[] = ['Promedio general (1-5)', $kpis['overall_avg']];
            $rows[] = ['Satisfacción general (%)', $kpis['satisfaction_pct']];
            $rows[] = ['Recomendación (%)', $kpis['recommendation_pct']];
            $rows[] = ['Sugerencias con texto', $kpis['suggestions'] ?? 0];
        }
        $this->write($sheet, $rows);
        $this->styleHeader($sheet, 1, 1);
        $sheet->getColumnDimension('A')->setWidth(36);
        $sheet->getColumnDimension('B')->setWidth(48);
    }

    /** @param array<string, mixed> $data */
    private function sheetIndicadores(Spreadsheet $book, array $data, string $state): void
    {
        $sheet = $book->createSheet()->setTitle('Indicadores');
        if ($state !== 'ok') {
            $this->write($sheet, [['Indicadores'], [$this->stateLabel($state, $data)]]);
            return;
        }
        $kpis = (array) ($data['kpis'] ?? []);
        $rows = [
            ['Indicador', 'Valor'],
            ['Respuestas totales', $kpis['total'] ?? 0],
            ['Estudiantes', $kpis['students']],
            ['Docentes', $kpis['teachers']],
            ['Administrativos', $kpis['administrative']],
            ['Padres/Madres', $kpis['parents']],
            ['Promedio general (1-5)', $kpis['overall_avg']],
            ['Respuestas válidas (satisfacción general)', $kpis['overall_valid']],
            ['Satisfacción general (%)', $kpis['satisfaction_pct']],
            ['Neutralidad (%)', $kpis['neutral_pct']],
            ['Insatisfacción (%)', $kpis['dissatisfaction_pct']],
            ['Recomendación (%)', $kpis['recommendation_pct']],
            ['Base de recomendación', $kpis['recommendation_valid']],
            ['Sugerencias', $kpis['suggestions'] ?? 0],
            ['Mejor categoría', $kpis['best_category']['label'] ?? null],
            ['Categoría a mejorar', $kpis['worst_category']['label'] ?? null],
            ['Semaforo general', $kpis['overall_semaphore']['label'] ?? null],
        ];
        $this->write($sheet, $rows);
        $this->styleHeader($sheet, 1, 2);
        $this->percentColumns($sheet, [8, 9, 10, 11], 'B');
        $sheet->getColumnDimension('A')->setWidth(42);
        $sheet->getColumnDimension('B')->setWidth(28);
    }

    /** @param array<string, mixed> $data */
    private function sheetCategorias(Spreadsheet $book, array $data, string $state): void
    {
        $sheet = $book->createSheet()->setTitle('Categorías');
        if ($state !== 'ok') {
            $this->write($sheet, [['Categorías'], [$this->stateLabel($state, $data)]]);
            return;
        }
        $rows = [['Categoría', 'Satisfacción (%)', 'Insatisfacción (%)', 'Neutralidad (%)', 'Promedio', 'Válidas', 'Nivel']];
        foreach ((array) ($data['categories'] ?? []) as $cat) {
            $rows[] = [
                $cat['label'],
                $cat['satisfaction_pct'],
                $cat['dissatisfaction_pct'],
                $cat['neutral_pct'],
                $cat['avg'],
                $cat['valid'],
                $cat['semaphore']['label'] ?? null,
            ];
        }
        $this->write($sheet, $rows);
        $this->styleHeader($sheet, 1, 7);
        $this->percentRange($sheet, 'B', 2, count($rows));
        $this->percentRange($sheet, 'C', 2, count($rows));
        $this->percentRange($sheet, 'D', 2, count($rows));
        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    /** @param array<string, mixed> $data */
    private function sheetPreguntas(Spreadsheet $book, array $data, string $state): void
    {
        $sheet = $book->createSheet()->setTitle('Preguntas');
        if ($state !== 'ok') {
            $this->write($sheet, [['Preguntas'], [$this->stateLabel($state, $data)]]);
            return;
        }
        $rows = [['Código', 'Pregunta', 'Categoría', 'Satisfacción (%)', 'Promedio', 'Válidas', 'No aplica', 'Nivel']];
        foreach ((array) ($data['questions'] ?? []) as $q) {
            $rows[] = [
                $q['code'],
                $q['label'],
                $q['category'],
                $q['satisfaction_pct'],
                $q['avg'],
                $q['valid'],
                $q['na'],
                $q['semaphore']['label'] ?? null,
            ];
        }
        $this->write($sheet, $rows);
        $this->styleHeader($sheet, 1, 8);
        $this->percentRange($sheet, 'D', 2, count($rows));
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    /** @param array<string, mixed> $data */
    private function sheetParticipacion(Spreadsheet $book, array $data, string $state): void
    {
        $sheet = $book->createSheet()->setTitle('Participación');
        if ($state !== 'ok') {
            $this->write($sheet, [['Participación'], [$this->stateLabel($state, $data)]]);
            return;
        }
        $rows = [['Dimensión', 'Etiqueta', 'Respuestas', 'Suprimido']];
        foreach (['group' => 'Grupo', 'frequency' => 'Frecuencia', 'section' => 'Paralelo'] as $key => $label) {
            foreach ((array) ($data['participation'][$key] ?? []) as $row) {
                $suppressed = !empty($row['suppressed']);
                $rows[] = [
                    $label,
                    $row['label'],
                    $suppressed ? null : $row['count'],
                    $suppressed ? 'Sí' : 'No',
                ];
            }
        }
        $this->write($sheet, $rows);
        $this->styleHeader($sheet, 1, 4);
        foreach (range('A', 'D') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    /** @param array<string, mixed> $data */
    private function sheetCursos(Spreadsheet $book, array $data, string $state): void
    {
        $sheet = $book->createSheet()->setTitle('Cursos');
        if ($state !== 'ok') {
            $this->write($sheet, [['Cursos'], [$this->stateLabel($state, $data)]]);
            return;
        }
        $rows = [['Curso', 'Respuestas', 'Satisfacción general (%)', 'Promedio', 'Suprimido']];
        $byCourse = [];
        foreach ((array) ($data['participation']['course'] ?? []) as $row) {
            $byCourse[(string) $row['key']] = $row;
        }
        foreach ((array) ($data['comparison']['course'] ?? []) as $row) {
            $part = $byCourse[(string) $row['key']] ?? null;
            $suppressed = !empty($row['suppressed']) || ($part['suppressed'] ?? false);
            $rows[] = [
                $row['label'],
                $suppressed ? null : ($part['count'] ?? null),
                $suppressed ? null : $row['satisfaction_pct'],
                $suppressed ? null : $row['avg'],
                $suppressed ? 'Sí' : 'No',
            ];
        }
        // Cursos solo con participación (sin comparación de satisfacción)
        foreach ($byCourse as $key => $part) {
            $found = false;
            foreach ((array) ($data['comparison']['course'] ?? []) as $c) {
                if ((string) $c['key'] === (string) $key) {
                    $found = true;
                    break;
                }
            }
            if ($found) {
                continue;
            }
            $suppressed = !empty($part['suppressed']);
            $rows[] = [
                $part['label'],
                $suppressed ? null : $part['count'],
                null,
                null,
                $suppressed ? 'Sí' : 'No',
            ];
        }
        $this->write($sheet, $rows);
        $this->styleHeader($sheet, 1, 5);
        $this->percentRange($sheet, 'C', 2, count($rows));
        foreach (range('A', 'E') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    /**
     * @param array<string, int|string|null> $filters
     * @param array<string, mixed> $data
     */
    private function sheetRespuestas(Spreadsheet $book, array $filters, array $data, bool $includeDetail, int $k, string $state): void
    {
        $sheet = $book->createSheet()->setTitle('Respuestas');
        if ($state !== 'ok' || !$includeDetail) {
            $msg = !$includeDetail
                ? 'Detalle de respuestas omitido: se requiere el permiso para ver respuestas individuales.'
                : $this->stateLabel($state, $data);
            $this->write($sheet, [['Respuestas'], [$msg]]);
            return;
        }
        $total = (int) ($data['total'] ?? 0);
        if ($total < $k) {
            $this->write($sheet, [['Respuestas'], ["Detalle omitido por privacidad: el conjunto tiene menos de {$k} respuestas."]]);
            return;
        }

        [$where, $params] = $this->stats->where($filters);
        $rowsDb = $this->db->fetchAll(
            "SELECT r.public_id, r.participant_group, r.consumption_frequency, r.submitted_at, r.duration_seconds,
                    c.name AS course_name, cs.name AS section_name, v.version_number
             FROM survey_responses r
             LEFT JOIN courses c ON c.id = r.course_id
             LEFT JOIN course_sections cs ON cs.id = r.course_section_id
             JOIN survey_versions v ON v.id = r.survey_version_id
             WHERE {$where}
             ORDER BY r.submitted_at DESC
             LIMIT 5000",
            $params
        );
        $groupLabels = $filters['survey_id'] ? $this->stats->labels((int) $filters['survey_id'], 'participant_group') : [];
        $freqLabels = $filters['survey_id'] ? $this->stats->labels((int) $filters['survey_id'], 'consumption_frequency') : [];

        $rows = [['ID público', 'Versión', 'Grupo', 'Curso', 'Paralelo', 'Frecuencia', 'Fecha local', 'Duración (s)']];
        foreach ($rowsDb as $r) {
            $rows[] = [
                $r['public_id'],
                'v' . (int) $r['version_number'],
                $groupLabels[$r['participant_group']] ?? $r['participant_group'],
                $r['course_name'],
                $r['section_name'],
                $freqLabels[$r['consumption_frequency']] ?? $r['consumption_frequency'],
                DateHelper::toLocal((string) $r['submitted_at'])->format('d/m/Y H:i'),
                $r['duration_seconds'],
            ];
        }
        $this->write($sheet, $rows);
        $this->styleHeader($sheet, 1, 8);
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    /** @param array<int, array<string, mixed>> $reviewed */
    private function sheetSugerencias(Spreadsheet $book, array $reviewed, string $state, int $k): void
    {
        $sheet = $book->createSheet()->setTitle('Sugerencias revisadas');
        if ($state !== 'ok') {
            $this->write($sheet, [['Sugerencias revisadas'], ['No disponible para el conjunto filtrado.']]);
            return;
        }
        if ($reviewed === []) {
            $this->write($sheet, [['Sugerencias revisadas'], ["Sin sugerencias revisadas exportables (mínimo de privacidad: {$k})."]]);
            return;
        }
        $rows = [['Pregunta', 'Categoría', 'Texto depurado', 'Fecha']];
        foreach ($reviewed as $row) {
            $rows[] = [$row['question'], $row['category'], $row['text'], $row['date']];
        }
        $this->write($sheet, $rows);
        $this->styleHeader($sheet, 1, 4);
        foreach (range('A', 'D') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    /** @param array<int, array<int, mixed>> $rows */
    private function write(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, array $rows): void
    {
        foreach ($rows as $rIndex => $row) {
            foreach (array_values($row) as $cIndex => $value) {
                $coord = Coordinate::stringFromColumnIndex($cIndex + 1) . ($rIndex + 1);
                if (is_int($value) || is_float($value)) {
                    $sheet->setCellValue($coord, $value);
                    continue;
                }
                if (is_bool($value)) {
                    $sheet->setCellValueExplicit($coord, $value ? 'Sí' : 'No', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    continue;
                }
                $text = $value === null ? '' : (string) $value;
                // Escapar inyección de fórmulas en Excel.
                if ($text !== '' && preg_match('/^[=+\-@\t\r]/', $text)) {
                    $text = "'" . $text;
                }
                $sheet->setCellValueExplicit($coord, $text, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
        }
    }

    private function styleHeader(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row, int $cols): void
    {
        $range = 'A' . $row . ':' . Coordinate::stringFromColumnIndex($cols) . $row;
        $sheet->getStyle($range)->getFont()->setBold(true)->getColor()->setRGB('0B2545');
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E8EEF5');
        $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
    }

    private function percentRange(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, string $col, int $from, int $to): void
    {
        if ($to < $from) {
            return;
        }
        // Los valores ya están en escala 0-100; formato visual con sufijo %.
        $sheet->getStyle($col . $from . ':' . $col . $to)
            ->getNumberFormat()
            ->setFormatCode('0.00" %"');
    }

    /** @param array<int, int> $rows */
    private function percentColumns(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, array $rows, string $col): void
    {
        foreach ($rows as $row) {
            $sheet->getStyle($col . $row)->getNumberFormat()->setFormatCode('0.00" %"');
        }
    }

    /** @param array<string, mixed> $data */
    private function stateLabel(string $state, array $data): string
    {
        return match ($state) {
            'ok' => 'OK',
            'suppressed' => (string) ($data['message'] ?? 'Oculto por privacidad'),
            default => (string) ($data['message'] ?? 'Sin datos'),
        };
    }
}
