<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\ExcelReportService;
use App\Services\PdfReportService;
use App\Services\StatisticsService;

final class ReportController extends Controller
{
    public function __construct(
        private readonly StatisticsService $stats,
        private readonly PdfReportService $pdfReports,
        private readonly ExcelReportService $excelReports,
    ) {
    }

    public function index(Request $request): Response
    {
        $filters = $this->stats->normalizeFilters($request->allQuery());
        $surveyId = $filters['survey_id'] ? (int) $filters['survey_id'] : null;
        return $this->view('admin/reports/index', [
            'title' => 'Reportes',
            'filters' => $filters,
            'options' => $this->stats->filterOptions($surveyId, $filters['course_id'] ? (int) $filters['course_id'] : null),
            'k' => $this->stats->k(),
            'total' => $this->stats->totalResponses($filters),
            'described' => $this->stats->describeFilters($filters),
        ]);
    }

    public function pdf(Request $request): Response
    {
        $filters = $this->stats->normalizeFilters($request->all());
        $result = $this->pdfReports->generate($filters, true);
        $this->audit(
            'report.pdf_generated',
            'survey',
            $filters['survey_id'] ? (int) $filters['survey_id'] : null,
            'Reporte PDF generado',
            ['filters' => $filters, 'saved_as' => $result['saved_as']],
            $request
        );
        return Response::download($result['content'], $result['filename'], 'application/pdf');
    }

    public function excel(Request $request): Response
    {
        $filters = $this->stats->normalizeFilters($request->all());
        $includeDetail = $this->auth()->can('responses.view_detail');
        $result = $this->excelReports->generate($filters, $includeDetail, true);
        $this->audit(
            'report.excel_generated',
            'survey',
            $filters['survey_id'] ? (int) $filters['survey_id'] : null,
            'Reporte Excel generado',
            ['filters' => $filters, 'include_detail' => $includeDetail, 'saved_as' => $result['saved_as']],
            $request
        );
        return Response::download(
            $result['content'],
            $result['filename'],
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
    }
}
