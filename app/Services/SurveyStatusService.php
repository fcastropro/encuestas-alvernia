<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Reglas de estado de encuestas (validadas en backend).
 * Borrador → Programada/Activa → Cerrada → Archivada. Una encuesta programada empieza a recibir respuestas en starts_at.
 */
final class SurveyStatusService
{
    /** @var array<string, array<int, string>> */
    public const TRANSITIONS = [
        'draft' => ['scheduled', 'active', 'archived'],
        'scheduled' => ['draft', 'active', 'closed'],
        'active' => ['closed'],
        'closed' => ['active', 'archived'],
        'archived' => ['closed'],
    ];

    /** @return array{accepting: bool, reason: ?string} */
    public static function acceptance(array $survey, ?int $now = null): array
    {
        $now ??= time();
        if (!empty($survey['deleted_at']) || empty($survey['current_version_id'])) {
            return ['accepting' => false, 'reason' => 'Esta encuesta no está disponible.'];
        }
        $starts = !empty($survey['starts_at']) ? strtotime($survey['starts_at'] . ' UTC') : null;
        $ends = !empty($survey['ends_at']) ? strtotime($survey['ends_at'] . ' UTC') : null;

        switch ($survey['status']) {
            case 'active':
            case 'scheduled':
                if ($starts !== null && $now < $starts) {
                    return ['accepting' => false, 'reason' => 'Esta encuesta aún no ha comenzado. Estará disponible a partir del ' . local_datetime($survey['starts_at']) . '.'];
                }
                if ($survey['status'] === 'scheduled' && $starts === null) {
                    return ['accepting' => false, 'reason' => 'Esta encuesta aún no está disponible.'];
                }
                if ($ends !== null && $now >= $ends) {
                    return ['accepting' => false, 'reason' => 'El período para responder esta encuesta ha finalizado. ¡Gracias por tu interés!'];
                }
                return ['accepting' => true, 'reason' => null];
            case 'closed':
            case 'archived':
                return ['accepting' => false, 'reason' => 'Esta encuesta se encuentra cerrada y ya no recibe respuestas. ¡Gracias por tu interés!'];
            default:
                return ['accepting' => false, 'reason' => 'Esta encuesta aún no está disponible.'];
        }
    }

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    public static function label(string $status): string
    {
        return (string) (config('surveys.statuses')[$status] ?? $status);
    }

    public static function badgeClass(string $status): string
    {
        return match ($status) {
            'active' => 'text-bg-success',
            'scheduled' => 'text-bg-info',
            'draft' => 'text-bg-secondary',
            'closed' => 'text-bg-warning',
            'archived' => 'text-bg-dark',
            default => 'text-bg-light',
        };
    }
}
