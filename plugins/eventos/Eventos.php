<?php

namespace Plugins\Eventos;

use Cms\Admin\AdminMenu;
use Cms\Content\PostRepository;
use Cms\Content\PostTypeRegistry;
use Cms\Hooks\HookManager;
use Cms\Http\Request;
use Cms\Http\Router;
use Cms\Plugins\PluginInterface;
use Plugins\Eventos\Http\EventController;

class Eventos implements PluginInterface
{
    public const FIELDS = ['fecha', 'hora_inicio', 'hora_fin', 'lugar', 'mapa_url'];

    public function register(HookManager $hooks): void
    {
        $hooks->addAction('cms.post_types.register', function (PostTypeRegistry $registry) {
            $registry->register('evento', [
                'label' => 'Eventos',
                'label_singular' => 'Evento',
                'has_archive' => true,
                'supports' => ['title', 'editor', 'excerpt'],
                'menu_icon' => 'calendar',
            ]);
        });

        $hooks->addAction('router.routes', function (Router $router) {
            $router->get('/eventos', [EventController::class, 'archive']);
            $router->get('/eventos/{slug}', [EventController::class, 'show']);
        });

        $hooks->addAction('admin.menu', function (AdminMenu $menu) {
            $menu->register('eventos', 'Eventos', 'calendar', 'edit_posts', '/admin/posts?type=evento', null, 16);
        });

        $hooks->addAction('admin.post.edit.meta_boxes', function (array $post) {
            if ($post['post_type'] === 'evento') {
                echo view('eventos::admin/meta-box', ['meta' => app(PostRepository::class)->allMeta((int) $post['id'])]);
            }
        }, 5, 1);

        $hooks->addAction('admin.post.saved', function (int $postId, string $postType, Request $request) {
            if ($postType !== 'evento' || !$request->input('evento_present')) {
                return;
            }

            $posts = app(PostRepository::class);

            foreach (self::FIELDS as $field) {
                $posts->setMeta($postId, $field, trim((string) $request->input($field, '')));
            }
        }, 10, 3);
    }

    /** Evento con sus datos (fecha, horas, lugar) y textos listos para mostrar. */
    public static function present(array $post): array
    {
        $meta = app(PostRepository::class)->allMeta((int) $post['id']);
        $event = $post;

        foreach (self::FIELDS as $field) {
            $event[$field] = $meta[$field] ?? '';
        }

        $ts = $event['fecha'] ? strtotime($event['fecha']) : false;
        $english = locale() === 'en';
        $months = $english
            ? ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec']
            : ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        $days = $english
            ? ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday']
            : ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];

        $event['day'] = $ts ? date('j', $ts) : '';
        $event['month'] = $ts ? $months[(int) date('n', $ts) - 1] : '';
        $event['long_date'] = $ts ? ucfirst($days[(int) date('w', $ts)]) . ', ' . format_date($event['fecha']) : __('Fecha por confirmar');
        $event['time'] = trim(self::time($event['hora_inicio']) . ($event['hora_fin'] ? ' – ' . self::time($event['hora_fin']) : ''));
        $event['calendar_url'] = $ts ? self::googleCalendarUrl($event) : null;

