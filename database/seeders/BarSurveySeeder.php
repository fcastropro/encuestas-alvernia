<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\SurveyDefinitionImporter;
use App\Services\SurveyVersionService;

/**
 * Encuesta simplificada de satisfacción del bar para padres de familia.
 * Idempotente: si ya existe la versión con código child_consumes no recrea la estructura.
 * Si hay una versión antigua con respuestas, publica una nueva versión sin alterar el histórico.
 */
final class BarSurveySeeder extends Seeder
{
    public const SLUG = 'satisfaccion-bar';
    public const MARKER_CODE = 'child_consumes';

    public function run(): void
    {
        $survey = $this->db->fetch('SELECT * FROM surveys WHERE slug = ? AND deleted_at IS NULL', [self::SLUG]);
        $definition = self::definition();

        if ($survey === null) {
            $periodId = $this->db->fetchValue('SELECT id FROM academic_periods WHERE is_current = 1 LIMIT 1');
            $definition['academic_period_id'] = $periodId ? (int) $periodId : null;
            $definition['status'] = config('app.env') === 'production' ? 'draft' : 'active';
            $id = (new SurveyDefinitionImporter($this->db))->import($definition);
            $count = (int) $this->db->fetchValue(
                'SELECT COUNT(*) FROM questions q JOIN surveys s ON s.current_version_id = q.survey_version_id WHERE s.id = ?',
                [$id]
            );
            $this->log("Encuesta de padres creada (id {$id}, {$count} preguntas, estado {$definition['status']}).");
            return;
        }

        $this->updateMetadata((int) $survey['id'], $definition);

        $currentVersionId = $survey['current_version_id'] ? (int) $survey['current_version_id'] : null;
        if ($currentVersionId && $this->versionHasMarker($currentVersionId)) {
            $this->log('La encuesta "' . self::SLUG . '" ya tiene la versión de padres; metadatos actualizados.');
            return;
        }

        // ¿Existe un borrador con la nueva estructura?
        $draftId = $this->db->fetchValue(
            "SELECT id FROM survey_versions WHERE survey_id = ? AND status = 'draft' ORDER BY version_number DESC LIMIT 1",
            [(int) $survey['id']]
        );
        if ($draftId && $this->versionHasMarker((int) $draftId)) {
            (new SurveyVersionService($this->db))->publish($survey, (int) $draftId);
            $this->log('Versión de padres en borrador publicada.');
            return;
        }
        if ($draftId) {
            // Borrador antiguo sin la estructura de padres: no lo reutilizamos; se informa.
            $this->log('Existe un borrador sin la estructura de padres. Publíquelo o elimínelo antes de continuar, o use survey:seed-bar tras resolverlo.');
            return;
        }

        $versions = new SurveyVersionService($this->db);
        $versionId = $versions->createDraft($survey, null, null, 'Encuesta simplificada para padres de familia');
        (new SurveyDefinitionImporter($this->db))->importSections($versionId, $definition['sections']);
        $problems = $versions->validateStructure($versionId);
        if ($problems !== []) {
            throw new \RuntimeException('No se pudo publicar la versión de padres: ' . implode(' ', $problems));
        }
        $versions->publish($survey, $versionId);
        $count = (int) $this->db->fetchValue('SELECT COUNT(*) FROM questions WHERE survey_version_id = ?', [$versionId]);
        $this->log("Nueva versión de padres publicada (version_id {$versionId}, {$count} preguntas). Histórico anterior conservado.");
    }

    /** @param array<string, mixed> $definition */
    private function updateMetadata(int $surveyId, array $definition): void
    {
        $this->db->update('surveys', [
            'title' => $definition['title'],
            'description' => $definition['description'] ?? null,
            'objective' => $definition['objective'] ?? null,
            'welcome_message' => $definition['welcome_message'] ?? null,
            'thank_you_message' => $definition['thank_you_message'] ?? null,
            'series_key' => $definition['series_key'] ?? 'bar',
        ], ['id' => $surveyId]);
    }

    private function versionHasMarker(int $versionId): bool
    {
        return (bool) $this->db->fetchValue(
            'SELECT 1 FROM questions WHERE survey_version_id = ? AND code = ? LIMIT 1',
            [$versionId, self::MARKER_CODE]
        );
    }

