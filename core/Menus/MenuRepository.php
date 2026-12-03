<?php

namespace Cms\Menus;

use Cms\Database\Connection;
use Cms\Support\Locale;

class MenuRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function findByLocation(string $location): ?array
    {
        return $this->connection->medoo()->get('menus', '*', ['location' => $location]) ?: null;
    }

    public function all(): array
    {
        return $this->connection->medoo()->select('menus', '*');
    }

    public function create(string $name, ?string $location = null): int
    {
        return (int) $this->connection->insert('menus', ['name' => $name, 'location' => $location]);
    }

    public function items(int $menuId): array
    {
        $items = $this->connection->medoo()->select('menu_items', '*', [
            'menu_id' => $menuId,
            'ORDER' => ['sort_order' => 'ASC'],
        ]);

        if (!Locale::isDefault()) {
            $items = $this->translateLabels($items);
        }

        return $this->buildTree($items);
    }

    /**
     * Etiquetas en el idioma actual: el título en inglés de la página enlazada (postmeta title_en)
     * y, si no hay, el diccionario (lang/en.php).
     */
    private function translateLabels(array $items): array
    {
        $slugs = [];

        foreach ($items as $item) {
            if (preg_match('~^/([\w-]+)$~', (string) $item['url'], $m)) {
                $slugs[] = $m[1];
            }
        }

        $titles = [];

        if ($slugs) {
            $key = 'title_' . Locale::current();
            $rows = $this->connection->pdo()->prepare(
                'SELECT p.slug, m.meta_value FROM posts p JOIN postmeta m ON m.post_id = p.id AND m.meta_key = ?
                 WHERE p.post_type = \'page\' AND p.slug IN (' . implode(',', array_fill(0, count($slugs), '?')) . ')'
            );
            $rows->execute([$key, ...$slugs]);

            foreach ($rows->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                if (trim((string) $row['meta_value']) !== '') {
                    $titles['/' . $row['slug']] = $row['meta_value'];
                }
            }
        }

        foreach ($items as &$item) {
            $item['label'] = $titles[$item['url']] ?? Locale::translate($item['label']);
        }

        return $items;
    }

    public function addItem(int $menuId, string $label, ?string $url, ?int $postId = null, ?int $parentId = null, int $sortOrder = 0): int
    {
        return (int) $this->connection->insert('menu_items', [
            'menu_id' => $menuId,
            'parent_id' => $parentId,
            'label' => $label,
            'url' => $url,
            'post_id' => $postId,
            'target' => '_self',
            'sort_order' => $sortOrder,
        ]);
    }

    public function removeItem(int $itemId): void
    {
        $this->connection->delete('menu_items', ['id' => $itemId]);
    }

    private function buildTree(array $items, ?int $parentId = null): array
    {
        $branch = [];

        foreach ($items as $item) {
            if ((int) ($item['parent_id'] ?? 0) === (int) $parentId || ($parentId === null && $item['parent_id'] === null)) {
                $item['children'] = $this->buildTree($items, (int) $item['id']);
                $branch[] = $item;
            }
        }

        return $branch;
    }
}
