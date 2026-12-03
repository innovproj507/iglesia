<?php

namespace Cms\Support;

/**
 * Límite de intentos por clave (p. ej. IP + correo), guardado en storage/cache/throttle.
 * No depende de la sesión, así que un robot que no guarda cookies también queda limitado.
 */
final class Throttle
{
    /** ¿Ya se alcanzó el máximo de intentos dentro de la ventana? */
    public static function tooMany(string $key, int $max, int $seconds): bool
    {
        return count(self::hits($key, $seconds)) >= $max;
    }

    /** Registra un intento. */
    public static function hit(string $key, int $seconds): void
    {
        $hits = self::hits($key, $seconds);
        $hits[] = time();
        @file_put_contents(self::file($key), json_encode($hits), LOCK_EX);
    }

    public static function clear(string $key): void
    {
        @unlink(self::file($key));
    }

    /** Segundos que faltan para poder intentar de nuevo. */
    public static function retryAfter(string $key, int $seconds): int
    {
        $hits = self::hits($key, $seconds);

        return $hits ? max(1, min($hits) + $seconds - time()) : 0;
    }

    public static function ip(): string
    {
        // Solo REMOTE_ADDR: las cabeceras X-Forwarded-For las puede inventar cualquiera
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    private static function hits(string $key, int $seconds): array
    {
        $file = self::file($key);
        $hits = is_file($file) ? (json_decode((string) @file_get_contents($file), true) ?: []) : [];

        return array_values(array_filter($hits, fn ($t) => is_int($t) && $t > time() - $seconds));
    }

    private static function file(string $key): string
    {
        $dir = base_path('storage/cache/throttle');

        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        return $dir . '/' . sha1($key) . '.json';
    }
}
