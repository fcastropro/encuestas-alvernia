<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Repositories\SurveyRepository;
use App\Services\DemoResponseGenerator;
use Database\Seeders\BarSurveySeeder;

/**
 * Respuestas simuladas para revisar el dashboard en DEV. Nunca disponible en producción.
 *   php bin/console dev:demo-responses --count=60 [--days=14] [--survey=slug]
 *   php bin/console dev:demo-responses --purge   (elimina solo las respuestas simuladas)
 */
final class DemoResponsesCommand extends Command
{
    public function __construct(private readonly DemoResponseGenerator $generator, private readonly SurveyRepository $surveys)
    {
    }

    public static function description(): string
    {
        return 'Genera (--count=N) o elimina (--purge) respuestas simuladas. Solo DEV';
    }

    public function handle(array $args, array $options): int
    {
        if (config('app.env') === 'production') {
            $this->error('Este comando no está disponible en producción.');
            return 1;
        }
        $slug = is_string($options['survey'] ?? null) ? $options['survey'] : BarSurveySeeder::SLUG;
        $survey = $this->surveys->findBySlug($slug);
        if (!$survey || !$survey['current_version_id']) {
            $this->error("No existe la encuesta '{$slug}' o no tiene versión publicada.");
            return 1;
        }
        $surveyId = (int) $survey['id'];

        if (!empty($options['purge'])) {
            $existing = $this->generator->count($surveyId);
            if ($existing === 0) {
                $this->info('No hay respuestas simuladas.');
                return 0;
            }
            if (!$this->confirm("Se eliminarán {$existing} respuestas SIMULADAS de '{$slug}' (las respuestas reales no se modifican). ¿Continuar?")) {
                $this->warn('Cancelado.');
                return 0;
            }
            $this->info('Respuestas simuladas eliminadas: ' . $this->generator->purge($surveyId) . '.');
            return 0;
        }

        $count = max(1, min(2000, (int) ($options['count'] ?? 60)));
        $days = max(0, min(365, (int) ($options['days'] ?? 14)));
        $created = $this->generator->generate($survey, $count, $days);
        $this->info("Respuestas simuladas creadas: {$created} (total simuladas: {$this->generator->count($surveyId)}). Elimínelas con --purge.");
        return 0;
    }
}
