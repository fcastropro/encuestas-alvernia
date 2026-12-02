<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Database;
use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\ValidationException;
use App\Core\Request;
use App\Core\Response;
use App\Helpers\Text;
use App\Repositories\CatalogRepository;
use App\Repositories\SurveyRepository;
use App\Services\SurveyStatusService;
use App\Services\SurveySubmissionService;
use App\Services\SurveyVersionService;
use App\Validators\FormValidator;

final class SurveyController extends Controller
{
    private const LABELS = [
        'title' => 'Título', 'slug' => 'Identificador para la URL', 'series_key' => 'Serie', 'description' => 'Descripción',
        'objective' => 'Objetivo', 'welcome_message' => 'Mensaje de bienvenida', 'thank_you_message' => 'Mensaje de agradecimiento',
        'academic_period_id' => 'Período académico', 'starts_at' => 'Fecha de inicio', 'ends_at' => 'Fecha de cierre',
    ];

    public function __construct(
        private readonly Database $db,
        private readonly SurveyRepository $surveys,
        private readonly SurveyVersionService $versions,
        private readonly CatalogRepository $catalog,
        private readonly SurveySubmissionService $submissions,
    ) {
    }

    public function index(Request $request): Response
    {
        $status = $request->string('estado');
        $list = array_values(array_filter(
            $this->surveys->all(),
            static fn ($s) => $status === '' ? $s['status'] !== 'archived' : $s['status'] === $status
        ));
        return $this->view('admin/surveys/index', [
            'title' => $request->string('vista') === 'preguntas' ? 'Secciones y preguntas' : 'Encuestas',
            'surveys' => $list,
            'status' => $status,
            'builderMode' => $request->string('vista') === 'preguntas',
        ]);
    }

    public function create(): Response
    {
        return $this->view('admin/surveys/form', [
            'title' => 'Nueva encuesta',
            'survey' => null,
            'periods' => $this->catalog->periods(),
            'slugLocked' => false,
        ]);
    }

    public function store(Request $request): Response
    {
        $data = $this->validated($request, null);
        $user = $this->user();
        $id = $this->db->transaction(function () use ($data, $user): int {
            $id = $this->db->insert('surveys', $data + ['status' => 'draft', 'created_by' => $user['id'], 'updated_by' => $user['id']]);
            $this->db->insert('survey_versions', ['survey_id' => $id, 'version_number' => 1, 'status' => 'draft', 'created_by' => $user['id']]);
            return $id;
        });
        $this->audit('survey.created', 'survey', $id, "Encuesta creada: {$data['title']}");
        $this->flash('success', 'Encuesta creada como borrador. Agrega secciones y preguntas, luego publica la versión.');
        return $this->redirect("/admin/encuestas/{$id}/preguntas");
    }

    public function show(Request $request): Response
    {
        $survey = $this->findSurvey($request);
        $versions = $this->surveys->versions((int) $survey['id']);
        return $this->view('admin/surveys/show', [
            'title' => $survey['title'],
            'survey' => $survey,
            'versions' => $versions,
            'hasDraft' => (bool) array_filter($versions, static fn ($v) => $v['status'] === 'draft'),
            'responses' => $this->surveys->responsesCount((int) $survey['id']),
            'acceptance' => SurveyStatusService::acceptance($survey),
            'transitions' => SurveyStatusService::TRANSITIONS[$survey['status']] ?? [],
            'period' => $survey['academic_period_id'] ? $this->db->fetchValue('SELECT name FROM academic_periods WHERE id = ?', [$survey['academic_period_id']]) : null,
            'publicUrl' => public_url('/encuesta/' . $survey['slug']),
        ]);
    }

    public function edit(Request $request): Response
    {
        $survey = $this->findSurvey($request);
        return $this->view('admin/surveys/form', [
            'title' => 'Editar encuesta',
            'survey' => $survey,
            'periods' => $this->catalog->periods(),
            'slugLocked' => $this->surveys->responsesCount((int) $survey['id']) > 0,
        ]);
    }

    public function update(Request $request): Response
    {
        $survey = $this->findSurvey($request);
        $data = $this->validated($request, $survey);
        if ($this->surveys->responsesCount((int) $survey['id']) > 0) {
            // La URL ya pudo difundirse mediante QR: no se cambia cuando existen respuestas.
            $data['slug'] = $survey['slug'];
        }
        $changes = [];
        foreach ($data as $key => $value) {
            if ((string) $survey[$key] !== (string) $value) {
                $changes[] = $key;
            }
        }
        $this->db->update('surveys', $data + ['updated_by' => $this->user()['id']], ['id' => (int) $survey['id']]);
        $this->audit('survey.updated', 'survey', (int) $survey['id'], "Encuesta actualizada: {$data['title']}", ['fields' => $changes]);
        $this->flash('success', 'Encuesta actualizada.');
        return $this->redirect('/admin/encuestas/' . $survey['id']);
    }

