<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use Throwable;

final class SettingsService
{
    /** @var array<string, mixed>|null */
    private ?array $cache = null;

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, array{0: mixed, 1: string}> */
    public static function defaults(): array
    {
        return [
            'institution_name' => ['Colegio Alvernia', 'string'],
            'system_name' => ['Encuestas Institucionales', 'string'],
            'logo_path' => ['', 'string'],
            'color_primary' => ['#0b2545', 'color'],
            'color_secondary' => ['#13315c', 'color'],
            'color_accent' => ['#8da9c4', 'color'],
            'color_background' => ['#f3f5f8', 'color'],
            'welcome_text' => ['Bienvenido a la plataforma de encuestas institucionales del Colegio Alvernia. Tu opinión nos ayuda a mejorar.', 'text'],
            'thank_you_text' => ["¡Gracias por compartir tu opinión!\n\nTu respuesta ha sido registrada correctamente.", 'text'],
            'privacy_notice' => [self::defaultPrivacyNotice(), 'text'],
            'privacy_notice_reviewed' => ['0', 'bool'],
            'min_group_size' => ['5', 'int'],
            'retention_months' => ['36', 'int'],
            'semaphore' => [[90, 80, 70, 60], 'json'],
            'previous_participation_warning' => ['1', 'bool'],
        ];
    }

    public static function defaultPrivacyNotice(): string
    {
        return "BORRADOR SUJETO A REVISIÓN DE LA INSTITUCIÓN.\n\n"
            . "Responsable: Colegio Alvernia.\n\n"
            . "Finalidad: evaluar y mejorar los servicios institucionales a partir de la opinión de la comunidad educativa.\n\n"
            . "Datos tratados: la encuesta es anónima. No solicitamos nombres, números de cédula, correos electrónicos ni teléfonos. "
            . "Solo registramos el grupo de la comunidad educativa, el curso y paralelo (únicamente estudiantes) y las respuestas a la encuesta. "
            . "No almacenamos de forma permanente direcciones IP ni huellas de dispositivos.\n\n"
            . "Comentarios abiertos: te pedimos no incluir nombres ni información personal de estudiantes, docentes o trabajadores. "
            . "Los comentarios son revisados y depurados antes de su uso en reportes.\n\n"
            . "Acceso: los resultados solo son consultados por personal administrativo autorizado y se presentan de forma agregada. "
            . "No se muestran estadísticas de grupos con menos de cinco participantes.\n\n"
            . "Conservación: las respuestas se conservan durante el período configurado por la institución y luego se eliminan o anonimizan.\n\n"
            . "Derechos: puedes consultar a la institución sobre el tratamiento de la información conforme a la Ley Orgánica de Protección de Datos Personales del Ecuador.";
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }
        $values = [];
        foreach (self::defaults() as $key => [$value, $type]) {
            $values[$key] = $type === 'json' ? $value : self::cast((string) $value, $type);
        }
        try {
            foreach ($this->db->fetchAll('SELECT setting_key, setting_value, value_type FROM system_settings') as $row) {
                $values[$row['setting_key']] = self::cast((string) $row['setting_value'], (string) $row['value_type']);
            }
        } catch (Throwable) {
            // Base de datos no disponible o sin migrar: se usan los valores por defecto.
        }
        return $this->cache = $values;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function set(string $key, mixed $value, ?int $userId = null): void
    {
        $type = self::defaults()[$key][1] ?? 'string';
        $stored = match ($type) {
            'json' => json_encode($value, JSON_UNESCAPED_UNICODE),
            'bool' => $value ? '1' : '0',
            default => (string) $value,
        };
        $this->db->execute(
            'INSERT INTO system_settings (setting_key, setting_value, value_type, updated_by) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), value_type = VALUES(value_type), updated_by = VALUES(updated_by)',
            [$key, $stored, $type, $userId]
        );
        $this->cache = null;
    }

    public function minGroupSize(): int
    {
        return max(3, (int) $this->get('min_group_size', config('surveys.min_group_size', 5)));
    }

    private static function cast(string $value, string $type): mixed
    {
        return match ($type) {
            'int' => (int) $value,
            'bool' => $value === '1' || $value === 'true',
            'json' => json_decode($value, true),
            default => $value,
        };
    }

    public function flush(): void
    {
        $this->cache = null;
    }
}
