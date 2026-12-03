<?php

namespace Cms\Admin\Controllers;

use Cms\Admin\AdminMenu;
use Cms\Auth\AuthManager;
use Cms\Content\PostRepository;
use Cms\Content\PostTypeRegistry;
use Cms\Http\Request;
use Cms\Http\Response;
use Cms\Support\HtmlSanitizer;
use Cms\Themes\View;

class PostsController extends AdminController
{
    public function __construct(
        View $view,
        AuthManager $auth,
        AdminMenu $adminMenu,
        private PostRepository $posts,
        private PostTypeRegistry $postTypes,
    ) {
        parent::__construct($view, $auth, $adminMenu);
        $this->postTypes->boot();
    }

    public function index(Request $request): Response
    {
        $type = (string) $request->input('type', 'post');
        $search = trim((string) $request->input('q', ''));
        $status = (string) $request->input('status', '');
        $status = in_array($status, ['draft', 'published', 'scheduled'], true) ? $status : null;
        $isAll = $type === 'all';
        $postType = $isAll ? null : $this->postTypes->get($type);
        $user = $this->auth->user();
        $label = $isAll ? 'Todo el contenido' : ($postType?->label ?? ucfirst($type));

        $authorId = $user && !$user->can('edit_others_posts') ? $user->id : null;
        $result = $this->posts->paginate($isAll ? '' : $type, (int) $request->input('page', 1), 20, $status, $authorId, $search);

        return $this->render('posts/index', [
            'title' => $search !== '' ? 'Resultados para “' . $search . '”' : $label,
            'postType' => $type,
            'postTypeLabel' => $label,
            'posts' => $result['items'],
            'total' => $result['total'],
            'search' => $search,
            'status' => $status,
            'postTypes' => $this->postTypes,
        ], $isAll ? 'dashboard' : $this->menuSlug($type));
    }

    /** Ítem del menú lateral que corresponde a un tipo de contenido. */
    private function menuSlug(string $type): string
    {
        foreach ($this->adminMenu->items($this->auth->user()) as $item) {
            if (str_contains($item['url'], 'type=' . $type)) {
                return $item['slug'];
            }
        }

        return 'posts';
    }

    public function create(Request $request): Response
    {
        $type = (string) $request->input('type', 'post');

        if (!$this->postTypes->get($type)) {
            return Response::notFound();
        }

        return $this->render('posts/edit', [
            'title' => 'Crear ' . mb_strtolower($this->postTypes->get($type)?->labelSingular ?? $type),
            'postType' => $type,
            'post' => null,
        ], $this->menuSlug($type));
    }

    public function edit(Request $request): Response
    {
        $id = (int) $request->param('id');
        $post = $this->posts->find($id);

        if (!$post) {
            return Response::notFound();
        }

        if (!$this->canEdit($post)) {
            return $this->forbidden();
        }

        return $this->render('posts/edit', [
            'title' => 'Editar: ' . $post['title'],
            'postType' => $post['post_type'],
            'post' => $post,
        ], $this->menuSlug($post['post_type']));
    }

    public function store(Request $request): Response
    {
        $type = (string) $request->input('post_type', 'post');
        $title = trim((string) $request->input('title', ''));
        $status = $this->allowedStatus((string) $request->input('status', 'draft'));
        $user = $this->auth->user();

        if (!$this->postTypes->get($type)) {
            return Response::notFound();
        }

        $id = $this->posts->create([
            'author_id' => $user->id,
            'post_type' => $type,
            'title' => $title !== '' ? $title : 'Sin título',
            'slug' => $this->slugify($request->input('slug') ?: $title),
            'content' => $this->cleanContent((string) $request->input('content', '')),
            'excerpt' => (string) $request->input('excerpt', ''),
            'status' => $status,
            'published_at' => $status === 'published' ? date('Y-m-d H:i:s') : null,
        ]);

        $this->saveTranslation($id, $request);
        do_action('admin.post.saved', $id, $type, $request);

        return Response::redirect('/admin/posts/' . $id . '/edit');
    }

    public function update(Request $request): Response
    {
        $id = (int) $request->param('id');
        $post = $this->posts->find($id);

        if (!$post) {
            return Response::notFound();
        }

        if (!$this->canEdit($post)) {
            return $this->forbidden();
        }

        $title = trim((string) $request->input('title', ''));
        $status = $this->allowedStatus((string) $request->input('status', $post['status']));

        $this->posts->update($id, [
            'title' => $title !== '' ? $title : $post['title'],
            'slug' => $this->slugify($request->input('slug') ?: $title),
            'content' => $this->cleanContent((string) $request->input('content', '')),
            'excerpt' => (string) $request->input('excerpt', ''),
            'status' => $status,
            'published_at' => $status === 'published' ? ($post['published_at'] ?? date('Y-m-d H:i:s')) : $post['published_at'],
        ]);

        $this->saveTranslation($id, $request);
        do_action('admin.post.saved', $id, $post['post_type'], $request);

        return Response::redirect('/admin/posts/' . $id . '/edit');
    }

    public function destroy(Request $request): Response
    {
        $id = (int) $request->param('id');
        $post = $this->posts->find($id);

        if (!$post) {
            return Response::notFound();
        }

        if (!$this->canEdit($post)) {
            return $this->forbidden();
        }

        $this->posts->delete($id);

        return Response::redirect('/admin/posts?type=' . ($post['post_type'] ?? 'post'));
    }

    /**
     * Puede editar o borrar este contenido: el suyo, o el de otros con "edit_others_posts".
     * Sin "publish_posts" solo se trabaja con borradores (no se tocan publicaciones visibles).
     */
    private function canEdit(array $post): bool
    {
        $user = $this->auth->user();

        if (!$user || !$user->can('edit_posts')) {
            return false;
        }

        if ((int) $post['author_id'] !== $user->id && !$user->can('edit_others_posts')) {
            return false;
        }

        return $post['status'] === 'draft' || $user->can('publish_posts');
    }

    /** Estado permitido: sin "publish_posts" todo queda como borrador. */
    private function allowedStatus(string $status): string
    {
        $status = in_array($status, ['draft', 'published', 'scheduled'], true) ? $status : 'draft';

        return $this->auth->user()?->can('publish_posts') ? $status : 'draft';
    }

    /** Solo quien administra el sitio puede guardar HTML sin filtrar (scripts, estilos, iframes libres). */
    private function cleanContent(string $html): string
    {
        return $this->auth->user()?->can('manage_options') ? $html : HtmlSanitizer::clean($html);
    }

    /** Versión en inglés (bloque "Versión en inglés" del editor): postmeta title_en, excerpt_en, content_en. */
    private function saveTranslation(int $id, Request $request): void
    {
        if (!$request->input('i18n_present')) {
            return;
        }

        $this->posts->setMeta($id, 'title_en', trim((string) $request->input('title_en', '')));
        $this->posts->setMeta($id, 'excerpt_en', trim((string) $request->input('excerpt_en', '')));
        $this->posts->setMeta($id, 'content_en', $this->cleanContent(trim((string) $request->input('content_en', ''))));
    }

    private function forbidden(): Response
    {
        return Response::html('No tienes permiso para modificar este contenido.', 403);
    }

    private function slugify(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? $value;
        $value = trim($value, '-');

        return $value !== '' ? $value : bin2hex(random_bytes(4));
    }
}
