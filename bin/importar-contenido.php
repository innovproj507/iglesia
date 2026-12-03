<?php
/**
 * Carga las páginas y entradas del sitio anterior (database/seeders/data/sitio-anterior.json)
 * y arma el menú principal. No modifica ajustes, usuarios ni medios. Se puede ejecutar varias veces.
 *
 * También carga la versión en inglés (database/seeders/data/en.json) sin pisar lo que ya se
 * haya traducido en el admin. Para reemplazarla por la del archivo: --sobrescribir-ingles
 *
 * Uso (desde la carpeta del proyecto):  php bin/importar-contenido.php [--sobrescribir-ingles]
 */
if (PHP_SAPI !== 'cli') {
    exit("Solo desde la consola.\n");
}

$basePath = dirname(__DIR__);
$loader = require $basePath . '/vendor/autoload.php';
require $basePath . '/app/bootstrap.php';

$authorId = (int) db()->get('users', 'id', ['ORDER' => ['id' => 'ASC']]);

(new Database\Seeders\MetropolitanaContentSeeder(
    app(Cms\Database\Connection::class),
    app(Cms\Settings\OptionsRepository::class),
    app(Cms\Content\PostRepository::class),
    app(Cms\Menus\MenuRepository::class),
))->runContent($authorId, in_array('--sobrescribir-ingles', $argv, true));

echo 'Listo: ' . db()->count('posts', ['post_type' => 'page']) . ' páginas, '
    . db()->count('posts', ['post_type' => 'post']) . ' entradas, '
    . db()->count('menu_items') . ' ítems de menú, '
    . db()->count('postmeta', ['meta_key' => 'content_en', 'meta_value[!]' => '']) . " contenidos en inglés.\n";
