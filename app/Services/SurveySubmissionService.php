<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Exceptions\HttpException;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Session;
use App\Repositories\CatalogRepository;
use App\Repositories\SurveyRepository;
use App\Validators\SurveySubmissionValidator;
use PDOException;
use Throwable;

/**
 * Registro de respuestas anónimas: token de formulario de un solo uso, clave de idempotencia,
 * rate limiting sin almacenar IP, validación completa y persistencia transaccional.
 */
final class SurveySubmissionService
{
    private const SESSION_FORMS = 'survey_form_tokens';
    private const MAX_TOKENS = 10;

    public function __construct(
        private readonly Database $db,
        private readonly Session $session,
        private readonly SurveyRepository $surveys,
        private readonly CatalogRepository $catalog,
        private readonly RateLimiter $limiter,
        private readonly Logger $logger,
    ) {
    }

    public function issueFormToken(int $surveyId, int $versionId): string
    {
        $token = bin2hex(random_bytes(32));
        $tokens = (array) $this->session->get(self::SESSION_FORMS, []);
        $tokens[$token] = ['survey_id' => $surveyId, 'version_id' => $versionId, 'issued_at' => time()];
        if (count($tokens) > self::MAX_TOKENS) {
            $tokens = array_slice($tokens, -self::MAX_TOKENS, null, true);
        }
        $this->session->put(self::SESSION_FORMS, $tokens);
        return $token;
    }

    public static function idempotencyHash(int $surveyId, string $key): string
    {
        return hash('sha256', $surveyId . '|' . $key);
    }

    /** Cursos válidos para la pregunta de curso según el período de la encuesta (o el vigente). */
    public function coursesFor(array $survey): array
    {
        $periodId = $survey['academic_period_id'] !== null ? (int) $survey['academic_period_id'] : $this->catalog->currentPeriodId();
        return $this->catalog->activeCoursesWithSections($periodId);
    }