    /** @return array<string, mixed> */
    public static function definition(): array
    {
        $whenConsumes = [['question' => 'child_consumes', 'option' => 'no', 'operator' => 'not_selected']];
        $likert = static fn (string $code, string $number, string $text): array => [
            'code' => $code,
            'number' => $number,
            'text' => $text,
            'type' => 'likert',
            'required' => true,
            'allow_na' => true,
            'metrics' => 1,
            'conditions' => $whenConsumes,
        ];

        return [
            'slug' => self::SLUG,
            'series_key' => 'bar',
            'title' => 'Encuesta de satisfacción del bar – Colegio Alvernia',
            'description' => 'Padres de familia',
            'objective' => 'Conocer la opinión de los padres de familia sobre el servicio del bar del Colegio Alvernia.',
            'welcome_message' => 'Estimados padres de familia, queremos conocer su opinión sobre el servicio del bar del Colegio Alvernia. Sus respuestas nos ayudarán a mejorar la calidad de los alimentos y la atención. Esta encuesta es anónima y solo le tomará unos minutos.',
            'thank_you_message' => "¡Gracias por compartir su opinión!\n\nSu respuesta ha sido registrada correctamente y contribuirá a mejorar el servicio del bar del Colegio Alvernia.",
            'version_status' => 'published',
            'version_notes' => 'Versión simplificada para padres de familia',
            'sections' => [
                [
                    'title' => 'Encuesta',
                    'category_key' => 'general',
                    'description' => null,
                    'questions' => [
                        [
                            'code' => 'child_consumes',
                            'number' => '1',
                            'type' => 'single_choice',
                            'required' => true,
                            'text' => '¿Su hijo/a consume productos del bar del colegio?',
                            'options' => [
                                ['code' => 'frequent', 'label' => 'Sí, frecuentemente'],
                                ['code' => 'occasionally', 'label' => 'Ocasionalmente'],
                                ['code' => 'no', 'label' => 'No'],
                            ],
                        ],
                        $likert('food_quality', '2', '¿Qué tan satisfecho está con la calidad de los alimentos que ofrece el bar?'),
                        $likert('food_variety', '3', '¿Qué tan satisfecho está con la variedad de alimentos y bebidas?'),
                        $likert('prices_ok', '4', '¿Qué tan satisfecho está con los precios de los productos?'),
                        $likert('healthy_options', '5', '¿Qué tan satisfecho está con las opciones de alimentación saludable?'),
                        $likert('hygiene', '6', '¿Qué tan satisfecho está con la higiene y limpieza del bar?'),
                        $likert('staff_attention', '7', '¿Qué tan satisfecho está con la atención que recibe su hijo/a?'),
                        $likert('overall_satisfaction', '8', 'En general, ¿qué tan satisfecho está con el servicio del bar?'),
                        [
                            'code' => 'improvement_areas',
                            'number' => '9',
                            'type' => 'multiple_choice',
                            'required' => true,
                            'text' => '¿Qué aspectos considera que deberían mejorar en el bar?',
                            'help' => 'Puede seleccionar varias opciones. "Ninguno, estoy satisfecho" no se combina con otras.',
                            'options' => [
                                ['code' => 'quality', 'label' => 'Calidad de los alimentos'],
                                ['code' => 'variety', 'label' => 'Variedad de productos'],
                                ['code' => 'prices', 'label' => 'Precios'],
                                ['code' => 'healthy', 'label' => 'Opciones saludables'],
                                ['code' => 'hygiene', 'label' => 'Higiene y limpieza'],
                                ['code' => 'attention', 'label' => 'Atención'],
                                ['code' => 'none', 'label' => 'Ninguno, estoy satisfecho', 'exclusive' => true],
                                ['code' => 'other', 'label' => 'Otros', 'other' => true],
                            ],
                        ],
                        [
                            'code' => 'additional_suggestions',
                            'number' => '10',
                            'type' => 'long_text',
                            'required' => false,
                            'max_length' => 500,
                            'privacy_hint' => true,
                            'text' => '¿Tiene alguna sugerencia para mejorar el servicio del bar?',
                        ],
                    ],
                ],
            ],
        ];
    }
}
