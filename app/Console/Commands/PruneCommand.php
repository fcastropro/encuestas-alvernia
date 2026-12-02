<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Core\Database;
use App\Services\RateLimiter;
use App\Services\SettingsService;

/**
 * Depura datos técnicos temporales y aplica el período de conservación configurado.
 * Programar diariamente (cron / Azure WebJob): php bin/console maintenance:prune
 * La eliminación de respuestas por conservación requiere --responses (operación destructiva explícita).
 */
final class PruneCommand extends Command
{
    public function __construct(
        private readonly Database $db,
        private readonly RateLimiter $limiter,
        private readonly SettingsService $settings,
    ) {
    }

    public static function description(): string
    {
        return 'Depura intentos de acceso, rate limits y logs antiguos (--responses aplica la conservación)';
    }

    public function handle(array $args, array $options): int
    {
        $retention = (array) config('storage.retention');
        $attempts = $this->db->execute(
            'DELETE FROM login_attempts WHERE attempted_at < ?',
            [gmdate('Y-m-d H:i:s', time() - (int) $retention['login_attempts_hours'] * 3600)]
        );
        $limits = $this->limiter->prune();
        $logs = 0;
        foreach (glob(storage_path('logs/app-*.log')) ?: [] as $file) {
            if (filemtime($file) < time() - (int) $retention['logs_days'] * 86400) {
                $logs += (int) unlink($file);
            }
        }
        $this->info("Intentos de acceso depurados: {$attempts}. Rate limits expirados: {$limits}. Logs eliminados: {$logs}.");

        if (!empty($options['responses'])) {
            $months = max(1, (int) $this->settings->get('retention_months', 36));
            $cutoff = gmdate('Y-m-d H:i:s', strtotime("-{$months} months"));
            if (!$this->confirm("Se eliminarán las respuestas anteriores a {$cutoff} UTC. ¿Continuar?")) {
                $this->warn('Cancelado.');
                return 0;
            }
            $deleted = $this->db->execute('DELETE FROM survey_responses WHERE submitted_at < ?', [$cutoff]);
            $this->info("Respuestas eliminadas por conservación: {$deleted}.");
        }
        return 0;
    }
}