    /**
     * @param array<string, mixed> $payload {form_token, idempotency_key, answers}
     * @return array{public_id: string, duplicate: bool}
     */
    public function submit(array $survey, array $payload, Request $request, ?callable $beforeCommit = null): array
    {
        $acceptance = SurveyStatusService::acceptance($survey);
        if (!$acceptance['accepting']) {
            throw new HttpException(403, (string) $acceptance['reason']);
        }
        $surveyId = (int) $survey['id'];
        $versionId = (int) $survey['current_version_id'];

        $key = is_string($payload['idempotency_key'] ?? null) ? $payload['idempotency_key'] : '';
        if (!preg_match('/^[A-Za-z0-9-]{16,64}$/', $key)) {
            throw new HttpException(400, 'La solicitud no es válida. Recarga la página e inténtalo nuevamente.');
        }
        $idempotency = self::idempotencyHash($surveyId, $key);

        // Reintento del mismo envío (doble clic, red inestable): se responde como éxito sin duplicar.
        $existing = $this->db->fetchValue('SELECT public_id FROM survey_responses WHERE idempotency_key = ?', [$idempotency]);
        if ($existing) {
            return ['public_id' => (string) $existing, 'duplicate' => true];
        }

        $token = is_string($payload['form_token'] ?? null) ? $payload['form_token'] : '';
        $tokens = (array) $this->session->get(self::SESSION_FORMS, []);
        $info = $tokens[$token] ?? null;
        $ttl = (int) config('security.form_token_ttl', 7200);
        if (!is_array($info) || (int) $info['survey_id'] !== $surveyId || time() - (int) $info['issued_at'] > $ttl) {
            throw new HttpException(419, 'El formulario expiró o ya fue enviado. Recarga la página para responder nuevamente.');
        }
        if ((int) $info['version_id'] !== $versionId) {
            throw new HttpException(409, 'La encuesta fue actualizada mientras respondías. Recarga la página para continuar con la versión vigente.');
        }
        $elapsed = time() - (int) $info['issued_at'];
        if ($elapsed < (int) config('security.survey_min_seconds', 5)) {
            throw new HttpException(429, 'El envío fue demasiado rápido. Revisa tus respuestas y vuelve a intentarlo.');
        }

        $limits = (array) config('security.rate_limits');
        $networkOk = $this->limiter->hit('survey-ip|' . $surveyId . '|' . $request->ip(), (int) $limits['survey_submit']['max'], (int) $limits['survey_submit']['window']);
        $sessionOk = $this->limiter->hit('survey-session|' . $surveyId . '|' . $this->session->id(), (int) $limits['survey_submit_session']['max'], (int) $limits['survey_submit_session']['window']);
        if (!$networkOk || !$sessionOk) {
            throw new HttpException(429, 'Se recibieron demasiados envíos en poco tiempo. Espera unos minutos e inténtalo nuevamente.');
        }

        $structure = $this->surveys->structure($versionId);
        $answers = SurveySubmissionValidator::validate($structure, (array) ($payload['answers'] ?? []), $this->coursesFor($survey));
        if ($answers === []) {
            throw new HttpException(422, 'No se recibieron respuestas.');
        }

        try {
            $publicId = $this->persist($survey, $versionId, $idempotency, $answers, $elapsed, gmdate('Y-m-d H:i:s'), $beforeCommit);
        } catch (PDOException $e) {
            // Carrera entre dos envíos idénticos: la restricción única garantiza un solo registro.
            if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'uq_survey_responses_idempotency')) {
                $existing = $this->db->fetchValue('SELECT public_id FROM survey_responses WHERE idempotency_key = ?', [$idempotency]);
                if ($existing) {
                    return ['public_id' => (string) $existing, 'duplicate' => true];
                }
            }
            $this->logger->error('Error al guardar respuesta de encuesta', ['survey_id' => $surveyId, 'error' => $e->getMessage()]);
            throw new HttpException(500, 'No pudimos registrar tu respuesta. Inténtalo nuevamente en unos minutos.');
        } catch (Throwable $e) {
            $this->logger->error('Error al guardar respuesta de encuesta', ['survey_id' => $surveyId, 'error' => $e->getMessage()]);
            throw new HttpException(500, 'No pudimos registrar tu respuesta. Inténtalo nuevamente en unos minutos.');
        }

        unset($tokens[$token]);
        $this->session->put(self::SESSION_FORMS, $tokens);
        return ['public_id' => $publicId, 'duplicate' => false];
    }

    /**
     * Guarda una respuesta ya validada en una única transacción (respuesta, respuestas individuales y opciones).
     * @param array<int, array<string, mixed>> $answers salida de SurveySubmissionValidator::validate()
     */
    public function persist(array $survey, int $versionId, string $idempotency, array $answers, int $elapsed, string $submittedAtUtc, ?callable $beforeCommit = null): string
    {
        $publicId = self::uuid();
        $this->db->transaction(function (Database $db) use ($survey, $versionId, $idempotency, $answers, $publicId, $elapsed, $submittedAtUtc, $beforeCommit): void {
            $byCode = [];
            foreach ($answers as $a) {
                $byCode[$a['code']] = $a;
            }
            $codes = (array) config('surveys.codes');
            $responseId = $db->insert('survey_responses', [
                'public_id' => $publicId,
                'survey_id' => (int) $survey['id'],
                'survey_version_id' => $versionId,
                'idempotency_key' => $idempotency,
                'academic_period_id' => $survey['academic_period_id'] !== null ? (int) $survey['academic_period_id'] : null,
                'participant_group' => $byCode[$codes['participant_group']]['option_codes'][0] ?? null,
                'course_id' => $byCode[$codes['course']]['course_id'] ?? null,
                'course_section_id' => $byCode[$codes['course']]['course_section_id'] ?? null,
                'consumption_frequency' => $byCode[$codes['frequency']]['option_codes'][0] ?? null,
                'duration_seconds' => max(0, min($elapsed, 86400)),
                'submitted_at' => $submittedAtUtc,
            ]);
            foreach ($answers as $a) {
                $answerId = $db->insert('answers', [
                    'survey_response_id' => $responseId,
                    'survey_version_id' => $versionId,
                    'question_id' => $a['question_id'],
                    'numeric_value' => $a['numeric_value'],
                    'text_value' => $a['text_value'],
                    'is_na' => $a['is_na'],
                    'other_text' => $a['other_text'],
                    'course_id' => $a['course_id'],
                    'course_section_id' => $a['course_section_id'],
                ]);
                foreach ($a['option_ids'] as $optionId) {
                    $db->insert('answer_options', ['answer_id' => $answerId, 'question_id' => $a['question_id'], 'option_id' => $optionId]);
                }
            }
            if ($beforeCommit) {
                $beforeCommit($db, $responseId);
            }
        });
        return $publicId;
    }

    public static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