    public function destroy(Request $request): Response
    {
        $survey = $this->findSurvey($request);
        $responses = $this->surveys->responsesCount((int) $survey['id']);
        if ($responses > 0) {
            $this->flash('error', "La encuesta tiene {$responses} respuesta(s): no puede eliminarse. Ciérrala o archívala para conservar el histórico.");
            return $this->redirect('/admin/encuestas/' . $survey['id']);
        }
        if (!in_array($survey['status'], ['draft', 'archived'], true)) {
            $this->flash('error', 'Solo se pueden eliminar encuestas en borrador o archivadas.');
            return $this->redirect('/admin/encuestas/' . $survey['id']);
        }
        $this->db->update('surveys', ['deleted_at' => gmdate('Y-m-d H:i:s'), 'updated_by' => $this->user()['id']], ['id' => (int) $survey['id']]);
        $this->audit('survey.deleted', 'survey', (int) $survey['id'], "Encuesta eliminada (borrado lógico): {$survey['title']}");
        $this->flash('success', 'Encuesta eliminada.');
        return $this->redirect('/admin/encuestas');
    }

    public function duplicate(Request $request): Response
    {
        $survey = $this->findSurvey($request);
        $newId = $this->versions->duplicateSurvey($survey, (int) $this->user()['id']);
        $this->audit('survey.duplicated', 'survey', $newId, "Encuesta duplicada desde #{$survey['id']}", ['source_id' => (int) $survey['id']]);
        $this->flash('success', 'Encuesta duplicada como borrador. Revisa el título, el identificador de URL y las fechas.');
        return $this->redirect("/admin/encuestas/{$newId}/editar");
    }

    public function changeStatus(Request $request): Response
    {
        $survey = $this->findSurvey($request);
        $to = $request->string('status');
        $from = (string) $survey['status'];
        if (!SurveyStatusService::canTransition($from, $to)) {
            $this->flash('error', 'Cambio de estado no permitido: ' . SurveyStatusService::label($from) . ' → ' . SurveyStatusService::label($to !== '' ? $to : '?') . '.');
            return $this->redirect('/admin/encuestas/' . $survey['id']);
        }
        if (in_array($to, ['active', 'scheduled'], true)) {
            if (!$survey['current_version_id']) {
                $this->flash('error', 'Publica una versión de la encuesta antes de activarla o programarla.');
                return $this->redirect('/admin/encuestas/' . $survey['id']);
            }
            if ($to === 'scheduled' && !$survey['starts_at']) {
                $this->flash('error', 'Para programar la encuesta define primero la fecha de inicio.');
                return $this->redirect('/admin/encuestas/' . $survey['id'] . '/editar');
            }
            if ($survey['ends_at'] && strtotime($survey['ends_at'] . ' UTC') <= time()) {
                $this->flash('error', 'La fecha de cierre ya pasó. Actualízala antes de activar la encuesta.');
                return $this->redirect('/admin/encuestas/' . $survey['id'] . '/editar');
            }
            if ($to === 'active' && !setting('privacy_notice_reviewed', false)) {
                $this->flash('warning', 'Recuerda: el aviso de privacidad sigue marcado como borrador pendiente de revisión institucional.');
            }
        }
        $this->db->update('surveys', ['status' => $to, 'updated_by' => $this->user()['id']], ['id' => (int) $survey['id']]);
        $this->audit('survey.status_changed', 'survey', (int) $survey['id'], 'Estado: ' . SurveyStatusService::label($from) . ' → ' . SurveyStatusService::label($to), ['from' => $from, 'to' => $to]);
        $this->flash('success', 'Estado actualizado a ' . SurveyStatusService::label($to) . '.');
        return $this->redirect('/admin/encuestas/' . $survey['id']);
    }

