<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\SurveyDefinitionImporter;

/**
 * Encuesta inicial de satisfacción del servicio del bar. Idempotente: si el slug existe no modifica nada,
 * preservando la integridad de versiones publicadas y sus respuestas.
 */
final class BarSurveySeeder extends Seeder
{
    public const SLUG = 'satisfaccion-bar';

    public function run(): void
    {
        if ($this->db->fetchValue('SELECT id FROM surveys WHERE slug = ?', [self::SLUG])) {
            $this->log('La encuesta "' . self::SLUG . '" ya existe; no se modifica.');
            return;
        }
        $periodId = $this->db->fetchValue('SELECT id FROM academic_periods WHERE is_current = 1 LIMIT 1');
        $definition = self::definition();
        $definition['academic_period_id'] = $periodId ? (int) $periodId : null;
        // En producción se crea como borrador para revisar el aviso de privacidad antes de publicar.
        $definition['status'] = config('app.env') === 'production' ? 'draft' : 'active';

        $id = (new SurveyDefinitionImporter($this->db))->import($definition);
        $count = (int) $this->db->fetchValue(
            'SELECT COUNT(*) FROM questions q JOIN surveys s ON s.current_version_id = q.survey_version_id WHERE s.id = ?',
            [$id]
        );
        $this->log("Encuesta del bar creada (id {$id}, {$count} preguntas, estado {$definition['status']}).");
    }

