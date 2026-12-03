<?php

namespace Plugins\Galeria;

use Cms\Auth\AuthManager;
use Cms\Content\PostRepository;
use Cms\Hooks\HookManager;
use Cms\Http\Request;
use Cms\Media\MediaLibrary;
use Cms\Plugins\PluginInterface;

class Galeria implements PluginInterface
{
    public const META_KEY = 'gallery';

    /** Formatos de imagen aceptados (sin SVG, que puede contener código). */
    private const IMAGE_MIME = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    public function register(HookManager $hooks): void
    {
        // Caja "Galería de fotos" en el editor (antes de la caja SEO)
        $hooks->addAction('admin.post.edit.meta_boxes', function (array $post) {
            $ids = self::ids((int) $post['id']);

            echo view('galeria::admin/meta-box', [
                'post' => $post,
                'items' => self::media($ids),
                'library' => db()->medoo()->select('media', ['id', 'file_path', 'file_name', 'alt_text'], [
                    'mime_type[~]' => 'image/%',
                    'id[!]' => $ids ?: [0],
                    'ORDER' => ['id' => 'DESC'],
                    'LIMIT' => 60,
                ]),
                'errors' => self::pullErrors(),
            ]);
        }, 15, 1);

        $hooks->addAction('admin.post.saved', fn (int $postId, string $postType, Request $request) => $this->save($postId, $request), 15, 3);

        // Galería en el sitio, debajo del contenido
        $hooks->addAction('front.after_content', function (?array $post = null) {
            if (!$post || empty($post['id'])) {
                return;
            }

            $items = self::media(self::ids((int) $post['id']));

            if ($items) {
                // 'grid' (cuadrícula) o 'reel' (carrusel horizontal); otros plugins pueden cambiarlo
                $layout = apply_filters('galeria.layout', 'grid', $post);
                echo view('galeria::gallery', ['items' => $items, 'title' => $post['title'] ?? '', 'layout' => $layout]);
            }
        }, 10, 1);
    }

    /** @return int[] */
    public static function ids(int $postId): array
    {
        $raw = app(PostRepository::class)->getMeta($postId, self::META_KEY, '[]');
        $ids = is_array($raw) ? $raw : json_decode((string) $raw, true);

        return array_values(array_filter(array_map('intval', is_array($ids) ? $ids : [])));
    }

    /** Medios en el orden de la galería (ignora los que ya no existan). */
    public static function media(array $ids): array
    {
        if (!$ids) {
            return [];
        }

        $rows = db()->medoo()->select('media', ['id', 'file_path', 'file_name', 'alt_text'], ['id' => $ids]);
        $byId = array_column($rows, null, 'id');

        return array_values(array_filter(array_map(fn ($id) => $byId[$id] ?? null, $ids)));
    }

    private function save(int $postId, Request $request): void
    {
        // Solo si el formulario incluía la caja (al crear contenido nuevo aún no aparece)
        if (!$request->input('gallery_present')) {
            return;
        }

        $ids = array_map('intval', (array) $request->input('gallery_keep', []));
        $ids = array_merge($ids, array_map('intval', (array) $request->input('gallery_add', [])));

        $errors = [];
        $library = app(MediaLibrary::class);
        $userId = app(AuthManager::class)->user()?->id;

        foreach ($this->uploadedFiles($request->file('gallery_upload')) as $file) {
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $mime = is_file($file['tmp_name'] ?? '') ? (mime_content_type($file['tmp_name']) ?: '') : '';

            if (!in_array($mime, self::IMAGE_MIME, true)) {
                $errors[] = "«{$file['name']}» no es una imagen JPG, PNG, GIF o WebP.";
                continue;
            }

            try {
                $media = $library->upload($file, $userId, pathinfo($file['name'], PATHINFO_FILENAME));
                $ids[] = (int) $media['id'];
            } catch (\Throwable $e) {
                $errors[] = "«{$file['name']}»: " . $e->getMessage();
            }
        }

        $ids = array_values(array_unique(array_filter($ids)));
        app(PostRepository::class)->setMeta($postId, self::META_KEY, json_encode($ids));

        if ($errors) {
            $_SESSION['gallery_errors'] = $errors;
        }
    }

    /** Convierte $_FILES['x'] de una subida múltiple en una lista de archivos. */
    private function uploadedFiles(?array $files): array
    {
        if (!$files || !is_array($files['name'] ?? null)) {
            return $files ? [$files] : [];
        }

        $list = [];

        foreach ($files['name'] as $i => $name) {
            $list[] = [
                'name' => $name,
                'type' => $files['type'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i] ?? '',
                'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'][$i] ?? 0,
            ];
        }

        return $list;
    }

    private static function pullErrors(): array
    {
        $errors = $_SESSION['gallery_errors'] ?? [];
        unset($_SESSION['gallery_errors']);

        return $errors;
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
