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

final class QuestionController extends Controller
{
    public function __construct(
        private readonly Database $db,
        private readonly SurveyRepository $surveys,
        private readonly SurveyVersionService $versions,
        private readonly QuestionBuilderService $builder,
    ) {
    }

    /** Constructor visual de secciones y preguntas de una versión. */
    public function index(Request $request): Response
    {
        $survey = $this->surveys->find($this->routeId($request)) ?? $this->notFound('La encuesta no existe.');
        $versionId = $request->int('version') ?? $this->versions->defaultVersionId($survey);
        $version = $versionId ? $this->db->fetch('SELECT * FROM survey_versions WHERE id = ? AND survey_id = ?', [$versionId, (int) $survey['id']]) : null;
        if ($version === null) {
            $this->notFound('Versión no encontrada.');
        }
        $state = $this->versions->editability($version);
        return $this->view('admin/questions/index', [
            'title' => 'Secciones y preguntas',
            'survey' => $survey,
            'version' => $version,
            'versionsList' => $this->surveys->versions((int) $survey['id']),
            'structure' => $this->surveys->structure((int) $version['id'], false),
            'editable' => $state['editable'] && can('surveys.manage'),
            'lockReason' => $state['reason'],
            'versionResponses' => $state['responses'],
            'sources' => $this->builder->conditionSources((int) $version['id']),
            'categories' => QuestionBuilderService::categoryOptions(),
            'types' => (array) config('surveys.question_types'),
            'hasDraft' => (bool) $this->db->fetchValue("SELECT 1 FROM survey_versions WHERE survey_id = ? AND status = 'draft'", [(int) $survey['id']]),
        ]);
    }

    public function create(Request $request): Response
    {
        $section = $this->findSection($request);
        $this->versions->assertEditable((int) $section['survey_version_id']);
        return $this->form($section, null);
    }

    public function store(Request $request): Response
    {
        $section = $this->findSection($request);
        $id = $this->builder->saveQuestion((int) $section['survey_version_id'], null, (int) $section['id'], $request->post());
        $this->audit('question.created', 'question', $id, 'Pregunta creada: ' . $request->string('text'), ['survey_id' => (int) $section['survey_id'], 'version_id' => (int) $section['survey_version_id']]);
        $this->flash('success', 'Pregunta creada.');
        return $this->redirect($this->builderUrl($section, $id));
    }

    public function edit(Request $request): Response
    {
        $question = $this->findQuestion($request);
        $this->versions->assertEditable((int) $question['survey_version_id']);
        $section = $this->db->fetch('SELECT s.*, v.survey_id FROM survey_sections s JOIN survey_versions v ON v.id = s.survey_version_id WHERE s.id = ?', [(int) $question['survey_section_id']]);
        return $this->form($section, $question);
    }

    public function update(Request $request): Response
    {
        $question = $this->findQuestion($request);
        $this->builder->saveQuestion((int) $question['survey_version_id'], $question, (int) $question['survey_section_id'], $request->post());
        $this->audit('question.updated', 'question', (int) $question['id'], 'Pregunta actualizada: ' . $request->string('text'), ['code' => $request->string('code')]);
        $this->flash('success', 'Pregunta actualizada.');
        return $this->redirect($this->builderUrl($question, (int) $question['id']));
    }

    public function destroy(Request $request): Response
    {
        $question = $this->findQuestion($request);
        $this->builder->deleteQuestion($question);
        $this->audit('question.deleted', 'question', (int) $question['id'], 'Pregunta eliminada: ' . $question['text'], ['code' => $question['code']]);
        $this->flash('success', 'Pregunta eliminada.');
        return $this->redirect($this->builderUrl($question));
    }

    public function move(Request $request): Response
    {
        $question = $this->findQuestion($request);
        $this->builder->moveQuestion($question, $request->string('direction') === 'up' ? 'up' : 'down');
        $this->audit('question.moved', 'question', (int) $question['id'], 'Pregunta reordenada: ' . $question['code']);
        return $this->redirect($this->builderUrl($question, (int) $question['id']));
    }

    public function toggle(Request $request): Response
    {
        $question = $this->findQuestion($request);
        $active = $this->builder->toggleQuestion($question);
        $this->audit($active ? 'question.activated' : 'question.deactivated', 'question', (int) $question['id'], ($active ? 'Pregunta activada: ' : 'Pregunta desactivada: ') . $question['code']);
        $this->flash('success', $active ? 'Pregunta activada.' : 'Pregunta desactivada: no se mostrará en el formulario.');
        return $this->redirect($this->builderUrl($question, (int) $question['id']));
    }

    private function form(array $section, ?array $question): Response
    {
        $versionId = (int) $section['survey_version_id'];
        $structure = $this->surveys->structure($versionId, false);
        $current = $question ? ($structure['questions'][(int) $question['id']] ?? null) : null;
        // Para el formulario se incluyen también preguntas inactivas (structure con activeOnly=false).
        if ($question && $current === null) {
            foreach ($structure['sections'] as $s) {
                foreach ($s['questions'] as $q) {
                    if ($q['id'] === (int) $question['id']) {
                        $current = $q;
                    }
                }
            }
        }
        return $this->view('admin/questions/form', [
            'title' => $question ? 'Editar pregunta' : 'Nueva pregunta',
            'survey' => $this->surveys->find((int) $section['survey_id']),
            'section' => $section,
            'question' => $current,
            'sections' => $structure['sections'],
            'sources' => $this->builder->conditionSources($versionId),
            'types' => (array) config('surveys.question_types'),
            'reserved' => QuestionBuilderService::RESERVED_CODES,
        ]);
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

    private function findQuestion(Request $request): array
    {
        $question = $this->db->fetch(
            'SELECT q.*, v.survey_id FROM questions q JOIN survey_versions v ON v.id = q.survey_version_id
             JOIN surveys sv ON sv.id = v.survey_id AND sv.deleted_at IS NULL WHERE q.id = ?',
            [$this->routeId($request, 'questionId')]
        );
        return $question ?? $this->notFound('Pregunta no encontrada.');
    }

    private function builderUrl(array $row, ?int $questionId = null): string
    {
        return '/admin/encuestas/' . (int) $row['survey_id'] . '/preguntas?version=' . (int) $row['survey_version_id'] . ($questionId ? "#pregunta-{$questionId}" : '');
    }
}