        return $event;
    }

    /**
     * Reuniones de cada semana, tomadas de los horarios de Ajustes
     * ("Título | hora | Todos los domingos · lugar"). Se repiten en el calendario según los días que nombran.
     */
    public static function weekly(): array
    {
        $dayNames = [
            0 => ['domingo', 'sunday'], 1 => ['lunes', 'monday'], 2 => ['martes', 'tuesday'],
            3 => ['miércoles', 'miercoles', 'wednesday'], 4 => ['jueves', 'thursday'],
            5 => ['viernes', 'friday'], 6 => ['sábado', 'sabado', 'saturday'],
        ];
        $items = [];

        foreach (option_array('service_times') as $line) {
            $parts = array_map('trim', explode('|', (string) $line));
            [$title, $time, $when] = $parts + ['', '', ''];
            [$daysText, $place] = array_map('trim', explode('·', $when, 2)) + ['', ''];
            $lower = mb_strtolower($daysText);
            $days = array_keys(array_filter($dayNames, function (array $names) use ($lower) {
                foreach ($names as $name) {
                    if (str_contains($lower, $name)) {
                        return true;
                    }
                }

                return false;
            }));

            if ($title === '' || !$days) {
                continue;
            }

            $items[] = [
                'title' => $title,
                'time' => $time,
                'place' => $place,
                'days' => $days,
                'sort' => self::minutes($time),
                'icon' => self::icon($title . ' ' . $place),
                'kind' => 'weekly',
            ];
        }

        return $items;
    }

    /** Ícono según el tipo de actividad (para el calendario). */
    public static function icon(string $text): string
    {
        $text = mb_strtolower($text);
        $map = [
            'video' => ['virtual', 'zoom', 'online', 'en línea', 'live'],
            'book' => ['clase', 'bíblic', 'biblic', 'estudio', 'bible', 'class', 'study', 'escuela', 'school'],
            'cross' => ['culto', 'adoración', 'adoracion', 'worship', 'service', 'cena del señor', 'santa cena'],
            'pray' => ['oración', 'oracion', 'prayer', 'vigilia'],
            'users' => ['joven', 'juvenil', 'youth', 'jóvenes', 'damas', 'caballeros', 'women', 'men', 'familia', 'family', 'niños', 'children'],
            'food' => ['almuerzo', 'comida', 'cena', 'desayuno', 'lunch', 'dinner', 'breakfast', 'convivio'],
        ];

        foreach ($map as $icon => $words) {
            foreach ($words as $word) {
                if (str_contains($text, $word)) {
                    return $icon;
                }
            }
        }

        return 'calendar';
    }

    /** Minutos desde medianoche de la primera hora de un texto ("9:30 – 10:25 AM", "19:00"); sirve para ordenar. */
    public static function minutes(string $text): int
    {
        if (!preg_match('/(\d{1,2})(?::(\d{2}))?/', $text, $m)) {
            return 24 * 60;
        }

        $hour = (int) $m[1];
        $after = substr($text, strpos($text, $m[0]));

        if (preg_match('/\b(AM|PM|MD|a\.?\s?m\.?|p\.?\s?m\.?)/i', $after, $period)) {
            $p = strtolower($period[1][0]);
            $hour = $p === 'p' && $hour < 12 ? $hour + 12 : ($p === 'a' && $hour === 12 ? 0 : $hour);
        }

        return $hour * 60 + (int) ($m[2] ?? 0);
    }

    private static function time(string $value): string
    {
        return $value !== '' && ($ts = strtotime($value)) ? strtolower(date('g:i a', $ts)) : '';
    }

    private static function googleCalendarUrl(array $e): string
    {
        $date = date('Ymd', strtotime($e['fecha']));
        $start = $e['hora_inicio'] ? $date . 'T' . date('His', strtotime($e['hora_inicio'])) : $date;
        $end = $e['hora_fin'] ? $date . 'T' . date('His', strtotime($e['hora_fin'])) : ($e['hora_inicio'] ? $date . 'T' . date('His', strtotime($e['hora_inicio']) + 7200) : date('Ymd', strtotime($e['fecha'] . ' +1 day')));

        return 'https://calendar.google.com/calendar/render?' . http_build_query([
            'action' => 'TEMPLATE',
            'text' => $e['title'],
            'dates' => $start . '/' . $end,
            'ctz' => date_default_timezone_get(),
            'location' => $e['lugar'] ?: option('address', ''),
            'details' => trim(strip_tags((string) ($e['excerpt'] ?: ''))),
        ]);
    }

    public function activate(): void
    {
    }

    public function deactivate(): void
    {
    }

    public function uninstall(): void
    {
    }
}
