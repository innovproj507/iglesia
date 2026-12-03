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

    /** Horarios de reuniones ("Título | Horario | Día"). */
    public const SCHEDULE = [
        'Oración en grupos | 9:00 – 9:25 AM | Todos los domingos',
        'Clases bíblicas | 9:30 – 10:25 AM | Todos los domingos',
        'Culto de adoración | 10:30 AM – 12:00 MD | Todos los domingos',
        'Clases virtuales | 7:00 – 8:00 PM | Miércoles y viernes · Zoom y FB Live',
    ];

    public const SEO_DESCRIPTION = 'Iglesia de Cristo en Panamá (Milla 8.1). Cada domingo: oración 9:00 AM, clases bíblicas 9:30 AM y culto 10:30 AM. Ven tal como eres, te esperamos.';
    public const SEO_DESCRIPTION_EN = 'Church of Christ in Panama City (Milla 8.1). Every Sunday: prayer 9:00 AM, Bible classes 9:30 AM and worship 10:30 AM. Come as you are, we are waiting for you.';

    public const SCHEDULE_EN = [
        'Group prayer | 9:00 – 9:25 AM | Every Sunday',
        'Bible classes | 9:30 – 10:25 AM | Every Sunday',
        'Worship service | 10:30 AM – 12:00 PM | Every Sunday',
        'Online classes | 7:00 – 8:00 PM | Wednesdays and Fridays · Zoom and FB Live',
    ];

    private const BIBLE_CLASS_TEXT = 'Cada domingo de 9:30 a 10:25 AM estudiamos la Palabra juntos. Hay una clase para cada edad.';
    private const BIBLE_CLASS_TEXT_EN = 'Every Sunday from 9:30 to 10:25 AM we study the Word together. There is a class for every age.';

    public function run(int $authorId): void
    {
        $this->seedMedia($authorId);
        $this->seedOptions();
        $this->seedPages($authorId);
        $this->seedOldSiteContent($authorId);
        $this->seedMenus();
        $this->seedEnglish(true);
    }

    /**
     * Solo páginas, entradas del sitio anterior, menú y su versión en inglés (no toca ajustes ni medios).
     * Las traducciones al inglés ya escritas en el admin se respetan, salvo que $overwriteEnglish sea true.
     */
    public function runContent(int $authorId, bool $overwriteEnglish = false): void
    {
        $this->seedOldSiteContent($authorId);
        $this->seedMenus();
        $this->seedEnglish($overwriteEnglish);
        $this->seedSchedule();

        // Plugins de los que depende el sitio (el menú enlaza a /eventos, /sermones, etc.)
        $plugins = app(\Cms\Plugins\PluginManager::class);

        foreach (['seo', 'sermones', 'eventos', 'galeria', 'ministerios', 'visitas', 'pasos'] as $slug) {
            if ($plugins->manifest($slug) && !$plugins->isActive($slug)) {
                $plugins->activate($slug);
            }
        }

        // Descripción para Google: solo reemplaza la genérica (el lema), no una escrita en Admin → SEO.
        $descriptions = [
            'seo_default_description' => [self::SEO_DESCRIPTION, ['Un lugar donde puedes encontrarte con Jesús']],
            'seo_default_description_en' => [self::SEO_DESCRIPTION_EN, ['A place where you can meet Jesus']],
        ];

        foreach ($descriptions as $name => [$text, $generic]) {
            if (in_array($this->options->get($name), array_merge([null, ''], $generic), true)) {
                $this->options->set($name, $text);
            }
        }

        // Logo vectorial: solo reemplaza el PNG anterior, no un logo personalizado.
        if (in_array($this->options->get('logo'), [null, '', '/assets/brand/logo.png'], true)) {
            $this->options->set('logo', '/assets/brand/logo.svg');
        }
    }

    /**
     * Horarios de reuniones en español e inglés, y el texto de la tarjeta "Clases bíblicas" de la portada.
     * Ojo: reemplaza los horarios escritos en Admin → Ajustes por los de SCHEDULE / SCHEDULE_EN.
     */
    public function seedSchedule(): void
    {
        $this->options->set('service_times', self::SCHEDULE);
        $this->options->set('service_times_en', self::SCHEDULE_EN);

        foreach (['next_steps' => self::BIBLE_CLASS_TEXT, 'next_steps_en' => self::BIBLE_CLASS_TEXT_EN] as $name => $text) {
            $steps = $this->options->get($name);

            if (is_array($steps) && isset($steps[0]['text'])) {
                $steps[0]['text'] = $text;
                $this->options->set($name, $steps);
            }
        }
    }

    /**
     * Versión en inglés (data/en.json): postmeta title_en, excerpt_en, content_en de cada página/entrada
     * y opciones "{nombre}_en" (tagline_en, hero_slides_en…). Devuelve cuántos contenidos se actualizaron.
     */
    public function seedEnglish(bool $overwrite = false): int
    {
        $file = __DIR__ . '/data/en.json';

        if (!is_file($file)) {
            return 0;
        }

        $data = json_decode(file_get_contents($file), true);
        $updated = 0;

        foreach ($data['posts'] ?? [] as $key => $fields) {
            [$type, $slug] = explode(':', $key, 2);
            $id = (int) $this->connection->get('posts', 'id', ['post_type' => $type, 'slug' => $slug]);

            if (!$id) {
                continue;
            }

            $meta = $this->posts->allMeta($id);
            $changed = false;

            foreach (['title', 'excerpt', 'content'] as $field) {
                if (($fields[$field] ?? '') === '' || (!$overwrite && trim((string) ($meta[$field . '_en'] ?? '')) !== '')) {
                    continue;
                }

                $this->posts->setMeta($id, $field . '_en', $fields[$field]);
                $changed = true;
            }

            $updated += (int) $changed;
        }

        foreach ($data['options'] ?? [] as $name => $value) {
            $current = $this->options->get($name . '_en');

            if ($overwrite || $current === null || $current === '' || $current === []) {
                $this->options->set($name . '_en', $value);
            }
        }

        return $updated;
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
        $this->upsertPage($authorId, 'actividades', 'Actividades', 'Reuniones, eventos, lectura bíblica, clases bíblicas, sermones y proyectos de la congregación.',
            '<p>Te invitamos a ser parte de la vida de la iglesia: nuestras reuniones semanales, los eventos especiales, la Palabra y los proyectos que impulsamos juntos.</p>');

        $groups = $this->connection->get('posts', 'content', ['post_type' => 'page', 'slug' => 'grupos-de-crecimiento']) ?: '';
        $this->upsertPage($authorId, 'horarios', 'Horarios de reuniones', 'Cuándo y dónde nos reunimos cada semana.',
            '<h2>Grupos de crecimiento</h2>' . "
" . $groups);

        // Clases bíblicas (datos del ministerio de Educación y del horario dominical)
        $this->upsertPage($authorId, 'clases-biblicas', 'Clases bíblicas', 'Cada domingo de 9:30 a 10:25 AM estudiamos la Palabra juntos. Hay una clase para cada edad.', implode("\n", [
            '<p class="lead">Cada domingo de <strong>9:30 a 10:25 AM</strong>, antes del culto de adoración, estudiamos juntos la Palabra de Dios. Hay una clase para cada edad y los visitantes siempre son bienvenidos.</p>',
            '<p><img src="' . self::IMG . 'clases-biblicas.jpg" alt="Clases bíblicas"></p>',
            '<h2>Clases dominicales</h2>',
            '<ul>',
            '<li>Clase de adultos</li>',
            '<li>Clase de jóvenes universitarios</li>',
            '<li>Clase de niños de 4 a 8 años</li>',
            '<li>Clase de niños de 9 a 12 años</li>',
            '<li>Clase de jóvenes de 13 a 17 años</li>',
            '</ul>',
            '<h2>Clases virtuales</h2>',
            '<p>Los <strong>miércoles y viernes de 7:00 a 8:00 PM</strong> seguimos estudiando la Biblia en línea, por Zoom y Facebook Live.</p>',
            '<h2>¿Es tu primera vez?</h2>',
            '<p>También tenemos clases para visitantes y para quienes acaban de bautizarse. <a href="/contacto">Escríbenos</a> y te ayudamos a encontrar tu clase.</p>',
            '<p>Las clases las coordina el <a href="/educacion">ministerio de Educación</a>.</p>',
        ]));

        // Staff: los líderes se cargan desde el admin (foto, cargo y resumen); aquí solo la introducción
        $this->upsertPage($authorId, 'staff', 'Staff', 'Conoce a los líderes que sirven y guían a nuestra congregación.',
            '<p>Dios ha dado a su iglesia hombres y mujeres que sirven con amor y dedicación. Te presentamos a quienes guían y acompañan a nuestra congregación en su labor ministerial.</p>');

        // Visítanos (botón del encabezado): qué esperar el primer domingo + formulario "Planifica tu visita"
        $steps = [
            ['Al llegar', 'Hermanos de la congregación te darán la bienvenida en la entrada. Cuéntales que es tu primera visita y con gusto te orientarán y te acompañarán.'],
            ['Ven tal como eres', 'Lo importante es que estés con nosotros. Siéntate donde prefieras y siéntete en casa desde el primer momento.'],
            ['Oración y clases bíblicas', 'Antes del culto oramos en grupos y luego tenemos clases bíblicas, con una clase para cada edad: adultos, jóvenes y niños.'],
            ['El culto de adoración', 'Nos reunimos para cantar alabanzas a Dios, orar, participar de la Cena del Señor y escuchar un mensaje centrado en la Biblia.'],
            ['Tus niños', 'Los niños tienen sus propias clases bíblicas según su edad (de 4 a 8, de 9 a 12 y de 13 a 17 años), donde aprenden la Palabra de forma sencilla.'],
            ['Después del culto', 'Quédate a conocer a la familia de la iglesia. Si quieres conocer más de la fe, también tenemos clases para visitantes y nuevos creyentes.'],
        ];
        $this->upsertPage($authorId, 'visitanos', 'Visítanos', 'Todo lo que necesitas saber para tu primera visita.',
            '<div class="visit-expect">' . "\n" . implode("\n", array_map(fn ($s) => "<article><h3>{$s[0]}</h3><p>{$s[1]}</p></article>", $steps)) . "\n</div>");

        $this->seedNextSteps($authorId);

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
            'logo' => '/assets/brand/logo.svg',
            'address' => 'Milla 8.1, entrando por Revisalud, Panamá',
            'map_query' => 'Iglesia de Cristo Metropolitana, Panamá',
            'maps_url' => 'https://www.google.com/maps/place/Iglesia+de+Cristo+Metropolitana/@9.0715841,-79.5198664,16z',
            'phone' => '+507 315 0103',
            'email' => 'idecristom@gmail.com',
            'whatsapp' => '+507 315 0103',
            'live_url' => '',
            'hero_image' => self::IMG . 'hero-slide2-v2.jpg',
            'social_links' => ['instagram' => 'https://www.instagram.com/icmetropolitana/'],
            'service_times' => self::SCHEDULE,
            'schedule_note' => 'Todos los domingos en Milla 8.1. Ven tal como eres: te recibiremos con los brazos abiertos y la Palabra de Dios.',
            'welcome_text' => "Somos una comunidad cristiana fundamentada en la Biblia, dedicada a amar a Dios y servir al prójimo. Creemos en el poder transformador del Evangelio y buscamos vivir de acuerdo a las enseñanzas de Jesús cada día.\n\nSi buscas un lugar donde puedas conocer más de la Palabra, fortalecer tu espíritu y encontrar una familia espiritual, ¡te estamos esperando!",
            'welcome_images' => [self::IMG . 'hero-slide3-v3.jpg', self::IMG . 'hero-slide4-v3.jpg', self::IMG . 'hero-slide5.jpg'],
            'mission' => 'Glorificar a Dios, edificar a los creyentes y proclamar el evangelio de Jesucristo a toda persona, haciendo discípulos que vivan para la honra y la gloria de Dios.',
            'mission_quote' => 'Siguiendo a Cristo, sirviendo con amor y compartiendo esperanza.',
            'hero_slides' => [
                ['image' => self::IMG . 'hero-culto-1.jpg', 'text' => 'Así que la fe es por el oír, y el oír, por la palabra de Dios.', 'ref' => 'Romanos 10:17'],
                ['image' => self::IMG . 'hero-culto-2.jpg', 'text' => 'Por eso os dije que moriréis en vuestros pecados; porque si no creéis que yo soy, en vuestros pecados moriréis.', 'ref' => 'Juan 8:24'],
                ['image' => self::IMG . 'hero-culto-3.jpg', 'text' => 'Así que, arrepentíos y convertíos, para que sean borrados vuestros pecados; para que vengan de la presencia del Señor tiempos de refrigerio.', 'ref' => 'Hechos 3:19'],
                ['image' => self::IMG . 'hero-culto-4.jpg', 'text' => 'Que si confesares con tu boca que Jesús es el Señor, y creyeres en tu corazón que Dios le levantó de los muertos, serás salvo.', 'ref' => 'Romanos 10:9-10'],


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
                ['title' => 'Clases bíblicas', 'text' => self::BIBLE_CLASS_TEXT, 'image' => self::IMG . 'clases-biblicas.jpg', 'url' => '/#horarios', 'cta' => 'Ver horarios'],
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

    /**
     * Próximos pasos: página de sección y sus subpáginas. Los formularios (oración, bautismo, servir…)
     * los agrega el plugin "pasos" debajo del texto de cada página.
     */
    private function seedNextSteps(int $authorId): void
    {
        $verse = fn (string $text, string $ref) => '<blockquote><p>' . $text . '</p><p><strong>' . $ref . '</strong></p></blockquote>';

        $pages = [
            ['proximos-pasos', 'Próximos pasos', 'Da tu siguiente paso en tu caminar con Cristo.',
                '<p>Seguir a Jesús es un camino que recorremos juntos. Estés donde estés en tu fe, aquí encontrarás cómo dar tu próximo paso: conocer a Jesús, bautizarte, servir, orar y ofrendar.</p>'],
            ['mi-proximo-paso', '¿Cuál es mi próximo paso?', 'Te acompañamos a crecer como discípulo de Jesús.', implode("\n", [
                '<p class="lead">Jesús nos llamó a hacer discípulos y a enseñarles a guardar todo lo que Él mandó. Nuestro deseo es acompañarte para que conozcas a Cristo, crezcas en tu fe y descubras cómo servir con los dones que Dios te ha dado.</p>',
                $verse('Por tanto, id, y haced discípulos a todas las naciones, bautizándolos en el nombre del Padre, y del Hijo, y del Espíritu Santo; enseñándoles que guarden todas las cosas que os he mandado.', 'Mateo 28:19-20'),
                '<h2>Elige tu próximo paso</h2>',
                '<ul>',
                '<li><a href="/conoce-a-jesus"><strong>Conoce a Jesús</strong></a>: descubre quién es Él y lo que ha hecho por ti.</li>',
                '<li><a href="/bautismo"><strong>Bautismo</strong></a>: conoce lo que la Biblia enseña y da el paso de obedecer al Evangelio.</li>',
                '<li><a href="/clases-biblicas"><strong>Clases bíblicas</strong></a>: estudia la Palabra cada domingo, con una clase para cada edad.</li>',
                '<li><a href="/servir"><strong>Servir</strong></a>: pon tus dones al servicio de Dios en uno de nuestros ministerios.</li>',
                '<li><a href="/oracion"><strong>Oración</strong></a>: déjanos orar por ti.</li>',
                '<li><a href="/ofrendar"><strong>Ofrendar</strong></a>: honra a Dios con generosidad.</li>',
                '</ul>',
            ])],
            ['conoce-a-jesus', 'Conoce a Jesús', 'La decisión más importante de tu vida.', implode("\n", [
                '<p class="lead">Jesús es el Hijo de Dios, que vino al mundo para salvarnos. Vivió sin pecado, murió en la cruz por nuestros pecados y resucitó al tercer día. Hoy te invita a seguirle y a tener vida en Él.</p>',
                $verse('Porque de tal manera amó Dios al mundo, que ha dado a su Hijo unigénito, para que todo aquel que en él cree, no se pierda, mas tenga vida eterna.', 'Juan 3:16'),
                '<h2>¿Quién es Jesús?</h2>',
                '<p>Jesús dijo: “Yo soy el camino, y la verdad, y la vida; nadie viene al Padre, sino por mí” (Juan 14:6). En Él encontramos el perdón de los pecados, la paz con Dios y una nueva vida.</p>',
                '<h2>¿Cómo puedo conocerle más?</h2>',
                '<p>La mejor manera es abrir la Biblia y estudiarla con alguien. Será un gusto acompañarte a leer los Evangelios, responder tus preguntas y orar contigo.</p>',
            ])],
            ['bautismo', 'Bautismo', 'Lo que la Biblia enseña sobre el bautismo.', implode("\n", [
                '<p class="lead">Creemos que la salvación es un regalo de Dios, ofrecido por su gracia mediante Jesucristo. El ser humano responde al Evangelio mediante la fe, el arrepentimiento y el bautismo, conforme a la enseñanza del Nuevo Testamento.</p>',
                $verse('Arrepentíos, y bautícese cada uno de vosotros en el nombre de Jesucristo para perdón de los pecados; y recibiréis el don del Espíritu Santo.', 'Hechos 2:38'),
                '<h2>¿Qué significa bautizarse?</h2>',
                '<p>En el bautismo somos sepultados con Cristo y resucitamos con Él para andar en vida nueva (Romanos 6:3-4). Es el momento en que nos revestimos de Cristo (Gálatas 3:27) y comenzamos una nueva vida como sus discípulos.</p>',
                '<h2>¿Tienes preguntas?</h2>',
                '<p>Si quieres estudiar lo que la Biblia enseña sobre el bautismo o deseas bautizarte, nos encantaría conversar contigo.</p>',
            ])],
            ['servir', 'Servir', 'Pon tus dones al servicio de Dios y de los demás.', implode("\n", [
                '<p class="lead">Siguiendo el ejemplo de nuestro Señor Jesucristo, quien no vino para ser servido sino para servir, procuramos servirnos unos a otros con amor y humildad. Cada miembro tiene un lugar en el cuerpo de Cristo.</p>',
                $verse('Cada uno según el don que ha recibido, minístrelo a los otros, como buenos administradores de la multiforme gracia de Dios.', '1 Pedro 4:10'),
                '<h2>¿Dónde puedo servir?</h2>',
                '<p>Conoce nuestros <a href="/ministerios">ministerios</a>: educación, jóvenes, adoración, comunicación, niños, benevolencia, evangelismo y más. Cuéntanos en cuál te gustaría servir y te pondremos en contacto con su líder.</p>',
            ])],
            ['oracion', 'Oración', 'Será un honor orar por ti.', implode("\n", [
                '<p class="lead">Creemos en el poder de la oración. Como familia de la iglesia, llevamos ante Dios las cargas, las necesidades y las alegrías de los demás.</p>',
                $verse('Por nada estéis afanosos, sino sean conocidas vuestras peticiones delante de Dios en toda oración y ruego, con acción de gracias.', 'Filipenses 4:6'),
                '<p>Si estás pasando por un momento difícil, o hay alguien en tu corazón por quien quieres que oremos, compártelo con nosotros. Tu petición la verán solo los hermanos encargados de orar por ella.</p>',
            ])],
            ['ofrendar', 'Ofrendar', 'Honramos a Dios con generosidad.', implode("\n", [
                '<p class="lead">Ofrendar es un acto de adoración y gratitud a Dios por todo lo que nos ha dado. Con nuestras ofrendas sostenemos la obra de la iglesia: la enseñanza de la Palabra, la ayuda a los necesitados y las obras misioneras.</p>',
                $verse('Cada uno dé como propuso en su corazón: no con tristeza, ni por necesidad, porque Dios ama al dador alegre.', '2 Corintios 9:7'),
                '<h2>¿Cómo puedo ofrendar?</h2>',
                '<p>Cada domingo, durante el culto de adoración, tenemos un momento para ofrendar. Si eres visitante, no te sientas obligado a dar: nos alegra que estés con nosotros.</p>',
                '<p>Si deseas información sobre otras formas de ofrendar, <a href="/contacto">escríbenos</a>.</p>',
            ])],
        ];

        foreach ($pages as [$slug, $title, $excerpt, $content]) {
            $this->upsertPage($authorId, $slug, $title, $excerpt, $content);
        }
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
                ['Clases bíblicas', '/clases-biblicas'],
                ['Sermones', '/sermones'],
                ['Proyectos', '/proyectos', [
                    ['Construcción del edificio', '/construccion-de-edificio'],
                ]],
            ]],
            ['Próximos pasos', '/proximos-pasos', [
                ['¿Cuál es mi próximo paso?', '/mi-proximo-paso'],
                ['Conoce a Jesús', '/conoce-a-jesus'],
                ['Bautismo', '/bautismo'],
                ['Servir', '/servir'],
                ['Oración', '/oracion'],
                ['Ofrendar', '/ofrendar'],
            ]],
            ['Staff', '/staff', []],
            ['Contáctanos', '/contacto', []],
        ];

        $footer = [
            ['Congregación', '/congregacion', []],
            ['Ministerios', '/ministerios', []],
            ['Actividades', '/actividades', []],
            ['Próximos eventos', '/eventos', []],
            ['Staff', '/staff', []],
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
