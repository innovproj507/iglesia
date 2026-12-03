<?php

namespace Cms\Support;

use Cms\Http\Request;

/**
 * Idioma del sitio público. El español es el idioma base (URLs sin prefijo) y el inglés vive bajo /en/….
 *
 * - Los textos de las plantillas se traducen con __('texto en español') usando lang/en.php.
 * - El contenido (páginas, entradas, eventos…) guarda su versión en inglés en postmeta: title_en, excerpt_en, content_en.
 * - Las opciones del sitio admiten una variante "{nombre}_en" (p. ej. tagline_en) que se usa automáticamente.
 */
class Locale
{
    public const DEFAULT = 'es';
    public const SUPPORTED = ['es', 'en'];

    /** Rutas que nunca llevan prefijo de idioma. */
    private const UNPREFIXED = ['/assets/', '/uploads/', '/admin', '/install', '/sitemap.xml', '/robots.txt', '/en/', '/favicon', '/apple-touch-icon', '/icon-', '/site.webmanifest'];

    private static string $current = self::DEFAULT;
    private static ?array $dictionary = null;

    public static function current(): string
    {
        return self::$current;
    }

    public static function set(string $locale): void
    {
        self::$current = in_array($locale, self::SUPPORTED, true) ? $locale : self::DEFAULT;
    }

    public static function isDefault(): bool
    {
        return self::$current === self::DEFAULT;
    }

    /**
     * Si la URL empieza por /en, activa el inglés y devuelve la petición sin el prefijo para que
     * el enrutador resuelva las mismas rutas que en español.
     */
    public static function fromRequest(Request $request): Request
    {
        $path = $request->path;

        if ($path !== '/en' && !str_starts_with($path, '/en/')) {
            self::set(self::DEFAULT);

            return $request;
        }

        $stripped = substr($path, 3) ?: '/';

        // /en/admin, /en/assets… no existen: se dejan tal cual para que respondan 404
        if ($stripped !== '/' && !self::isLocalizable($stripped)) {
            self::set(self::DEFAULT);

            return $request;
        }

        self::set('en');

        return new Request($request->method, $stripped, $request->query, $request->body, $request->server, $request->files);
    }

    /** Traduce un texto de la interfaz (la clave es el texto en español). */
    public static function translate(string $text): string
    {
        if (self::isDefault()) {
            return $text;
        }

        self::$dictionary ??= self::loadDictionary();

        return self::$dictionary[$text] ?? $text;
    }

    public static function has(string $text): bool
    {
        self::$dictionary ??= self::loadDictionary();

        return isset(self::$dictionary[$text]);
    }

    private static function loadDictionary(): array
    {
        $file = base_path('lang/' . self::$current . '.php');
        $dictionary = is_file($file) ? require $file : [];

        return apply_filters('translations', is_array($dictionary) ? $dictionary : [], self::$current);
    }

    /** URL de una ruta interna en el idioma indicado (o el actual). */
    public static function url(string $path, ?string $locale = null): string
    {
        $locale ??= self::$current;
        $path = '/' . ltrim($path, '/');

        if ($locale === self::DEFAULT || !self::isLocalizable($path)) {
            return $path;
        }

        return $path === '/' ? '/en' : '/en' . $path;
    }

    /**
     * URL absoluta de la página actual en otro idioma (selector ES | EN y etiquetas hreflang).
     * Es absoluta a propósito: localizeHtml() solo reescribe rutas que empiezan por "/".
     */
    public static function alternateUrl(string $locale): string
    {
        $https = ($_SERVER['HTTPS'] ?? '') === 'on' || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';
        $path = self::currentPath();
        [$route, $query] = array_pad(explode('?', $path, 2), 2, null);

        return ($https ? 'https' : 'http') . '://' . $host . self::url($route, $locale) . ($query ? '?' . $query : '');
    }

    /** Ruta actual (sin prefijo de idioma), útil para el selector ES | EN. */
    public static function currentPath(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $query = parse_url($uri, PHP_URL_QUERY);

        if ($path === '/en' || str_starts_with($path, '/en/')) {
            $path = substr($path, 3) ?: '/';
        }

        return $path . ($query ? '?' . $query : '');
    }

    public static function isLocalizable(string $path): bool
    {
        if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return false;
        }

        foreach (self::UNPREFIXED as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return false;
            }
        }

        return $path !== '/en';
    }

    /**
     * En inglés, convierte los enlaces internos del HTML (href="/…", action="/…") a su versión /en/…,
     * así el visitante permanece en el idioma al navegar, incluidos enlaces escritos dentro del contenido.
     */
    public static function localizeHtml(string $html): string
    {
        if (self::isDefault()) {
            return $html;
        }

        return preg_replace_callback(
            '~\b(href|action)=(["\'])(/[^"\']*)\2~i',
            function (array $m): string {
                if (!self::isLocalizable($m[3])) {
                    return $m[0];
                }

                return $m[1] . '=' . $m[2] . self::url($m[3]) . $m[2];
            },
            $html
        );
    }
}