    public function newVersion(Request $request): Response
    {
        $survey = $this->findSurvey($request);
        $versionId = $this->versions->createDraft($survey, $survey['current_version_id'] ? (int) $survey['current_version_id'] : null, (int) $this->user()['id'], $request->string('notes') ?: null);
        $number = $this->db->fetchValue('SELECT version_number FROM survey_versions WHERE id = ?', [$versionId]);
        $this->audit('survey.version_created', 'survey', (int) $survey['id'], "Nueva versión en borrador v{$number}", ['version_id' => $versionId]);
        $this->flash('success', "Versión v{$number} creada en borrador a partir de la versión vigente. Los cambios no afectan las respuestas existentes.");
        return $this->redirect('/admin/encuestas/' . $survey['id'] . '/preguntas?version=' . $versionId);
    }

    public function publishVersion(Request $request): Response
    {
        $survey = $this->findSurvey($request);
        $versionId = $this->routeId($request, 'versionId');
        try {
            $this->versions->publish($survey, $versionId);
        } catch (HttpException $e) {
            $this->flash('error', $e->getMessage());
            return $this->redirect('/admin/encuestas/' . $survey['id'] . '/preguntas?version=' . $versionId);
        }
        $number = $this->db->fetchValue('SELECT version_number FROM survey_versions WHERE id = ?', [$versionId]);
        $this->audit('survey.version_published', 'survey', (int) $survey['id'], "Versión v{$number} publicada", ['version_id' => $versionId]);
        $this->flash('success', "Versión v{$number} publicada. Las nuevas respuestas usarán esta versión.");
        return $this->redirect('/admin/encuestas/' . $survey['id']);
    }

    public function preview(Request $request): Response
    {
        $survey = $this->findSurvey($request);
        $versionId = $request->int('version') ?? $this->versions->defaultVersionId($survey);
        if (!$versionId || !$this->db->fetchValue('SELECT 1 FROM survey_versions WHERE id = ? AND survey_id = ?', [$versionId, (int) $survey['id']])) {
            $this->flash('error', 'La encuesta todavía no tiene una versión para previsualizar.');
            return $this->redirect('/admin/encuestas/' . $survey['id']);
        }
        return $this->view('surveys/show', [
            'title' => 'Vista previa: ' . $survey['title'],
            'survey' => $survey,
            'versionId' => $versionId,
            'structure' => $this->surveys->structure($versionId),
            'courses' => $this->submissions->coursesFor($survey),
            'formToken' => '',
            'previouslyAnswered' => false,
            'preview' => true,
        ]);
    }

    public function responses(Request $request): Response
    {
        return $this->redirect('/admin/respuestas?survey_id=' . $this->findSurvey($request)['id']);
    }

    public function statistics(Request $request): Response
    {
        return $this->redirect('/admin/estadisticas?survey_id=' . $this->findSurvey($request)['id']);
    }

    private function findSurvey(Request $request): array
    {
        $survey = $this->surveys->find($this->routeId($request));
        if ($survey === null) {
            $this->notFound('La encuesta no existe.');
        }
        return $survey;
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?array $survey): array
    {
        $input = $request->post();
        if (trim((string) ($input['slug'] ?? '')) === '' && !empty($input['title'])) {
            $input['slug'] = mb_substr(Text::slug((string) $input['title']), 0, 120);
        }
        $data = FormValidator::validate($input, [
            'title' => 'required|max:200',
            'slug' => 'required|slug|max:120',
            'series_key' => 'nullable|code|max:60',
            'description' => 'nullable|text|max:2000',
            'objective' => 'nullable|text|max:2000',
            'welcome_message' => 'nullable|text|max:5000',
            'thank_you_message' => 'nullable|text|max:3000',
            'academic_period_id' => 'nullable|int',
            'starts_at' => 'nullable|datetime',
            'ends_at' => 'nullable|datetime',
        ], self::LABELS);
        $errors = [];
        $dup = $this->db->fetchValue('SELECT id FROM surveys WHERE slug = ?' . ($survey ? ' AND id <> ?' : ''), $survey ? [$data['slug'], (int) $survey['id']] : [$data['slug']]);
        if ($dup) {
            $errors['slug'] = 'Ya existe otra encuesta con ese identificador de URL.';
        }
        if ($data['academic_period_id'] && !$this->db->fetchValue('SELECT 1 FROM academic_periods WHERE id = ?', [$data['academic_period_id']])) {
            $errors['academic_period_id'] = 'El período académico no existe.';
        }
        if ($data['starts_at'] && $data['ends_at'] && $data['ends_at'] <= $data['starts_at']) {
            $errors['ends_at'] = 'La fecha de cierre debe ser posterior a la fecha de inicio.';
        }
        if ($errors !== []) {
            throw new ValidationException($errors, 'Revisa los campos marcados.');
        }
        return $data;
    }
}
