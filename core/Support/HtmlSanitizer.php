<?php

namespace Cms\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Limpia el HTML del contenido con una lista blanca: conserva el formato habitual
 * (párrafos, títulos, listas, enlaces, imágenes, tablas y videos de YouTube/Vimeo/Google)
 * y elimina scripts, estilos, eventos (onclick…) y enlaces "javascript:".
 */
final class HtmlSanitizer
{
    /** Etiquetas que se eliminan junto con todo su contenido. */
    private const DROP = ['script', 'style', 'noscript', 'template', 'object', 'embed', 'applet', 'form', 'input',
        'button', 'select', 'textarea', 'option', 'link', 'meta', 'base', 'svg', 'math', 'frame', 'frameset', 'title', 'head'];

    /** Etiqueta => atributos permitidos (además de los globales). */
    private const TAGS = [
        'p' => [], 'br' => [], 'hr' => [], 'div' => [], 'span' => [],
        'h1' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'del' => [], 'ins' => [],
        'small' => [], 'mark' => [], 'sub' => [], 'sup' => [], 'abbr' => [], 'cite' => [], 'q' => [],
        'blockquote' => [], 'pre' => [], 'code' => [],
        'ul' => [], 'ol' => ['start', 'type'], 'li' => [],
        'dl' => [], 'dt' => [], 'dd' => [],
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'figure' => [], 'figcaption' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tfoot' => [], 'tr' => [], 'caption' => [],
        'th' => ['colspan', 'rowspan', 'scope'], 'td' => ['colspan', 'rowspan'],
        'iframe' => ['src', 'width', 'height', 'allow', 'allowfullscreen', 'frameborder', 'loading', 'title', 'referrerpolicy'],
    ];

    private const GLOBAL_ATTRS = ['class', 'title', 'lang', 'dir'];

    private const URL_ATTRS = ['href', 'src'];

    /** Servicios que se pueden incrustar con <iframe> (solo https). */
    private const IFRAME_HOSTS = [
        'www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'player.vimeo.com',
        'docs.google.com', 'drive.google.com', 'www.google.com', 'maps.google.com', 'www.facebook.com',
    ];

    public static function clean(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="__sanitize_root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('__sanitize_root');

        if (!$root) {
            return htmlspecialchars($html, ENT_QUOTES, 'UTF-8');
        }

        self::cleanChildren($root);

        $out = '';

        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out;
    }

    private static function cleanChildren(DOMNode $node): void
    {
        // Se copia la lista porque se modifica mientras se recorre
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE || $child->nodeType === XML_CDATA_SECTION_NODE) {
                $node->removeChild($child);
                continue;
            }

            if (!$child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);
                continue;
            }

            if (!isset(self::TAGS[$tag])) {
                // Etiqueta desconocida: se quita la etiqueta pero se conserva su contenido
                self::cleanChildren($child);

                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }

                $node->removeChild($child);
                continue;
            }

            self::cleanAttributes($child, $tag);

            if ($tag === 'iframe' && !self::isAllowedIframe($child->getAttribute('src'))) {
                $node->removeChild($child);
                continue;
            }

            self::cleanChildren($child);
        }
    }

    private static function cleanAttributes(DOMElement $el, string $tag): void
    {
        $allowed = array_merge(self::GLOBAL_ATTRS, self::TAGS[$tag]);

        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->nodeName);

            if (!in_array($name, $allowed, true)) {
                $el->removeAttribute($attr->nodeName);
                continue;
            }

            if (in_array($name, self::URL_ATTRS, true) && !self::isSafeUrl($attr->nodeValue, $tag === 'img' ? ['http', 'https'] : ['http', 'https', 'mailto', 'tel'])) {
                $el->removeAttribute($attr->nodeName);
            }
        }

        if ($tag === 'a' && $el->getAttribute('target') === '_blank') {
            $el->setAttribute('rel', 'noopener noreferrer');
        }
    }

    /** Acepta rutas relativas (/…, #…, ?…) y los esquemas indicados; rechaza javascript:, data:, vbscript:, etc. */
    public static function isSafeUrl(?string $url, array $schemes = ['http', 'https', 'mailto', 'tel']): bool
    {
        // Los navegadores ignoran espacios y caracteres de control dentro del esquema ("java\nscript:")
        $normalized = strtolower(preg_replace('/[\x00-\x20\x7F]+/', '', html_entity_decode((string) $url, ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        if ($normalized === '') {
            return false;
        }

        if (!preg_match('/^([a-z][a-z0-9+.\-]*):/', $normalized, $m)) {
            return !str_starts_with($normalized, '//') || in_array('https', $schemes, true);
        }

        return in_array($m[1], $schemes, true);
    }

    private static function isAllowedIframe(string $src): bool
    {
        $parts = parse_url(trim($src));

        return ($parts['scheme'] ?? '') === 'https'
            && in_array(strtolower($parts['host'] ?? ''), self::IFRAME_HOSTS, true);
    }
}
