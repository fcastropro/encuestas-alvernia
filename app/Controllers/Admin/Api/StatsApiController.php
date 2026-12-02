<?php

declare(strict_types=1);

namespace App\Controllers\Admin\Api;

use App\Controllers\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\StatisticsService;
use App\Services\SuggestionService;

/** Endpoints JSON privados. Todos requieren sesión y permiso (ver routes/web.php). */
final class StatsApiController extends Controller
{
    public function __construct(
        private readonly StatisticsService $stats,
        private readonly SuggestionService $suggestions,
        private readonly Database $db,
    ) {
    }

    public function dashboard(Request $request): Response
    {
        return $this->json($this->stats->dashboard($this->stats->normalizeFilters($request->allQuery())));
    }

    public function statistics(Request $request): Response
    {
        return $this->dashboard($request);
    }

    public function participation(Request $request): Response
    {
        $f = $this->stats->normalizeFilters($request->allQuery());
        $data = $this->stats->dashboard($f);
        return $this->json(['state' => $data['state'], 'total' => $data['total'], 'message' => $data['message'] ?? null, 'participation' => $data['participation'] ?? null, 'k' => $data['k']]);
    }

    public function satisfaction(Request $request): Response
    {
        $f = $this->stats->normalizeFilters($request->allQuery());
        $data = $this->stats->dashboard($f);
        return $this->json([
            'state' => $data['state'], 'total' => $data['total'], 'message' => $data['message'] ?? null, 'k' => $data['k'],
            'overall' => $data['overall'] ?? null, 'categories' => $data['categories'] ?? [], 'questions' => $data['questions'] ?? [],
            'comparison' => $data['comparison'] ?? null,
        ]);
    }

    public function questions(Request $request): Response
    {
        $surveyId = $request->int('survey_id') ?? $this->stats->defaultSurveyId();
        if (!$surveyId) {
            return $this->json(['questions' => [], 'categories' => []]);
        }
        $q = [];
        foreach ($this->stats->questionLabels($surveyId, true) as $code => $label) {
            $q[] = ['code' => $code, 'label' => $label];
        }
        $c = [];
        foreach ($this->stats->categoryLabels($surveyId) as $code => $label) {
            if ($code !== 'general') {
                $c[] = ['code' => $code, 'label' => $label];
            }
        }
        $versions = $this->db->fetchAll('SELECT id, version_number FROM survey_versions WHERE survey_id = ? ORDER BY version_number DESC', [$surveyId]);
        return $this->json(['questions' => $q, 'categories' => $c, 'versions' => $versions]);
    }

    public function suggestions(Request $request): Response
    {
        $f = $this->stats->normalizeFilters($request->allQuery());
        return $this->json(['terms' => $this->suggestions->frequentTerms($f)]);
    }

    public function sections(Request $request): Response
    {
        $courseId = $request->int('course_id');
        if (!$courseId) {
            return $this->json(['sections' => []]);
        }
        $rows = $this->db->fetchAll(
            'SELECT cs.id, cs.name, p.name AS period FROM course_sections cs JOIN academic_periods p ON p.id = cs.academic_period_id
             WHERE cs.course_id = ? AND cs.deleted_at IS NULL ORDER BY p.start_date DESC, cs.sort_order, cs.name',
            [$courseId]
        );
        return $this->json(['sections' => $rows]);
    }
}
