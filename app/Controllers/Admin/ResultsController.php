<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\SimpleExcelExportService;
use App\Services\SimpleResultsService;

final class ResultsController extends Controller
{
    public function __construct(
        private readonly SimpleResultsService $results,
        private readonly SimpleExcelExportService $excel,
    ) {
    }

    public function index(Request $request): Response
    {
        if ($request->path() === '/admin/dashboard') {
            return $this->redirect('/admin/resultados');
        }
        $survey = $this->results->survey() ?? throw new HttpException(404, 'La encuesta no está configurada.');
        $filters = $this->results->filters($request->allQuery(), $survey);
        $data = $this->results->summary($filters);

        return $this->view('admin/results', [
            'title' => 'Resultados',
            'survey' => $survey,
            'filters' => $filters,
            'data' => $data,
            'likert' => (array) config('surveys.likert'),
        ]);
    }

    public function excel(Request $request): Response
    {
        $survey = $this->results->survey() ?? throw new HttpException(404, 'La encuesta no está configurada.');
        $filters = $this->results->filters($request->post(), $survey);
        $data = $this->results->summary($filters);
        $file = $this->excel->generate($survey, $filters, $data);
        $this->audit('report.excel_generated', 'survey', (int) $survey['id'], 'Exportación Excel de resultados');
        return Response::download($file['content'], $file['filename'], 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
