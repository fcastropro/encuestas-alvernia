<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\ResponseRepository;
use App\Services\StatisticsService;

final class ResponseController extends Controller
{
    public function __construct(
        private readonly ResponseRepository $responses,
        private readonly StatisticsService $stats,
    ) {
    }

    public function index(Request $request): Response
    {
        $filters = $this->stats->normalizeFilters($request->allQuery());
        $q = mb_substr($request->string('q'), 0, 80);
        $page = max(1, (int) ($request->query('page', 1) ?: 1));
        $result = $this->responses->search($filters, $q, $page, 25);
        $surveyId = $filters['survey_id'] ? (int) $filters['survey_id'] : null;

        return $this->view('admin/responses/index', [
            'title' => 'Respuestas',
            'filters' => $filters,
            'options' => $this->stats->filterOptions($surveyId, $filters['course_id'] ? (int) $filters['course_id'] : null),
            'q' => $q,
            'rows' => $result['rows'],
            'total' => $result['total'],
            'page' => $result['page'],
            'perPage' => $result['per_page'],
            'pages' => $result['per_page'] > 0 ? (int) ceil($result['total'] / $result['per_page']) : 1,
            'k' => $this->stats->k(),
            'canViewDetail' => $this->auth()->can('responses.view_detail'),
        ]);
    }

    public function show(Request $request): Response
    {
        $publicId = (string) ($request->route('publicId') ?? '');
        $response = $this->responses->findByPublicId($publicId);
        if ($response === null) {
            $this->notFound('La respuesta no existe.');
        }

        $k = $this->stats->k();
        $comboCount = $this->responses->groupCourseCount(
            (int) $response['survey_id'],
            $response['participant_group'] !== null ? (string) $response['participant_group'] : null,
            $response['course_id'] !== null ? (int) $response['course_id'] : null
        );
        if ($comboCount < $k) {
            $this->flash(
                'error',
                "Detalle oculto por privacidad: el grupo «"
                . ($response['participant_group_label'] ?: 'sin grupo')
                . '»'
                . ($response['course_name'] ? ' en el curso «' . $response['course_name'] . '»' : '')
                . " tiene menos de {$k} respuestas (riesgo de identificación indirecta)."
            );
            return $this->redirect('/admin/respuestas?survey_id=' . (int) $response['survey_id']);
        }

        $answers = $this->responses->detailAnswers((int) $response['id']);
        $this->audit('response.viewed', 'survey_response', (int) $response['id'], 'Consulta de detalle de respuesta', [
            'public_id' => $response['public_id'],
        ], $request);

        return $this->view('admin/responses/show', [
            'title' => 'Detalle de respuesta',
            'response' => $response,
            'answers' => $answers,
            'k' => $k,
            'comboCount' => $comboCount,
        ]);
    }
}
