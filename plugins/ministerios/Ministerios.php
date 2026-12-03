<?php

namespace Plugins\Ministerios;

use Cms\Auth\AuthManager;
use Cms\Content\PostRepository;
use Cms\Hooks\HookManager;
use Cms\Http\Request;
use Cms\Media\MediaLibrary;
use Cms\Menus\MenuRepository;
use Cms\Plugins\PluginInterface;
use Plugins\Eventos\Eventos;

/**
 * Ministerios: las páginas que cuelgan de "Ministerios" en el menú principal muestran, debajo del texto,
 * el equipo (líder y colaboradores con foto), las fotos en carrusel y sus próximos eventos.
 */
class Ministerios implements PluginInterface
{
    public const TEAM_KEY = 'team';
    public const EVENT_KEY = 'ministerio_id';
    private const SECTION_URL = '/ministerios';
    public const STAFF_SLUG = 'staff';
    private const IMAGE_MIME = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    private static ?array $ministries = null;

    public function register(HookManager $hooks): void
    {
        // Editor: equipo en las páginas, ministerio en los eventos
        $hooks->addAction('admin.post.edit.meta_boxes', function (array $post) {
            if ($post['post_type'] === 'page') {
                echo view('ministerios::admin/team-box', [
                    'team' => self::team((int) $post['id']),
                    'isMinistry' => self::isMinistry($post),
                    'isStaff' => self::isStaff($post),
                    'errors' => self::pullErrors(),
                ]);
            }

            if ($post['post_type'] === 'evento') {
                echo view('ministerios::admin/event-box', [
                    'ministries' => self::ministries(),
                    'current' => (int) app(PostRepository::class)->getMeta((int) $post['id'], self::EVENT_KEY, 0),
                ]);
            }
        }, 12, 1);

        $hooks->addAction('admin.post.saved', function (int $postId, string $postType, Request $request) {
            if ($postType === 'page' && $request->input('team_present')) {
                $this->saveTeam($postId, $request);
            }

            if ($postType === 'evento' && $request->input('ministerio_present')) {
                app(PostRepository::class)->setMeta($postId, self::EVENT_KEY, (string) (int) $request->input(self::EVENT_KEY, 0));
            }
        }, 12, 3);

        // Sitio: equipo (antes de la galería) y próximos eventos (después)
        $hooks->addAction('front.after_content', function (?array $post = null) {
            if (!$post || ($post['post_type'] ?? '') !== 'page' || empty($post['id'])) {
                return;
            }

            $people = array_map([self::class, 'presentMember'], self::team((int) $post['id']));
            $isAdmin = (bool) app(AuthManager::class)->user();
            $editUrl = '/admin/posts/' . (int) $post['id'] . '/edit#team-box';

            // Página "Staff": líderes de la iglesia en tarjetas con su resumen
            if (self::isStaff($post)) {
                echo view('ministerios::staff', ['people' => $people, 'isAdmin' => $isAdmin, 'editUrl' => $editUrl]);

                return;
            }

            if ($people) {
                echo view('ministerios::team', [
                    'leaders' => array_values(array_filter($people, fn ($p) => $p['leader'])),
                    'members' => array_values(array_filter($people, fn ($p) => !$p['leader'])),
                ]);
            } elseif (self::isMinistry($post) && $isAdmin) {
                // Aviso solo para quien tiene sesión en el admin: el público no ve nada
                echo view('ministerios::team-empty', ['editUrl' => $editUrl]);
            }
        }, 5, 1);

        $hooks->addAction('front.after_content', function (?array $post = null) {
            if ($post && ($post['post_type'] ?? '') === 'page' && self::isMinistry($post) && class_exists(Eventos::class)) {
                echo view('ministerios::events', ['events' => self::upcomingEvents((int) $post['id']), 'title' => $post['title'] ?? '']);
            }
        }, 20, 1);

        // En los ministerios la galería se muestra como carrusel
        $hooks->addFilter('galeria.layout', fn (string $layout, ?array $post = null) => $post && self::isMinistry($post) ? 'reel' : $layout, 10, 2);
    }

    /** La página "Staff" del menú principal (líderes de la iglesia). */
    public static function isStaff(array $post): bool
    {
        return ($post['slug'] ?? '') === self::STAFF_SLUG;
    }

    /** Miembros del equipo guardados en la página: [{name, role, role_en, bio, bio_en, leader, media_id}]. */
    public static function team(int $postId): array
    {
        $raw = app(PostRepository::class)->getMeta($postId, self::TEAM_KEY, '[]');
        $team = is_array($raw) ? $raw : json_decode((string) $raw, true);

        return is_array($team) ? array_values(array_filter($team, fn ($m) => is_array($m) && trim($m['name'] ?? '') !== '')) : [];
    }

