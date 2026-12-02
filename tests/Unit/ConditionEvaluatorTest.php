<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ConditionEvaluator;
use PHPUnit\Framework\TestCase;

final class ConditionEvaluatorTest extends TestCase
{
    public function test_all_visible_without_conditions(): void
    {
        $structure = [
            'sections' => [
                [
                    'id' => 1,
                    'conditions' => [],
                    'questions' => [
                        ['id' => 10, 'is_active' => 1, 'conditions' => []],
                        ['id' => 11, 'is_active' => 1, 'conditions' => []],
                    ],
                ],
            ],
        ];
        $result = ConditionEvaluator::evaluate($structure, []);
        self::assertTrue($result['sections'][1]);
        self::assertTrue($result['questions'][10]);
        self::assertTrue($result['questions'][11]);
    }

    public function test_inactive_question_hidden(): void
    {
        $structure = [
            'sections' => [
                [
                    'id' => 1,
                    'conditions' => [],
                    'questions' => [
                        ['id' => 10, 'is_active' => 0, 'conditions' => []],
                    ],
                ],
            ],
        ];
        $result = ConditionEvaluator::evaluate($structure, []);
        self::assertFalse($result['questions'][10]);
    }

    public function test_selected_condition_shows_dependent_question(): void
    {
        $structure = [
            'sections' => [
                [
                    'id' => 1,
                    'conditions' => [],
                    'questions' => [
                        ['id' => 10, 'is_active' => 1, 'conditions' => []],
                        [
                            'id' => 11,
                            'is_active' => 1,
                            'conditions' => [
                                ['depends_on' => 10, 'option_id' => 100, 'operator' => 'selected'],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $hidden = ConditionEvaluator::evaluate($structure, [10 => [999]]);
        self::assertFalse($hidden['questions'][11]);

        $shown = ConditionEvaluator::evaluate($structure, [10 => [100]]);
        self::assertTrue($shown['questions'][11]);
    }

    public function test_not_selected_condition(): void
    {
        $structure = [
            'sections' => [
                [
                    'id' => 1,
                    'conditions' => [],
                    'questions' => [
                        ['id' => 10, 'is_active' => 1, 'conditions' => []],
                        [
                            'id' => 11,
                            'is_active' => 1,
                            'conditions' => [
                                ['depends_on' => 10, 'option_id' => 50, 'operator' => 'not_selected'],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $whenSelected = ConditionEvaluator::evaluate($structure, [10 => [50]]);
        self::assertFalse($whenSelected['questions'][11]);

        $whenOther = ConditionEvaluator::evaluate($structure, [10 => [51]]);
        self::assertTrue($whenOther['questions'][11]);
    }

    public function test_hidden_parent_does_not_satisfy_dependent(): void
    {
        // Sección oculta => sus respuestas no cuentan para condiciones posteriores.
        $structure = [
            'sections' => [
                [
                    'id' => 1,
                    'conditions' => [
                        ['depends_on' => 99, 'option_id' => 1, 'operator' => 'selected'],
                    ],
                    'questions' => [
                        ['id' => 10, 'is_active' => 1, 'conditions' => []],
                    ],
                ],
                [
                    'id' => 2,
                    'conditions' => [],
                    'questions' => [
                        [
                            'id' => 20,
                            'is_active' => 1,
                            'conditions' => [
                                ['depends_on' => 10, 'option_id' => 5, 'operator' => 'selected'],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $result = ConditionEvaluator::evaluate($structure, [
            10 => [5], // respuesta presente pero sección 1 oculta => no es efectiva
            99 => [2],
        ]);
        self::assertFalse($result['sections'][1]);
        self::assertFalse($result['questions'][10]);
        self::assertFalse($result['questions'][20]);
    }
}