    /** @return array<string, mixed> */
    public static function definition(): array
    {
        $notNever = [['question' => 'consumption_frequency', 'option' => 'never', 'operator' => 'not_selected']];
        $likert = static fn (string $code, string $number, string $text): array => [
            'code' => $code, 'number' => $number, 'text' => $text, 'type' => 'likert',
            'required' => true, 'allow_na' => true, 'metrics' => 1,
        ];

        return [
            'slug' => self::SLUG,
            'series_key' => 'bar',
            'title' => 'Encuesta de satisfacción del servicio del bar – Colegio Alvernia',
            'description' => 'Encuesta anónima sobre la calidad de los productos, atención, higiene, precios y satisfacción general con el servicio del bar.',
            'objective' => 'Conocer la percepción de estudiantes, docentes, personal administrativo y padres de familia respecto a la calidad de los productos, atención, higiene, precios y satisfacción general con el servicio del bar.',
            'welcome_message' => "¡Tu opinión es importante!\n\nQueremos conocer tu experiencia con el servicio del bar del Colegio Alvernia. Tus respuestas nos ayudarán a identificar oportunidades de mejora y brindar un mejor servicio a nuestra comunidad educativa.\n\nEsta encuesta es anónima. No solicitaremos información personal que permita identificarte. Los resultados serán utilizados exclusivamente para evaluar y mejorar el servicio.\n\nResponde con sinceridad. ¡Gracias por participar!",
            'thank_you_message' => "¡Gracias por compartir tu opinión!\n\nTu respuesta ha sido registrada correctamente y contribuirá a mejorar el servicio del bar del Colegio Alvernia.\n\nTu participación es muy importante para nosotros.",
            'version_status' => 'published',
            'sections' => [
                [
                    'title' => 'Información general',
                    'description' => 'Cuéntanos brevemente quién eres dentro de la comunidad educativa. No te pediremos datos personales.',
                    'questions' => [
                        [
                            'code' => 'participant_group', 'number' => '1', 'type' => 'single_choice', 'required' => true,
                            'text' => '¿A qué grupo de la comunidad educativa perteneces?',
                            'options' => [
                                ['code' => 'student', 'label' => 'Estudiante'],
                                ['code' => 'teacher', 'label' => 'Docente'],
                                ['code' => 'administrative', 'label' => 'Personal administrativo'],
                                ['code' => 'parent', 'label' => 'Padre, madre o representante'],
                            ],
                        ],
                        [
                            'code' => 'course', 'number' => '2', 'type' => 'course_section', 'required' => true,
                            'text' => '¿A qué curso perteneces?',
                            'help' => 'Selecciona tu curso y paralelo.',
                            'conditions' => [['question' => 'participant_group', 'option' => 'student', 'operator' => 'selected']],
                        ],
                        [
                            'code' => 'consumption_frequency', 'number' => '3', 'type' => 'single_choice', 'required' => true,
                            'text' => '¿Con qué frecuencia consumes productos del bar del colegio?',
                            'options' => [
                                ['code' => 'daily', 'label' => 'Todos los días'],
                                ['code' => 'three_four_week', 'label' => 'De 3 a 4 veces por semana'],
                                ['code' => 'one_two_week', 'label' => 'De 1 a 2 veces por semana'],
                                ['code' => 'occasionally', 'label' => 'Ocasionalmente'],
                                ['code' => 'never', 'label' => 'Nunca'],
                            ],
                        ],
                        [
                            'code' => 'non_consumption_reasons', 'number' => '3.1', 'type' => 'multiple_choice', 'required' => true,
                            'text' => '¿Cuál es el principal motivo por el que no consumes productos del bar?',
                            'help' => 'Puedes seleccionar más de una opción.',
                            'conditions' => [['question' => 'consumption_frequency', 'option' => 'never', 'operator' => 'selected']],
                            'options' => [
                                ['code' => 'home_food', 'label' => 'Prefiero llevar alimentos desde casa'],
                                ['code' => 'high_prices', 'label' => 'Considero que los precios son elevados'],
                                ['code' => 'no_liked_products', 'label' => 'No encuentro productos de mi agrado'],
                                ['code' => 'few_healthy', 'label' => 'No encuentro suficientes opciones saludables'],
                                ['code' => 'long_lines', 'label' => 'Las filas son demasiado largas'],
                                ['code' => 'dietary_restrictions', 'label' => 'Tengo restricciones alimentarias'],
                                ['code' => 'no_opportunity', 'label' => 'No tengo oportunidad de utilizar el bar'],
                                ['code' => 'other', 'label' => 'Otro motivo', 'other' => true],
                            ],
                        ],
                    ],
                ],
                [
                    'title' => 'Calidad de los productos',
                    'category_key' => 'productos',
                    'conditions' => $notNever,
                    'questions' => [
                        $likert('product_taste', '4', '¿Qué tan satisfecho estás con el sabor de los alimentos que ofrece el bar?'),
                        $likert('product_freshness', '5', '¿Qué tan satisfecho estás con la frescura de los productos?'),
                        $likert('product_variety', '6', '¿Qué tan satisfecho estás con la variedad de alimentos y bebidas disponibles?'),
                        $likert('portion_size', '7', '¿Qué tan satisfecho estás con el tamaño de las porciones?'),
                        $likert('healthy_options', '8', '¿Qué tan satisfecho estás con la disponibilidad de alimentos saludables?'),
                        $likert('food_temperature', '9', '¿Qué tan satisfecho estás con la temperatura de los alimentos que deben servirse calientes o fríos?'),
                    ],
                ],
                [
                    'title' => 'Atención y servicio',
                    'category_key' => 'atencion',
                    'conditions' => $notNever,
                    'questions' => [
                        $likert('staff_kindness', '10', '¿Qué tan satisfecho estás con la amabilidad y el respeto del personal del bar?'),
                        $likert('service_speed', '11', '¿Qué tan satisfecho estás con la rapidez de atención?'),
                        $likert('queue_organization', '12', '¿Qué tan satisfecho estás con la organización de las filas durante los recreos?'),
                        $likert('product_availability', '13', '¿Qué tan satisfecho estás con la disponibilidad de productos al momento de realizar tu compra?'),
                    ],
                ],
                [
                    'title' => 'Higiene y limpieza',
                    'category_key' => 'higiene',
                    'description' => 'Estas preguntas evalúan tu percepción y no sustituyen una inspección sanitaria.',
                    'conditions' => $notNever,
                    'questions' => [
                        $likert('facility_cleanliness', '14', '¿Qué tan satisfecho estás con la limpieza de las instalaciones del bar?'),
                        $likert('staff_hygiene', '15', '¿Qué tan satisfecho estás con la higiene que observas en el personal que manipula y entrega los alimentos?'),
                        $likert('food_presentation', '16', '¿Qué tan satisfecho estás con la limpieza y presentación de los alimentos que recibes?'),
                    ],
                ],
                [
                    'title' => 'Precios',
                    'category_key' => 'precios',
                    'conditions' => $notNever,
                    'questions' => [
                        $likert('prices', '17', '¿Qué tan satisfecho estás con los precios de los productos del bar?'),
                        $likert('price_quality', '18', '¿Qué tan satisfecho estás con la relación entre el precio y la calidad de los alimentos?'),
                    ],
                ],
                [
                    'title' => 'Satisfacción general y oportunidades de mejora',
                    'category_key' => 'general',
                    'questions' => [
                        $likert('overall_satisfaction', '19', 'En general, ¿qué tan satisfecho estás con el servicio del bar del Colegio Alvernia?') + ['conditions' => $notNever],
                        [
                            'code' => 'recommendation', 'number' => '20', 'type' => 'single_choice', 'required' => true,
                            'text' => '¿Recomendarías consumir los productos del bar del colegio?',
                            'conditions' => $notNever,
                            'options' => [
                                ['code' => 'yes', 'label' => 'Sí'],
                                ['code' => 'maybe', 'label' => 'Tal vez'],
                                ['code' => 'no', 'label' => 'No'],
                                ['code' => 'cannot_evaluate', 'label' => 'No puedo evaluarlo', 'na' => true],
                            ],
                        ],
                        [
                            'code' => 'improvement_areas', 'number' => '21', 'type' => 'multiple_choice', 'required' => true,
                            'text' => '¿Qué aspectos consideras que debería mejorar el bar?',
                            'help' => 'Puedes seleccionar varias opciones. "Ninguno, estoy satisfecho" no se puede combinar con otras.',
                            'conditions' => $notNever,
                            'options' => [
                                ['code' => 'taste', 'label' => 'Sabor de los alimentos'],
                                ['code' => 'freshness', 'label' => 'Frescura de los productos'],
                                ['code' => 'variety', 'label' => 'Variedad del menú'],
                                ['code' => 'healthy', 'label' => 'Opciones saludables'],
                                ['code' => 'portions', 'label' => 'Tamaño de las porciones'],
                                ['code' => 'presentation', 'label' => 'Presentación de los alimentos'],
                                ['code' => 'prices', 'label' => 'Precios'],
                                ['code' => 'speed', 'label' => 'Rapidez de atención'],
                                ['code' => 'kindness', 'label' => 'Amabilidad del personal'],
                                ['code' => 'queues', 'label' => 'Organización de las filas'],
                                ['code' => 'hygiene', 'label' => 'Limpieza e higiene'],
                                ['code' => 'availability', 'label' => 'Disponibilidad de productos'],
                                ['code' => 'none', 'label' => 'Ninguno, estoy satisfecho', 'exclusive' => true],
                                ['code' => 'other', 'label' => 'Otro', 'other' => true],
                            ],
                        ],
                        [
                            'code' => 'menu_suggestions', 'number' => '22', 'type' => 'long_text', 'required' => false,
                            'max_length' => 500, 'privacy_hint' => true,
                            'text' => '¿Qué alimentos, bebidas o productos te gustaría que se incorporen al menú del bar?',
                        ],
                        [
                            'code' => 'additional_suggestions', 'number' => '23', 'type' => 'long_text', 'required' => false,
                            'max_length' => 1000, 'privacy_hint' => true,
                            'text' => '¿Tienes alguna sugerencia adicional para mejorar el servicio del bar?',
                        ],
                    ],
                ],
            ],
        ];
    }
}