    private static function presentMember(array $m): array
    {
        $name = trim((string) $m['name']);
        $words = array_slice(preg_split('/\s+/', $name), 0, 2);
        $pick = fn (string $field) => locale() === 'en' && trim($m[$field . '_en'] ?? '') !== '' ? trim($m[$field . '_en']) : trim((string) ($m[$field] ?? ''));

        return [
            'name' => $name,
            'role' => $pick('role'),
            'bio' => $pick('bio'),
            'leader' => !empty($m['leader']),
            'photo' => media_url(!empty($m['media_id']) ? (int) $m['media_id'] : null),
            'initials' => mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), $words))),
        ];
    }

    /** Páginas que cuelgan de "Ministerios" en el menú principal: [id => título]. */
    public static function ministries(): array
    {
        if (self::$ministries !== null) {
            return self::$ministries;
        }

        $menus = app(MenuRepository::class);
        $menu = $menus->findByLocation('primary');
        $slugs = [];

        foreach ($menu ? $menus->items((int) $menu['id']) : [] as $item) {
            if (($item['url'] ?? '') === self::SECTION_URL) {
                foreach ($item['children'] ?? [] as $child) {
                    $slugs[] = ltrim((string) $child['url'], '/');
                }
            }
        }

        $rows = $slugs ? db()->select('posts', ['id', 'slug', 'title'], ['post_type' => 'page', 'slug' => $slugs]) : [];
        $bySlug = array_column($rows, null, 'slug');
        self::$ministries = [];

        foreach ($slugs as $slug) {
            if (isset($bySlug[$slug])) {
                self::$ministries[(int) $bySlug[$slug]['id']] = $bySlug[$slug]['title'];
            }
        }

        return self::$ministries;
    }

    public static function isMinistry(array $post): bool
    {
        return isset(self::ministries()[(int) ($post['id'] ?? 0)]);
    }

    /** Próximos eventos del ministerio (los sin fecha van al final). */
    public static function upcomingEvents(int $ministryId, int $limit = 4): array
    {
        $stmt = db()->pdo()->prepare(
            "SELECT p.* FROM posts p
             JOIN postmeta m ON m.post_id = p.id AND m.meta_key = :key AND m.meta_value = :id
             WHERE p.post_type = 'evento' AND p.status = 'published'"
        );
        $stmt->execute(['key' => self::EVENT_KEY, 'id' => (string) $ministryId]);

        $today = date('Y-m-d');
        $events = array_map(fn ($post) => Eventos::present(translate_post($post)), $stmt->fetchAll(\PDO::FETCH_ASSOC));
        $events = array_values(array_filter($events, fn ($e) => $e['fecha'] === '' || $e['fecha'] >= $today));
        usort($events, fn ($a, $b) => [$a['fecha'] ?: '9999', $a['hora_inicio']] <=> [$b['fecha'] ?: '9999', $b['hora_inicio']]);

        return array_slice($events, 0, $limit);
    }

    private function saveTeam(int $postId, Request $request): void
    {
        $rows = (array) $request->input('team', []);
        $files = $request->file('team_photo');
        $library = app(MediaLibrary::class);
        $userId = app(AuthManager::class)->user()?->id;
        $team = [];
        $errors = [];

        foreach ($rows as $key => $row) {
            $name = trim((string) ($row['name'] ?? ''));

            if ($name === '' || !empty($row['delete'])) {
                continue;
            }

            $mediaId = empty($row['remove_photo']) ? (int) ($row['media_id'] ?? 0) : 0;
            $file = $this->fileAt($files, (string) $key);

            if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $mime = is_file($file['tmp_name'] ?? '') ? (mime_content_type($file['tmp_name']) ?: '') : '';

                if (!in_array($mime, self::IMAGE_MIME, true)) {
                    $errors[] = "La foto de {$name} no es una imagen JPG, PNG, GIF o WebP.";
                } else {
                    try {
                        $mediaId = (int) $library->upload($file, $userId, $name)['id'];
                    } catch (\Throwable $e) {
                        $errors[] = "Foto de {$name}: " . $e->getMessage();
                    }
                }
            }

            $team[] = [
                'name' => $name,
                'role' => trim((string) ($row['role'] ?? '')),
                'role_en' => trim((string) ($row['role_en'] ?? '')),
                'bio' => trim((string) ($row['bio'] ?? '')),
                'bio_en' => trim((string) ($row['bio_en'] ?? '')),
                'leader' => !empty($row['leader']),
                'media_id' => $mediaId ?: null,
            ];
        }

        // Líderes primero, conservando el orden en que se escribieron
        usort($team, fn ($a, $b) => (int) $b['leader'] <=> (int) $a['leader']);

        app(PostRepository::class)->setMeta($postId, self::TEAM_KEY, json_encode($team, JSON_UNESCAPED_UNICODE));

        if ($errors) {
            $_SESSION['team_errors'] = $errors;
        }
    }

    /** Archivo de $_FILES['team_photo'][clave] en una subida con claves. */
    private function fileAt(?array $files, string $key): ?array
    {
        if (!$files || !isset($files['name'][$key])) {
            return null;
        }

        return [
            'name' => $files['name'][$key],
            'type' => $files['type'][$key] ?? '',
            'tmp_name' => $files['tmp_name'][$key] ?? '',
            'error' => $files['error'][$key] ?? UPLOAD_ERR_NO_FILE,
            'size' => $files['size'][$key] ?? 0,
        ];
    }

    private static function pullErrors(): array
    {
        $errors = $_SESSION['team_errors'] ?? [];
        unset($_SESSION['team_errors']);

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
