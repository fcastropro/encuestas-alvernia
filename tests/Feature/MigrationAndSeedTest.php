<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Database;
use App\Services\Migrator;
use Database\Seeders\BarSurveySeeder;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\RolesPermissionsSeeder;
use Database\Seeders\SystemSettingsSeeder;
use Tests\DatabaseTestCase;

final class MigrationAndSeedTest extends DatabaseTestCase
{
    public function test_no_pending_migrations(): void
    {
        /** @var Migrator $migrator */
        $migrator = $this->app()->get(Migrator::class);
        self::assertSame([], $migrator->pending());
        self::assertNotEmpty($migrator->executed());
    }

    public function test_seeders_are_idempotent(): void
    {
        $db = $this->app()->get(Database::class);
        $rolesBefore = (int) $db->fetchValue('SELECT COUNT(*) FROM roles');
        $surveysBefore = (int) $db->fetchValue('SELECT COUNT(*) FROM surveys WHERE slug = ?', [BarSurveySeeder::SLUG]);

        foreach ([
            RolesPermissionsSeeder::class,
            SystemSettingsSeeder::class,
            CatalogSeeder::class,
            BarSurveySeeder::class,
        ] as $class) {
            $this->app()->build($class)->run();
        }

        self::assertSame($rolesBefore, (int) $db->fetchValue('SELECT COUNT(*) FROM roles'));
        self::assertSame($surveysBefore, (int) $db->fetchValue('SELECT COUNT(*) FROM surveys WHERE slug = ?', [BarSurveySeeder::SLUG]));
    }

    public function test_bar_survey_exists_with_enough_questions(): void
    {
        $db = $this->app()->get(Database::class);
        $survey = $db->fetch('SELECT id, title, status, current_version_id FROM surveys WHERE slug = ?', [BarSurveySeeder::SLUG]);
        self::assertNotNull($survey);
        self::assertNotEmpty($survey['title']);
        self::assertNotNull($survey['current_version_id']);

        $questions = (int) $db->fetchValue(
            'SELECT COUNT(*) FROM questions WHERE survey_version_id = ?',
            [(int) $survey['current_version_id']]
        );
        self::assertSame(10, $questions);
        self::assertTrue((bool) $db->fetchValue(
            'SELECT 1 FROM questions WHERE survey_version_id = ? AND code = ?',
            [(int) $survey['current_version_id'], BarSurveySeeder::MARKER_CODE]
        ));
    }

    public function test_roles_and_settings_seeded(): void
    {
        $db = $this->app()->get(Database::class);
        self::assertNotNull($db->fetchValue("SELECT id FROM roles WHERE slug = 'superadmin'"));
        self::assertGreaterThan(0, (int) $db->fetchValue('SELECT COUNT(*) FROM system_settings'));
        self::assertGreaterThan(0, (int) $db->fetchValue('SELECT COUNT(*) FROM educational_levels'));
    }
}
