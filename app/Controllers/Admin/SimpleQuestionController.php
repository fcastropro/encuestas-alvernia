<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Database;
use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\ValidationException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\SurveyRepository;
use App\Services\QuestionBuilderService;
use App\Services\SimpleResultsService;
use App\Services\SurveyVersionService;

final class SimpleQuestionController extends Controller
{
    public function __construct(
        private readonly SimpleResultsService $results,
        private readonly SurveyRepository $surveys,
        private readonly SurveyVersionService $versions,
        private readonly QuestionBuilderService $builder,
        private readonly Database $db,
    ) {
    }

    public function index(Request $request): Response
    {
        [$survey, $version, $editable, $lockReason] = $this->context();
        $structure = $this->surveys->structure((int) $version['id'], false);
        $questions = [];
        foreach ($structure['sections'] as $section) {
            foreach ($section['questions'] as $q) {
                $q['section_id'] = (int) $section['id'];
                $questions[] = $q;
            }
        }
        return $this->view('admin/questions_simple', [
            'title' => 'Preguntas',
            'survey' => $survey,
            'version' => $version,
            'questions' => $questions,
            'editable' => $editable,
            'lockReason' => $lockReason,
            'types' => [
                'single_choice' => 'Selección única',
                'multiple_choice' => 'Selección múltiple',
                'likert' => 'Escala de satisfacción',
                'long_text' => 'Texto abierto',
                'short_text' => 'Texto corto',
            ],
            'hasDraft' => $version['status'] === 'draft',
        ]);
    }

    public function store(Request $request): Response
    {
        [$survey, $version] = $this->ensureEditable();
        $sectionId = $this->primarySectionId((int) $version['id']);
        $input = $request->post();
        if (empty($input['code'])) {
            $input['code'] = 'q_' . bin2hex(random_bytes(3));
        }
        $input['is_active'] = $input['is_active'] ?? '1';
        $input['is_required'] = $input['is_required'] ?? '1';
        try {
            $id = $this->builder->saveQuestion((int) $version['id'], null, $sectionId, $input);
        } catch (ValidationException $e) {
            $this->flash('error', $e->getMessage());
            return $this->redirect('/admin/preguntas');
        }
        $this->audit('question.created', 'question', $id, 'Pregunta creada (editor simple)');
        $this->flash('success', 'Pregunta agregada.');
        return $this->redirect('/admin/preguntas#pregunta-' . $id);
    }

    public function update(Request $request): Response
    {
        $source = $this->findQuestionAny($this->routeId($request, 'questionId'));
        [, $version, $question] = $this->ensureEditableFor($source);
        $input = $request->post();
        $input['code'] = $question['code'];
        $input['type'] = $question['type'];
        $input['survey_section_id'] = $question['survey_section_id'];
        $input['is_required'] = $input['is_required'] ?? $question['is_required'];
        $input['is_active'] = $input['is_active'] ?? $question['is_active'];
        $input['allow_na'] = $input['allow_na'] ?? $question['allow_na'];
        $input['include_in_metrics'] = $input['include_in_metrics'] ?? $question['include_in_metrics'];
        $input['show_privacy_hint'] = $input['show_privacy_hint'] ?? $question['show_privacy_hint'];
        if (in_array($question['type'], QuestionBuilderService::CHOICE_TYPES, true) && empty($input['options'])) {
            $input['options'] = $this->optionsPayload((int) $question['id']);
        }
        try {
            $this->builder->saveQuestion((int) $version['id'], $question, (int) $question['survey_section_id'], $input);
        } catch (ValidationException $e) {
            $this->flash('error', $e->getMessage());
            return $this->redirect('/admin/preguntas');
        }
        $this->audit('question.updated', 'question', (int) $question['id'], 'Pregunta actualizada (editor simple)');
        $this->flash('success', 'Pregunta actualizada.');
        return $this->redirect('/admin/preguntas#pregunta-' . $question['id']);
    }

    public function move(Request $request): Response
    {
        $source = $this->findQuestionAny($this->routeId($request, 'questionId'));
        [, , $question] = $this->ensureEditableFor($source);
        $this->builder->moveQuestion($question, $request->string('direction') === 'up' ? 'up' : 'down');
        return $this->redirect('/admin/preguntas#pregunta-' . $question['id']);
    }

    public function toggle(Request $request): Response
    {
        $source = $this->findQuestionAny($this->routeId($request, 'questionId'));
        [, , $question] = $this->ensureEditableFor($source);
        $active = $this->builder->toggleQuestion($question);
        $this->flash('success', $active ? 'Pregunta activada.' : 'Pregunta desactivada.');
        return $this->redirect('/admin/preguntas#pregunta-' . $question['id']);
    }

    public function destroy(Request $request): Response
    {
        $source = $this->findQuestionAny($this->routeId($request, 'questionId'));
        [, , $question] = $this->ensureEditableFor($source);
        $this->builder->deleteQuestion($question);
        $this->audit('question.deleted', 'question', (int) $question['id'], 'Pregunta eliminada (editor simple)');
        $this->flash('success', 'Pregunta eliminada.');
        return $this->redirect('/admin/preguntas');
    }

