<?php

declare(strict_types=1);

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class SimpleExcelExportService
{
    /**
     * @param array<string, mixed> $survey
     * @param array<string, int|string|null> $filters
     * @param array<string, mixed> $data
     * @return array{content: string, filename: string}
     */
    public function generate(array $survey, array $filters, array $data): array
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Resumen');
        $sheet->fromArray([
            ['Indicador', 'Valor'],
            ['Encuesta', (string) $survey['title']],
            ['Fecha de generación', (string) ($data['generated_at'] ?? '')],
            ['Desde', (string) ($filters['date_from'] ?? '—')],
            ['Hasta', (string) ($filters['date_to'] ?? '—')],
            ['Total de encuestas', $data['total'] ?? 0],
            ['Satisfacción general (%)', $data['satisfaction_pct'] ?? 'Sin datos'],
            ['Promedio / 5', $data['avg'] ?? 'Sin datos'],
        ], null, 'A1');
        $sheet->getStyle('A1:B1')->getFont()->setBold(true);
        foreach (range('A', 'B') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $qSheet = $spreadsheet->createSheet();
        $qSheet->setTitle('Preguntas');
        $qSheet->fromArray(['Pregunta', 'Válidas', 'Promedio', 'Satisfacción %', 'Insatisfacción %', 'Neutral %'], null, 'A1');
        $qSheet->getStyle('A1:F1')->getFont()->setBold(true);
        $row = 2;
        foreach ((array) ($data['per_question'] ?? []) as $q) {
            $qSheet->fromArray([[
                self::cell((string) ($q['label'] ?? $q['code'])),
                $q['valid'] ?? 0,
                $q['avg'] ?? 'Sin datos',
                $q['satisfaction_pct'] ?? 'Sin datos',
                $q['dissatisfaction_pct'] ?? 'Sin datos',
                $q['neutral_pct'] ?? 'Sin datos',
            ]], null, 'A' . $row);
            $row++;
        }
        foreach (range('A', 'F') as $col) {
            $qSheet->getColumnDimension($col)->setAutoSize(true);
        }

        $iSheet = $spreadsheet->createSheet();
        $iSheet->setTitle('Mejoras');
        $iSheet->fromArray(['Aspecto', 'Respuestas', '%'], null, 'A1');
        $iSheet->getStyle('A1:C1')->getFont()->setBold(true);
        $row = 2;
        foreach ((array) (($data['improvements']['options'] ?? [])) as $opt) {
            $iSheet->fromArray([[
                self::cell((string) ($opt['label'] ?? '')),
                $opt['count'] ?? 0,
                $opt['pct'] ?? null,
            ]], null, 'A' . $row);
            $row++;
        }

        $sSheet = $spreadsheet->createSheet();
        $sSheet->setTitle('Sugerencias');
        $sSheet->fromArray(['Fecha', 'Sugerencia'], null, 'A1');
        $sSheet->getStyle('A1:B1')->getFont()->setBold(true);
        $row = 2;
        foreach ((array) ($data['suggestions'] ?? []) as $s) {
            $sSheet->fromArray([[
                (string) ($s['date'] ?? ''),
                self::cell((string) ($s['text'] ?? '')),
            ]], null, 'A' . $row);
            $row++;
        }
        $sSheet->getColumnDimension('A')->setAutoSize(true);
        $sSheet->getColumnDimension('B')->setWidth(80);

        $spreadsheet->setActiveSheetIndex(0);
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        try {
            (new Xlsx($spreadsheet))->save($tmp);
            $content = (string) file_get_contents($tmp);
        } finally {
            @unlink($tmp);
            $spreadsheet->disconnectWorksheets();
        }

        return [
            'content' => $content,
            'filename' => 'resultados-bar-' . date('Ymd-His') . '.xlsx',
        ];
    }

    private static function cell(string $value): string
    {
        if ($value !== '' && preg_match('/^[=+\-@]/', $value)) {
            return "'" . $value;
        }
        return $value;
    }
}
