<?php

declare(strict_types=1);

namespace App\Helpers;

use DateTimeImmutable;
use DateTimeZone;

final class DateHelper
{
    public static function localZone(): DateTimeZone
    {
        return new DateTimeZone((string) config('app.timezone', 'America/Guayaquil'));
    }

    public static function nowUtc(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    public static function toLocal(string $utc): DateTimeImmutable
    {
        return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(self::localZone());
    }

    /** Convierte una fecha/hora local (formulario) a UTC para almacenamiento. */
    public static function localToUtc(?string $local): ?string
    {
        if ($local === null || trim($local) === '') {
            return null;
        }
        try {
            $dt = new DateTimeImmutable($local, self::localZone());
        } catch (\Exception) {
            return null;
        }
        return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /** Valor para input datetime-local a partir de UTC. */
    public static function utcToInput(?string $utc): string
    {
        if ($utc === null || $utc === '') {
            return '';
        }
        return self::toLocal($utc)->format('Y-m-d\TH:i');
    }

    /** Rango UTC [inicio, fin) correspondiente a un día local (filtros por fecha). */
    public static function localDateStartUtc(string $date): ?string
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }
        return self::localToUtc($date . ' 00:00:00');
    }

    public static function localDateEndUtc(string $date): ?string
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }
        $dt = new DateTimeImmutable($date . ' 00:00:00', self::localZone());
        return $dt->modify('+1 day')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /** Desplazamiento de la zona local en formato "+HH:MM" para CONVERT_TZ sin tablas de zonas. */
    public static function localOffset(): string
    {
        return (new DateTimeImmutable('now', self::localZone()))->format('P');
    }
}