    public function publish(Request $request): Response
    {
        $survey = $this->results->survey() ?? throw new HttpException(404, 'La encuesta no está configurada.');
        $draftId = $this->db->fetchValue(
            "SELECT id FROM survey_versions WHERE survey_id = ? AND status = 'draft' ORDER BY version_number DESC LIMIT 1",
            [(int) $survey['id']]
        );
        if (!$draftId) {
            $this->flash('info', 'No hay cambios pendientes de publicar.');
            return $this->redirect('/admin/preguntas');
        }
        $this->versions->publish($survey, (int) $draftId);
        $this->audit('survey.version_published', 'survey', (int) $survey['id'], 'Versión de preguntas publicada', ['version_id' => (int) $draftId]);
        $this->flash('success', 'Los cambios de preguntas se publicaron correctamente.');
        return $this->redirect('/admin/preguntas');
    }

    /** @return array{0: array, 1: array, 2: bool, 3: ?string} */
    private function context(): array
    {
        $survey = $this->results->survey() ?? throw new HttpException(404, 'La encuesta no está configurada.');
        $versionId = $this->versions->defaultVersionId($survey);
        $version = $versionId ? $this->db->fetch('SELECT * FROM survey_versions WHERE id = ?', [$versionId]) : null;
        if ($version === null) {
            throw new HttpException(404, 'La encuesta no tiene una versión editable.');
        }
        $state = $this->versions->editability($version);
        return [$survey, $version, $state['editable'] && can('surveys.manage'), $state['reason']];
    }

    /** @return array{0: array, 1: array} */
    private function ensureEditable(): array
    {
        [$survey, $version] = $this->ensureEditableFor(null);
        return [$survey, $version];
    }

    /**
     * @return array{0: array, 1: array, 2?: array}
     */
    private function ensureEditableFor(?array $sourceQuestion): array
    {
        $survey = $this->results->survey() ?? throw new HttpException(404, 'La encuesta no está configurada.');
        $versionId = $this->versions->defaultVersionId($survey);
        $version = $versionId ? $this->db->fetch('SELECT * FROM survey_versions WHERE id = ?', [$versionId]) : null;
        if ($version === null) {
            throw new HttpException(404, 'Versión no encontrada.');
        }
        $state = $this->versions->editability($version);
        if (!$state['editable']) {
            $newId = $this->versions->createDraft($survey, (int) $version['id'], (int) $this->user()['id'], 'Edición de preguntas');
            $this->flash('warning', 'Se creó un borrador porque la versión publicada ya tiene respuestas. Publique los cambios cuando termine.');
            $version = $this->db->fetch('SELECT * FROM survey_versions WHERE id = ?', [$newId]);
        }
        if ($sourceQuestion === null) {
            return [$survey, $version];
        }
        $question = $this->db->fetch(
            'SELECT q.*, v.survey_id FROM questions q JOIN survey_versions v ON v.id = q.survey_version_id
             WHERE q.survey_version_id = ? AND q.code = ?',
            [(int) $version['id'], $sourceQuestion['code']]
        );
        if ($question === null) {
            throw new HttpException(404, 'Pregunta no encontrada en la versión editable.');
        }
        return [$survey, $version, $question];
    }

    private function primarySectionId(int $versionId): int
    {
        $id = $this->db->fetchValue(
            'SELECT id FROM survey_sections WHERE survey_version_id = ? ORDER BY sort_order, id LIMIT 1',
            [$versionId]
        );
        if ($id) {
            return (int) $id;
        }
        return $this->builder->createSection($versionId, ['title' => 'Encuesta', 'category_key' => 'general', 'is_active' => '1']);
    }

    private function findQuestionAny(int $questionId): array
    {
        $question = $this->db->fetch(
            'SELECT q.*, v.survey_id FROM questions q JOIN survey_versions v ON v.id = q.survey_version_id
             JOIN surveys s ON s.id = v.survey_id AND s.deleted_at IS NULL WHERE q.id = ?',
            [$questionId]
        );
        return $question ?? throw new HttpException(404, 'Pregunta no encontrada.');
    }

    /** @return array<int, array<string, mixed>> */
    private function optionsPayload(int $questionId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT id, code, label, is_exclusive, is_other, is_na, is_active FROM question_options WHERE question_id = ? ORDER BY sort_order, id',
            [$questionId]
        );
        return array_map(static fn ($o) => [
            'id' => (int) $o['id'],
            'code' => $o['code'],
            'label' => $o['label'],
            'exclusive' => (int) $o['is_exclusive'] === 1,
            'other' => (int) $o['is_other'] === 1,
            'na' => (int) $o['is_na'] === 1,
            'active' => (int) $o['is_active'] === 1,
        ], $rows);
    }
}
