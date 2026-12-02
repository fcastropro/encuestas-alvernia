<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Exceptions\ValidationException;
use App\Core\Request;
use App\Core\Response;
use App\Helpers\Text;
use App\Services\StatisticsService;
use App\Services\SuggestionService;
use App\Validators\FormValidator;

final class SuggestionController extends Controller
{
    public function __construct(
        private readonly SuggestionService $suggestions,
        private readonly StatisticsService $stats,
    ) {
    }

    public function index(Request $request): Response
    {
        $filters = $this->stats->normalizeFilters($request->allQuery());
        $status = $request->string('status');
        $category = $request->string('category');
        $search = mb_substr($request->string('q'), 0, 100);
        $questionCode = $request->string('question_code');
        $page = max(1, (int) ($request->query('page', 1) ?: 1));

        $result = $this->suggestions->search($filters, $status, $category, $search, $questionCode, $page, 25);
        $surveyId = $filters['survey_id'] ? (int) $filters['survey_id'] : null;

        return $this->view('admin/suggestions/index', [
            'title' => 'Sugerencias',
            'filters' => $filters,
            'options' => $this->stats->filterOptions($surveyId, $filters['course_id'] ? (int) $filters['course_id'] : null),
            'status' => $status,
            'category' => $category,
            'q' => $search,
            'questionCode' => $questionCode,
            'rows' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'perPage' => 25,
            'pages' => (int) ceil($result['total'] / 25) ?: 1,
            'frequentTerms' => $this->suggestions->frequentTerms($filters),
            'categories' => (array) config('surveys.suggestion_categories'),
            'k' => $this->stats->k(),
            'canManage' => $this->auth()->can('suggestions.manage'),
            'canExport' => $this->auth()->can('reports.export'),
        ]);
    }

    public function review(Request $request): Response
    {
        $answerId = $this->routeId($request, 'answerId');
        if (!$this->suggestions->answerExists($answerId)) {
            $this->notFound('La sugerencia no existe.');
        }

        $data = FormValidator::validate($request->post(), [
            'status' => 'required|in:pending,reviewed,discarded',
            'category' => 'nullable|max:40',
            'sanitized_text' => 'nullable|text|max:5000',
            'admin_note' => 'nullable|max:500',
        ], [
            'status' => 'Estado',
            'category' => 'Categoría',
            'sanitized_text' => 'Texto depurado',
            'admin_note' => 'Nota administrativa',
        ]);

        $categories = (array) config('surveys.suggestion_categories');
        if ($data['category'] !== null && $data['category'] !== '' && !array_key_exists($data['category'], $categories)) {
            throw new ValidationException(['category' => 'La categoría no es válida.'], 'Revisa los campos marcados.');
        }

        $this->suggestions->review(
            $answerId,
            (string) $data['status'],
            $data['category'] !== null && $data['category'] !== '' ? (string) $data['category'] : null,
            $data['sanitized_text'] !== null ? (string) $data['sanitized_text'] : null,
            $data['admin_note'] !== null ? (string) $data['admin_note'] : null,
            (int) $this->user()['id']
        );

        $this->audit('suggestion.reviewed', 'answer', $answerId, 'Sugerencia revisada', [
            'status' => $data['status'],
            'category' => $data['category'],
        ], $request);

        $this->flash('success', 'Revisión guardada.');
        $back = $request->string('redirect');
        if ($back !== '' && str_starts_with($back, '/admin/sugerencias')) {
            return $this->redirect($back);
        }
        return $this->redirect('/admin/sugerencias');
    }

    public function export(Request $request): Response
    {
        $filters = $this->stats->normalizeFilters($request->post() + $request->allQuery());
        $rows = $this->suggestions->reviewedForExport($filters);
        if ($rows === []) {
            $this->flash('warning', 'No hay sugerencias revisadas para exportar con los filtros actuales (o el conjunto no alcanza el mínimo de privacidad).');
            return $this->redirect('/admin/sugerencias?' . http_build_query(array_filter($filters, static fn ($v) => $v !== null && $v !== '')));
        }

        $csv = $this->toCsv($rows);
        $this->audit('suggestions.exported', 'survey', $filters['survey_id'] ? (int) $filters['survey_id'] : null, 'Exportación de sugerencias revisadas', [
            'count' => count($rows),
            'filters' => $filters,
        ], $request);

        $filename = 'sugerencias_' . date('Ymd_His') . '.csv';
        return Response::download($csv, $filename, 'text/csv; charset=UTF-8');
    }

    /** @param array<int, array<string, mixed>> $rows */
    private function toCsv(array $rows): string
    {
        $fh = fopen('php://temp', 'r+');
        if ($fh === false) {
            return '';
        }
        // BOM UTF-8 para Excel.
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['Pregunta', 'Categoría', 'Texto', 'Fecha'], ';');
        foreach ($rows as $row) {
            fputcsv($fh, [
                $this->csvCell((string) ($row['question'] ?? '')),
                $this->csvCell((string) ($row['category'] ?? '')),
                $this->csvCell((string) ($row['text'] ?? '')),
                $this->csvCell((string) ($row['date'] ?? '')),
            ], ';');
        }
        rewind($fh);
        $content = stream_get_contents($fh) ?: '';
        fclose($fh);
        return $content;
    }

    private function csvCell(string $value): string
    {
        $value = Text::clean($value);
        if (Text::isFormulaLike($value)) {
            return "'" . $value;
        }
        return $value;
    }
}
