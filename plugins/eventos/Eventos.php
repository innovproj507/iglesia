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
        $months = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        $days = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];

        $event['day'] = $ts ? date('j', $ts) : '';
        $event['month'] = $ts ? $months[(int) date('n', $ts) - 1] : '';
        $event['long_date'] = $ts ? ucfirst($days[(int) date('w', $ts)]) . ', ' . format_date($event['fecha']) : 'Fecha por confirmar';
        $event['time'] = trim(self::time($event['hora_inicio']) . ($event['hora_fin'] ? ' – ' . self::time($event['hora_fin']) : ''));
        $event['calendar_url'] = $ts ? self::googleCalendarUrl($event) : null;

        return $event;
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
