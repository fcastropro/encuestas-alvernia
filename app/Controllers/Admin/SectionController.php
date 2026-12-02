<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\SurveyRepository;
use App\Services\QuestionBuilderService;
use App\Services\SurveyVersionService;

final class SectionController extends Controller
{
    public function __construct(
        private readonly Database $db,
        private readonly SurveyRepository $surveys,
        private readonly SurveyVersionService $versions,
        private readonly QuestionBuilderService $builder,
    ) {
    }

    public function store(Request $request): Response
    {
        $survey = $this->surveys->find($this->routeId($request)) ?? $this->notFound('La encuesta no existe.');
        $versionId = $request->int('version_id') ?? 0;
        if (!$this->db->fetchValue('SELECT 1 FROM survey_versions WHERE id = ? AND survey_id = ?', [$versionId, (int) $survey['id']])) {
            $this->notFound('Versión no encontrada.');
        }
        $id = $this->builder->createSection($versionId, $request->post());
        $this->audit('section.created', 'survey_section', $id, 'Sección creada: ' . $request->string('title'), ['survey_id' => (int) $survey['id'], 'version_id' => $versionId]);
        $this->flash('success', 'Sección creada.');
        return $this->redirect($this->builderUrl((int) $survey['id'], $versionId, $id));
    }

    public function update(Request $request): Response
    {
        $section = $this->findSection($request);
        $this->builder->updateSection($section, $request->post());
        $this->audit('section.updated', 'survey_section', (int) $section['id'], 'Sección actualizada: ' . $request->string('title'));
        $this->flash('success', 'Sección actualizada.');
        return $this->redirect($this->builderUrl((int) $section['survey_id'], (int) $section['survey_version_id'], (int) $section['id']));
    }

    public function destroy(Request $request): Response
    {
        $section = $this->findSection($request);
        $this->builder->deleteSection($section);
        $this->audit('section.deleted', 'survey_section', (int) $section['id'], 'Sección eliminada: ' . $section['title']);
        $this->flash('success', 'Sección eliminada junto con sus preguntas.');
        return $this->redirect($this->builderUrl((int) $section['survey_id'], (int) $section['survey_version_id']));
    }

    public function move(Request $request): Response
    {
        $section = $this->findSection($request);
        $this->builder->moveSection($section, $request->string('direction') === 'up' ? 'up' : 'down');
        $this->audit('section.moved', 'survey_section', (int) $section['id'], 'Sección reordenada: ' . $section['title']);
        return $this->redirect($this->builderUrl((int) $section['survey_id'], (int) $section['survey_version_id'], (int) $section['id']));
    }

    private function findSection(Request $request): array
    {
        $section = $this->db->fetch(
            'SELECT s.*, v.survey_id FROM survey_sections s JOIN survey_versions v ON v.id = s.survey_version_id
             JOIN surveys sv ON sv.id = v.survey_id AND sv.deleted_at IS NULL WHERE s.id = ?',
            [$this->routeId($request, 'sectionId')]
        );
        return $section ?? $this->notFound('Sección no encontrada.');
    }

    private function builderUrl(int $surveyId, int $versionId, ?int $sectionId = null): string
    {
        return "/admin/encuestas/{$surveyId}/preguntas?version={$versionId}" . ($sectionId ? "#seccion-{$sectionId}" : '');
    }
}
