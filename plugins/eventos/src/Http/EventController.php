<?php

namespace Plugins\Eventos\Http;

use Cms\Content\PostRepository;
use Cms\Database\Connection;
use Cms\Http\Request;
use Cms\Http\Response;
use Cms\Menus\MenuRepository;
use Cms\Themes\View;
use Plugins\Eventos\Eventos;

class EventController
{
    public function __construct(
        private View $view,
        private PostRepository $posts,
        private Connection $connection,
        private MenuRepository $menus,
    ) {
    }

    public function archive(Request $request): Response
    {
        $today = date('Y-m-d');
        $events = array_map(
            fn ($post) => Eventos::present($post),
            $this->connection->medoo()->select('posts', '*', ['post_type' => 'evento', 'status' => 'published'])
        );

        $upcoming = array_values(array_filter($events, fn ($e) => $e['fecha'] === '' || $e['fecha'] >= $today));
        usort($upcoming, fn ($a, $b) => [$a['fecha'] ?: '9999', $a['hora_inicio']] <=> [$b['fecha'] ?: '9999', $b['hora_inicio']]);

        $past = array_values(array_filter($events, fn ($e) => $e['fecha'] !== '' && $e['fecha'] < $today));
        usort($past, fn ($a, $b) => $b['fecha'] <=> $a['fecha']);

        return Response::html($this->view->render('eventos::archive', array_merge($this->sharedData(), [
            'upcoming' => $upcoming,
            'past' => array_slice($past, 0, 6),
        ])));
    }

    public function show(Request $request): Response
    {
        $post = $this->posts->findBySlug('evento', (string) $request->param('slug'));

        if (!$post || $post['status'] !== 'published') {
            return Response::notFound();
        }

        $event = Eventos::present($post);
        $event['content'] = apply_filters('the_content', $event['content'] ?? '', $post);

        return Response::html($this->view->render('eventos::single', array_merge($this->sharedData(), [
            'event' => $event,
            'isPast' => $event['fecha'] !== '' && $event['fecha'] < date('Y-m-d'),
        ])));
    }

    private function sharedData(): array
    {
        $primaryMenu = $this->menus->findByLocation('primary');
        $footerMenu = $this->menus->findByLocation('footer');

        return [
            'siteTitle' => option('site_title', 'Iglesia CMS'),
            'tagline' => option('tagline', ''),
            'serviceTimes' => option_array('service_times'),
            'socialLinks' => option_array('social_links'),
            'primaryMenuItems' => $primaryMenu ? $this->menus->items((int) $primaryMenu['id']) : [],
            'footerMenuItems' => $footerMenu ? $this->menus->items((int) $footerMenu['id']) : [],
        ];
    }
}
