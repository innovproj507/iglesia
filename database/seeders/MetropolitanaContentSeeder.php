<?php

namespace Database\Seeders;

use Cms\Content\PostRepository;
use Cms\Database\Connection;
use Cms\Menus\MenuRepository;
use Cms\Settings\OptionsRepository;

/**
 * Contenido de la Iglesia de Cristo Metropolitana (migrado de iglesiametropolitana.org).
 * Es idempotente: puede ejecutarse varias veces sin duplicar páginas, menús ni medios.
 */
class MetropolitanaContentSeeder
{
    private const IMG = '/uploads/metropolitana/';

    public function __construct(
        private Connection $connection,
        private OptionsRepository $options,
        private PostRepository $posts,
        private MenuRepository $menus,
    ) {
    }

    public function run(int $authorId): void
    {
        $this->seedMedia($authorId);
        $this->seedOptions();
        $this->seedPages($authorId);
        $this->seedOldSiteContent($authorId);
        $this->seedMenus();
    }

    /** Solo páginas, entradas del sitio anterior y menú (no toca ajustes ni medios). */
    public function runContent(int $authorId): void
    {
        $this->seedOldSiteContent($authorId);
        $this->seedMenus();
    }

    /**
     * Contenido real del WordPress anterior (2019–2022), ya limpio de spam.
     * Lo genera un export de la base vieja en database/seeders/data/sitio-anterior.json.
     */
    private function seedOldSiteContent(int $authorId): void
    {
        $file = __DIR__ . '/data/sitio-anterior.json';

        if (!is_file($file)) {
            return;
        }

        $data = json_decode(file_get_contents($file), true);

        foreach ($data['pages'] as $page) {
            $this->upsertPage($authorId, $page['slug'], $page['title'], $page['excerpt'], $page['content'], 'page', $page['date']);
        }

        foreach ($data['posts'] as $post) {
            $this->upsertPage($authorId, $post['slug'], $post['title'], $post['excerpt'], $post['content'], 'post', $post['date']);
        }

        // Textos oficiales de Congregación (identidad, fe, principios); reemplazan a los del sitio anterior
        $file = __DIR__ . '/data/congregacion.json';

        if (is_file($file)) {
            $congregacion = json_decode(file_get_contents($file), true);

            foreach ($congregacion['pages'] as $page) {
                $this->upsertPage($authorId, $page['slug'], $page['title'], $page['excerpt'], $page['content'], 'page', $page['date']);
            }

            // Los principios también alimentan el bloque "Lo que nos define" del inicio
            if (!empty($congregacion['pillars'])) {
                $this->options->set('pillars', $congregacion['pillars']);
            }
        }

        // Ministerios y Construcción: contenido convertido desde sus presentaciones de Google Slides
        $file = __DIR__ . '/data/ministerios.json';

        if (is_file($file)) {
            foreach (json_decode(file_get_contents($file), true)['pages'] as $page) {
                $this->upsertPage($authorId, $page['slug'], $page['title'], $page['excerpt'], $page['content'], 'page', $page['date']);
            }
        }

        // Actividades (página de sección) y Horarios de reuniones (horarios + grupos de crecimiento)
        $this->upsertPage($authorId, 'actividades', 'Actividades', 'Reuniones, eventos, lectura bíblica, sermones y proyectos de la congregación.',
            '<p>Te invitamos a ser parte de la vida de la iglesia: nuestras reuniones semanales, los eventos especiales, la Palabra y los proyectos que impulsamos juntos.</p>');

        $groups = $this->connection->get('posts', 'content', ['post_type' => 'page', 'slug' => 'grupos-de-crecimiento']) ?: '';
        $this->upsertPage($authorId, 'horarios', 'Horarios de reuniones', 'Cuándo y dónde nos reunimos cada semana.',
            '<h2>Grupos de crecimiento</h2>' . "
" . $groups);

        $this->options->set('blog_title', 'Reuniones y actividades');
        $this->options->set('blog_subtitle', 'Lo que Dios ha hecho a través de nuestra congregación.');
    }

    private function seedMedia(int $authorId): void
    {
        $files = [
            'logo-web.png' => ['image/png', 'Logo Iglesia de Cristo Metropolitana'],
            'hero-slide1-v2.jpg' => ['image/jpeg', 'Bautismo'],
            'hero-slide2-v2.jpg' => ['image/jpeg', 'Culto principal'],
            'hero-slide3-v3.jpg' => ['image/jpeg', 'Hermanas de la congregación'],
            'hero-slide4-v3.jpg' => ['image/jpeg', 'Familia de la iglesia'],
            'hero-slide5.jpg' => ['image/jpeg', 'Clase de niños'],
            'clases-biblicas.jpg' => ['image/jpeg', 'Clases bíblicas'],
            'nuevos-miembros.jpg' => ['image/jpeg', 'Nuevos miembros'],
            'proximos-eventos.jpeg' => ['image/jpeg', 'Próximos eventos'],
        ];

        foreach ($files as $name => [$mime, $alt]) {
            $path = 'uploads/metropolitana/' . $name;
            $absolute = dirname(__DIR__, 2) . '/public/' . $path;

            if (!is_file($absolute) || $this->connection->get('media', 'id', ['file_path' => $path])) {
                continue;
            }

            $this->connection->insert('media', [
                'uploader_id' => $authorId,
                'file_name' => $name,
                'file_path' => $path,
                'mime_type' => $mime,
                'size' => filesize($absolute),
                'alt_text' => $alt,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    private function seedOptions(): void
    {
        $options = [
            'site_title' => 'Iglesia de Cristo Metropolitana',
            'tagline' => 'Un lugar donde puedes encontrarte con Jesús',
            'logo' => '/assets/brand/logo.png',
            'address' => 'Milla 8.1, entrando por Revisalud, Panamá',
            'map_query' => 'Iglesia de Cristo Metropolitana, Panamá',
            'maps_url' => 'https://www.google.com/maps/place/Iglesia+de+Cristo+Metropolitana/@9.0715841,-79.5198664,16z',
            'phone' => '+507 315 0103',
            'email' => 'idecristom@gmail.com',
            'whatsapp' => '+507 315 0103',
            'live_url' => '',
            'hero_image' => self::IMG . 'hero-slide2-v2.jpg',
            'social_links' => ['instagram' => 'https://www.instagram.com/icmetropolitana/'],
            'service_times' => [
                'Clases bíblicas | 9:30 – 10:15 AM | Todos los domingos',
                'Culto principal | 11:00 AM – 12:30 MD | Todos los domingos',
                'Clases virtuales | 7:00 – 8:00 PM | Miércoles y viernes · Zoom y FB Live',
            ],
            'schedule_note' => 'Todos los domingos en Milla 8.1. Ven tal como eres: te recibiremos con los brazos abiertos y la Palabra de Dios.',
            'welcome_text' => "Somos una comunidad cristiana fundamentada en la Biblia, dedicada a amar a Dios y servir al prójimo. Creemos en el poder transformador del Evangelio y buscamos vivir de acuerdo a las enseñanzas de Jesús cada día.\n\nSi buscas un lugar donde puedas conocer más de la Palabra, fortalecer tu espíritu y encontrar una familia espiritual, ¡te estamos esperando!",
            'welcome_images' => [self::IMG . 'hero-slide3-v3.jpg', self::IMG . 'hero-slide4-v3.jpg', self::IMG . 'hero-slide5.jpg'],
            'mission' => 'Glorificar a Dios, edificar a los creyentes y proclamar el evangelio de Jesucristo a toda persona, haciendo discípulos que vivan para la honra y la gloria de Dios.',
            'mission_quote' => 'Siguiendo a Cristo, sirviendo con amor y compartiendo esperanza.',
            'hero_slides' => [
                ['image' => self::IMG . 'hero-slide2-v2.jpg', 'text' => 'Así que la fe es por el oír, y el oír, por la palabra de Dios.', 'ref' => 'Romanos 10:17'],
                ['image' => self::IMG . 'clases-biblicas.jpg', 'text' => 'Por eso os dije que moriréis en vuestros pecados; porque si no creéis que yo soy, en vuestros pecados moriréis.', 'ref' => 'Juan 8:24'],
                ['image' => self::IMG . 'hero-slide3-v3.jpg', 'text' => 'Así que, arrepentíos y convertíos, para que sean borrados vuestros pecados; para que vengan de la presencia del Señor tiempos de refrigerio.', 'ref' => 'Hechos 3:19'],
                ['image' => self::IMG . 'nuevos-miembros.jpg', 'text' => 'Que si confesares con tu boca que Jesús es el Señor, y creyeres en tu corazón que Dios le levantó de los muertos, serás salvo.', 'ref' => 'Romanos 10:9-10'],
                ['image' => self::IMG . 'hero-slide1-v2.jpg', 'text' => 'Arrepentíos, y bautícese cada uno de vosotros en el nombre de Jesucristo para perdón de los pecados; y recibiréis el don del Espíritu Santo.', 'ref' => 'Hechos 2:38'],
                ['image' => self::IMG . 'hero-slide5.jpg', 'text' => 'Estad firmes y constantes, creciendo en la obra del Señor siempre, sabiendo que vuestro trabajo en el Señor no es en vano.', 'ref' => '1 Corintios 15:58'],
            ],
            'pillars' => [
                ['title' => 'Nuestra adoración a Dios', 'text' => 'Creemos que Dios es digno de toda honra, gloria y alabanza. Nuestras reuniones de adoración están centradas en Él, y procuramos que cada aspecto de nuestra vida sea una expresión continua de adoración y gratitud.', 'ref' => 'Hebreos 12:28'],
                ['title' => 'Un pueblo santo', 'text' => 'Como pueblo escogido por Dios, buscamos vivir vidas que reflejen su santidad: vestidos de compasión, bondad, humildad, mansedumbre y paciencia, permitiendo que Cristo transforme nuestro corazón cada día.', 'ref' => 'Colosenses 3:12'],
                ['title' => 'Una familia que ama', 'text' => 'El amor es la evidencia visible de nuestra relación con Dios. Porque Él nos amó primero, procuramos amarnos unos a otros, para que cada persona experimente el cuidado, la aceptación y la gracia del Señor.', 'ref' => '1 Juan 4:11-12'],
                ['title' => 'Sirviendo a los demás', 'text' => 'Siguiendo el ejemplo de Jesucristo, vivimos para servir. Reconocemos las necesidades de quienes nos rodean y buscamos ser instrumentos de bendición, apoyo y esperanza en nuestra comunidad.', 'ref' => 'Marcos 10:45'],
                ['title' => 'Compartiendo las buenas nuevas', 'text' => 'Estamos comprometidos con la proclamación del evangelio. La salvación se encuentra únicamente en Jesucristo y deseamos compartir este mensaje de esperanza con nuestra ciudad, nuestro país y el mundo.', 'ref' => 'Mateo 28:18-20'],
            ],
            'pillars_quote' => ['text' => 'Pero nosotros predicamos a Cristo crucificado.', 'ref' => '1 Corintios 1:23'],
            'next_steps' => [
                ['title' => 'Clases bíblicas', 'text' => 'Cada domingo de 9:30 a 10:15 AM estudiamos la Palabra juntos. Hay una clase para cada edad.', 'image' => self::IMG . 'clases-biblicas.jpg', 'url' => '/#horarios', 'cta' => 'Ver horarios'],
                ['title' => 'Nuevos miembros', 'text' => '¿Quieres ser parte de nuestra familia? Te acompañamos en tus primeros pasos en la fe.', 'image' => self::IMG . 'nuevos-miembros.jpg', 'url' => '/contacto', 'cta' => 'Contáctanos'],
                ['title' => 'Próximos eventos', 'text' => 'Convenciones, actividades familiares y cultos especiales. Entérate de todo en nuestras redes.', 'image' => self::IMG . 'proximos-eventos.jpeg', 'url' => 'https://www.instagram.com/icmetropolitana/', 'cta' => 'Ver en Instagram'],
            ],
        ];

        foreach ($options as $name => $value) {
            $this->options->set($name, $value);
        }
    }

    private function seedPages(int $authorId): void
    {
        $this->upsertPage($authorId, 'conocenos', 'Conócenos', 'Una comunidad cristiana fundamentada en la Biblia, dedicada a amar a Dios y servir al prójimo.', <<<'HTML'
<h2>Bienvenidos a la Iglesia de Cristo Metropolitana</h2>
<p>Somos una comunidad cristiana fundamentada en la Biblia, dedicada a amar a Dios y servir al prójimo. Creemos en el poder transformador del Evangelio y buscamos vivir de acuerdo a las enseñanzas de Jesús cada día.</p>
<p>Si buscas un lugar donde puedas conocer más de la Palabra, fortalecer tu espíritu y encontrar una familia espiritual, ¡te estamos esperando!</p>
<h2>Nuestra misión</h2>
<p>Glorificar a Dios, edificar a los creyentes y proclamar el evangelio de Jesucristo a toda persona, haciendo discípulos que vivan para la honra y la gloria de Dios.</p>
<blockquote><p>Siguiendo a Cristo, sirviendo con amor y compartiendo esperanza.</p></blockquote>
<h2>Lo que nos define</h2>
<h3>Nuestra adoración a Dios</h3>
<p>Creemos que Dios es digno de toda honra, gloria y alabanza. Nuestras reuniones de adoración están centradas en Él, y procuramos que cada aspecto de nuestra vida sea una expresión continua de adoración y gratitud. <em>(Hebreos 12:28)</em></p>
<h3>Un pueblo santo</h3>
<p>Como pueblo escogido por Dios, buscamos vivir vidas que reflejen su santidad. Nos esforzamos por vestirnos de compasión, bondad, humildad, mansedumbre y paciencia, permitiendo que Cristo transforme nuestro corazón cada día. <em>(Colosenses 3:12)</em></p>
<h3>Una familia que ama</h3>
<p>Creemos que el amor es la evidencia visible de nuestra relación con Dios. Porque Él nos amó primero, procuramos amarnos unos a otros, fortaleciendo una comunidad donde cada persona pueda experimentar el cuidado, la aceptación y la gracia del Señor. <em>(1 Juan 4:11-12)</em></p>
<h3>Sirviendo a los demás</h3>
<p>Siguiendo el ejemplo de Jesucristo, vivimos para servir. Reconocemos las necesidades de quienes nos rodean y buscamos ser instrumentos de bendición, apoyo y esperanza en nuestra comunidad. <em>(Marcos 10:45)</em></p>
<h3>Compartiendo las buenas nuevas de Jesús</h3>
<p>Estamos comprometidos con la proclamación del evangelio. Creemos que la salvación se encuentra únicamente en Jesucristo y deseamos compartir este mensaje de esperanza con nuestra ciudad, nuestro país y el mundo. <em>(Mateo 28:18-20)</em></p>
<blockquote><p>“Pero nosotros predicamos a Cristo crucificado.” — 1 Corintios 1:23</p></blockquote>
HTML);

        $this->upsertPage($authorId, 'contacto', 'Contáctanos', 'Escríbenos, llámanos o visítanos. Será un gusto atenderte.', <<<'HTML'
<p>¿Tienes preguntas, necesitas oración o quieres visitarnos por primera vez? Escríbenos por WhatsApp o correo, o llámanos. También puedes acompañarnos cualquier domingo en Milla 8.1, entrando por Revisalud.</p>
HTML);
    }

    private function upsertPage(int $authorId, string $slug, string $title, string $excerpt, string $content, string $type = 'page', ?string $date = null): void
    {
        $data = [
            'title' => $title,
            'excerpt' => $excerpt,
            'content' => trim($content),
            'status' => 'published',
        ];

        if ($id = $this->connection->get('posts', 'id', ['post_type' => $type, 'slug' => $slug])) {
            $this->posts->update((int) $id, $data);

            return;
        }

        $this->posts->create($data + [
            'author_id' => $authorId,
            'post_type' => $type,
            'slug' => $slug,
            'published_at' => $date ? date('Y-m-d H:i:s', strtotime($date)) : date('Y-m-d H:i:s'),
        ]);
    }

    private function seedMenus(): void
    {
        // [etiqueta, url, hijos]; los hijos pueden tener sus propios hijos (no se muestran en el menú,
        // pero arman las páginas de sección y la ruta de navegación)
        $primary = [
            ['Congregación', '/congregacion', [
                ['Nuestra identidad en Cristo', '/nuestra-identidad-en-cristo'],
                ['Nuestra fe', '/nuestra-fe'],
                ['Nuestros principios y compromisos', '/nuestros-principios-y-compromisos'],
                ['Nuestras obras misioneras', '/obras-misioneras', [
                    ['El Copé, Coclé', '/el-cope-cocle'],
                    ['Guacuco, Tortí', '/guacuco-torti'],
                    ['Népono, Purú (Emberá)', '/nepono-puru-embera'],
                    ['Mongara Torro', '/mongara-torro'],
                    ['La Gavilana (Guna Yala)', '/la-gavilana-guna-yala'],
                    ['San Juan de Pequení (Emberá)', '/san-juan-de-pequeni-embera'],
                    ['La Bonga', '/la-bonga'],
                ]],
                ['Nuestras familias', '/nuestras-familias'],
            ]],
            ['Ministerios', '/ministerios', [
                ['Educación', '/educacion'],
                ['Juvenil', '/juvenil'],
                ['Adoración', '/adoracion'],
                ['Comunicación', '/comunicacion'],
                ['Niños', '/ninos'],
                ['Benevolencia', '/benevolencia'],
                ['Evangelismo', '/evangelismo'],
                ['Finanzas', '/finanzas'],
                ['ECEB', '/eceb'],
            ]],
            ['Actividades', '/actividades', [
                ['Horarios de reuniones', '/horarios'],
                ['Próximos eventos', '/eventos'],
                ['Lectura bíblica', '/lectura-biblica'],
                ['Sermones', '/sermones'],
                ['Proyectos', '/proyectos', [
                    ['Construcción del edificio', '/construccion-de-edificio'],
                ]],
            ]],
            ['Contáctanos', '/contacto', []],
        ];

        $footer = [
            ['Congregación', '/congregacion', []],
            ['Ministerios', '/ministerios', []],
            ['Actividades', '/actividades', []],
            ['Próximos eventos', '/eventos', []],
            ['Contáctanos', '/contacto', []],
        ];

        foreach (['primary' => ['Principal', $primary], 'footer' => ['Pie de página', $footer]] as $location => [$name, $items]) {
            $menu = $this->menus->findByLocation($location);
            $menuId = $menu ? (int) $menu['id'] : $this->menus->create($name, $location);

            $this->connection->delete('menu_items', ['menu_id' => $menuId]);

            foreach ($items as $order => [$label, $url, $children]) {
                $parentId = $this->menus->addItem($menuId, $label, $url, null, null, $order);

                foreach ($children as $childOrder => $child) {
                    $childId = $this->menus->addItem($menuId, $child[0], $child[1], null, $parentId, $childOrder);

                    foreach ($child[2] ?? [] as $grandOrder => [$grandLabel, $grandUrl]) {
                        $this->menus->addItem($menuId, $grandLabel, $grandUrl, null, $childId, $grandOrder);
                    }
                }
            }
        }
    }
}
