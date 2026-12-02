<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Controllers\Controller;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\SurveyRepository;
use App\Services\SurveyStatusService;
use App\Services\SurveySubmissionService;

final class SurveyController extends Controller
{
    private const THANKS_FLASH = 'survey_thanks';

    public function __construct(
        private readonly SurveyRepository $surveys,
        private readonly SurveySubmissionService $submissions,
    ) {
    }

    public static function participationCookie(int $surveyId): string
    {
        return 'alv_sp_' . $surveyId;
    }

    public function show(Request $request): Response
    {
        $survey = $this->surveys->findBySlug((string) $request->route('slug'));
        if ($survey === null || $survey['status'] === 'draft') {
            throw new HttpException(404, 'La encuesta solicitada no existe o no está disponible.');
        }
        $acceptance = SurveyStatusService::acceptance($survey);
        if (!$acceptance['accepting']) {
            return $this->view('surveys/unavailable', ['title' => $survey['title'], 'survey' => $survey, 'reason' => $acceptance['reason']]);
        }
        $versionId = (int) $survey['current_version_id'];
        return $this->view('surveys/show', [
            'title' => $survey['title'],
            'survey' => $survey,
            'versionId' => $versionId,
            'structure' => $this->surveys->structure($versionId),
            'courses' => $this->submissions->coursesFor($survey),
            'formToken' => $this->submissions->issueFormToken((int) $survey['id'], $versionId),
            'previouslyAnswered' => setting('previous_participation_warning', true) && $request->cookie(self::participationCookie((int) $survey['id'])) === '1',
            'preview' => false,
        ]);
    }

    public function submit(Request $request): Response
    {
        $survey = $this->surveys->findBySlug((string) $request->route('slug'));
        if ($survey === null || $survey['status'] === 'draft') {
            throw new HttpException(404, 'La encuesta solicitada no existe o no está disponible.');
        }
        $result = $this->submissions->submit($survey, $request->post(), $request);

        $this->session()->flash(self::THANKS_FLASH, ['survey_id' => (int) $survey['id']]);
        $days = (int) config('security.participation_cookie_days', 120);
        return $this->json(['ok' => true, 'redirect' => '/encuesta/gracias', 'duplicate' => $result['duplicate']])
            ->cookie(self::participationCookie((int) $survey['id']), '1', [
                'expires' => time() + $days * 86400,
                'path' => '/encuesta',
                'secure' => $request->isSecure() || (bool) config('session.secure'),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
    }

    public function thanks(Request $request): Response
    {
        $flash = $this->session()->getFlash(self::THANKS_FLASH);
        if (!is_array($flash) || empty($flash['survey_id'])) {
            return $this->redirect('/');
        }
        $survey = $this->surveys->find((int) $flash['survey_id']);
        if ($survey === null) {
            return $this->redirect('/');
        }
        return $this->view('surveys/thanks', ['title' => '¡Gracias por participar!', 'survey' => $survey]);
    }
}
