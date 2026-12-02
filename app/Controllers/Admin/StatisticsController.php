<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\StatisticsService;

final class StatisticsController extends Controller
{
    public function __construct(private readonly StatisticsService $stats)
    {
    }

    public function index(Request $request): Response
    {
        $filters = $this->stats->normalizeFilters($request->allQuery());
        $surveyId = $filters['survey_id'] ? (int) $filters['survey_id'] : null;
        return $this->view('admin/statistics', [
            'title' => 'Estadísticas',
            'filters' => $filters,
            'options' => $this->stats->filterOptions($surveyId, $filters['course_id'] ? (int) $filters['course_id'] : null),
            'k' => $this->stats->k(),
            'methodology' => $this->stats->methodology($this->stats->k()),
        ]);
    }
}
