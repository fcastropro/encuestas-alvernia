<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\StatisticsService;

final class DashboardController extends Controller
{
    public function __construct(private readonly StatisticsService $stats)
    {
    }

    public function index(Request $request): Response
    {
        $filters = $this->stats->normalizeFilters($request->allQuery());
        return $this->view('admin/dashboard', [
            'title' => 'Dashboard',
            'filters' => $filters,
            'options' => $this->stats->filterOptions($filters['survey_id'] ? (int) $filters['survey_id'] : null),
            'k' => $this->stats->k(),
        ]);
    }
}
