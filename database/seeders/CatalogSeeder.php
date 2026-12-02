<?php

declare(strict_types=1);

namespace Database\Seeders;

/**
 * Catálogo provisional de niveles y cursos. Los cursos se crean INACTIVOS: la institución activa solo los reales
 * y define sus paralelos desde Administración > Cursos y paralelos.
 */
final class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $levels = [
            ['inicial', 'Educación Inicial', 1],
            ['egb', 'Educación General Básica', 2],
            ['bgu', 'Bachillerato General Unificado', 3],
        ];
        foreach ($levels as [$code, $name, $order]) {
            $this->db->execute(
                'INSERT IGNORE INTO educational_levels (code, name, sort_order, is_active) VALUES (?, ?, ?, 1)',
                [$code, $name, $order]
            );
        }

        $courses = [
            ['inicial', 'inicial_1', 'Inicial 1'],
            ['inicial', 'inicial_2', 'Inicial 2'],
            ['egb', 'egb_1', 'Primero EGB'],
            ['egb', 'egb_2', 'Segundo EGB'],
            ['egb', 'egb_3', 'Tercero EGB'],
            ['egb', 'egb_4', 'Cuarto EGB'],
            ['egb', 'egb_5', 'Quinto EGB'],
            ['egb', 'egb_6', 'Sexto EGB'],
            ['egb', 'egb_7', 'Séptimo EGB'],
            ['egb', 'egb_8', 'Octavo EGB'],
            ['egb', 'egb_9', 'Noveno EGB'],
            ['egb', 'egb_10', 'Décimo EGB'],
            ['bgu', 'bgu_1', 'Primero BGU'],
            ['bgu', 'bgu_2', 'Segundo BGU'],
            ['bgu', 'bgu_3', 'Tercero BGU'],
        ];
        $new = 0;
        foreach ($courses as $i => [$level, $code, $name]) {
            $new += $this->db->execute(
                'INSERT IGNORE INTO courses (educational_level_id, code, name, sort_order, is_active)
                 SELECT id, ?, ?, ?, 0 FROM educational_levels WHERE code = ?',
                [$code, $name, ($i + 1) * 10, $level]
            );
        }

        // Período académico vigente (régimen Sierra: septiembre a julio). Editable desde la administración.
        $year = (int) gmdate('Y');
        $month = (int) gmdate('n');
        $startYear = $month >= 9 ? $year : $year - 1;
        $name = $startYear . '-' . ($startYear + 1);
        $hasCurrent = (int) $this->db->fetchValue('SELECT COUNT(*) FROM academic_periods WHERE is_current = 1');
        $this->db->execute(
            'INSERT IGNORE INTO academic_periods (name, start_date, end_date, is_current, is_active) VALUES (?, ?, ?, ?, 1)',
            [$name, $startYear . '-09-01', ($startYear + 1) . '-07-31', $hasCurrent ? 0 : 1]
        );

        $this->log("Catálogo provisional: {$new} cursos nuevos (inactivos). Período {$name} disponible.");
    }
}
