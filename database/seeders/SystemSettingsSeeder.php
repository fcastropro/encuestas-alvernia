<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\SettingsService;

/** Inserta la configuración institucional por defecto sin sobrescribir valores existentes. */
final class SystemSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $inserted = 0;
        foreach (SettingsService::defaults() as $key => [$value, $type]) {
            $inserted += $this->db->execute(
                'INSERT IGNORE INTO system_settings (setting_key, setting_value, value_type) VALUES (?, ?, ?)',
                [$key, is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value, $type]
            );
        }
        $this->log("Configuración institucional: {$inserted} valores nuevos.");
    }
}
