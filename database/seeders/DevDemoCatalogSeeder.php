<?php

declare(strict_types=1);

namespace Database\Seeders;

use RuntimeException;

/**
 * SOLO DESARROLLO: activa todos los cursos provisionales y crea paralelos A y B en el período vigente
 * para poder probar la pregunta de curso. No se ejecuta en producción.
 */
final class DevDemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        if (config('app.env') === 'production') {
            throw new RuntimeException('DevDemoCatalogSeeder no puede ejecutarse en producción.');
        }
        $periodId = (int) $this->db->fetchValue('SELECT id FROM academic_periods WHERE is_current = 1 LIMIT 1');
        if ($periodId === 0) {
            throw new RuntimeException('No existe un período académico vigente.');
        }
        $this->db->execute('UPDATE courses SET is_active = 1 WHERE deleted_at IS NULL');
        $created = 0;
        foreach ($this->db->fetchColumn('SELECT id FROM courses WHERE deleted_at IS NULL') as $courseId) {
            foreach (['A' => 1, 'B' => 2] as $name => $order) {
                $created += $this->db->execute(
                    'INSERT IGNORE INTO course_sections (course_id, academic_period_id, name, sort_order, is_active) VALUES (?, ?, ?, ?, 1)',
                    [(int) $courseId, $periodId, $name, $order]
                );
            }
        }
        $this->log("DEV: cursos activados y {$created} paralelos creados.");
    }
}
