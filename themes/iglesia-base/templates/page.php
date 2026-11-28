<?php
// Relación con el menú principal: secciones (con subpáginas) y subpáginas (con hermanas)
$path = '/' . $post['slug'];
$section = null;
$parent = null;

foreach (($primaryMenuItems ?? []) as $item) {
    if (($item['url'] ?? '') === $path && !empty($item['children'])) {
        $section = $item;
    }

    foreach ($item['children'] ?? [] as $child) {
        if (($child['url'] ?? '') === $path) {
            $parent = $item;
        }
    }
}

// Resumen de cada subpágina para las tarjetas
$childPages = [];
foreach (($section['children'] ?? []) as $i => $child) {
    $slug = ltrim((string) $child['url'], '/');
    $row = db()->get('posts', ['excerpt', 'content', 'featured_media_id'], ['post_type' => 'page', 'slug' => $slug, 'status' => 'published']);
    $childPages[] = [
        'label' => $child['label'],
        'url' => $child['url'],
        'excerpt' => $row ? ($row['excerpt'] ?: mb_strimwidth(trim(strip_tags((string) $row['content'])), 0, 140, '…')) : '',
        'image' => $row ? media_url($row['featured_media_id'] ? (int) $row['featured_media_id'] : null) : null,
        'index' => $i,
    ];
}

$hasContent = trim(strip_tags($post['content'] ?? '', '<iframe>')) !== '';

// El extracto se muestra como subtítulo solo si no es simplemente el inicio del texto
$plain = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($post['content'] ?? ''), ENT_QUOTES, 'UTF-8')));
$excerpt = trim((string) ($post['excerpt'] ?? ''));
$showExcerpt = $excerpt !== '' && !str_starts_with($plain, rtrim($excerpt, '… '));
?>
<?php $this->insert('partials/header', array_merge(get_defined_vars(), ['pageTitle' => $post['title']])) ?>
<?php $this->insert('partials/page-header', [
    'eyebrow' => $parent['label'] ?? null,
    'heading' => $post['title'],
    'subheading' => $showExcerpt ? $excerpt : '',
]) ?>

<?php if ($parent): ?>
    <nav class="border-b border-gray-100 bg-white" aria-label="Ruta">
        <ol class="container-site flex flex-wrap items-center gap-2 py-3 text-sm text-gray-500">
            <li><a href="/" class="hover:text-brand-600">Inicio</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="<?= $this->e($parent['url']) ?>" class="hover:text-brand-600"><?= $this->e($parent['label']) ?></a></li>
            <li aria-hidden="true">/</li>
            <li class="font-semibold text-gray-800"><?= $this->e($post['title']) ?></li>
        </ol>
    </nav>
<?php endif; ?>

<?php if ($section): ?>
    <!-- Página de sección: tarjetas con sus subpáginas -->
    <section class="container-site py-16">
        <?php if ($hasContent): ?>
            <div class="prose prose-lg mx-auto mb-12 max-w-3xl text-center"><?= $post['content'] ?></div>
        <?php endif; ?>
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($childPages as $child): ?>
                <a href="<?= $this->e($child['url']) ?>" class="reveal group flex flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 transition duration-300 hover:-translate-y-1 hover:shadow-xl" style="transition-delay: <?= ($child['index'] % 3) * 80 ?>ms">
                    <?php if ($child['image']): ?>
                        <img src="<?= $this->e($child['image']) ?>" alt="" loading="lazy" class="aspect-[16/9] w-full object-cover transition duration-500 group-hover:scale-105">
                    <?php else: ?>
                        <div class="relative grid aspect-[16/9] place-items-center overflow-hidden <?= ['bg-gradient-to-br from-brand-500 to-brand-800', 'bg-gradient-to-br from-brand-700 to-brand-950', 'bg-gradient-to-br from-earth-500 to-earth-700'][$child['index'] % 3] ?>">
                            <svg class="absolute -right-4 -top-4 h-32 w-32 text-white/10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path d="M12 3v18M6 9h12"/></svg>
                            <span class="px-6 text-center font-serif text-2xl italic text-white"><?= $this->e($child['label']) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="flex flex-1 flex-col p-6">
                        <h2 class="text-lg font-bold text-gray-900 transition group-hover:text-brand-600"><?= $this->e($child['label']) ?></h2>
                        <?php if ($child['excerpt']): ?>
                            <p class="mt-2 text-sm leading-relaxed text-gray-500 line-clamp-3"><?= $this->e($child['excerpt']) ?></p>
                        <?php endif; ?>
                        <span class="mt-auto pt-4 text-sm font-bold text-brand-600">Ver más <span class="inline-block transition group-hover:translate-x-1">→</span></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php do_action('front.after_content', $post) ?>
<?php else: ?>
    <article class="container-site py-16">
        <?php if ($image = media_url(isset($post['featured_media_id']) ? (int) $post['featured_media_id'] : null)): ?>
            <img src="<?= $this->e($image) ?>" alt="" class="mx-auto -mt-28 mb-12 aspect-video w-full max-w-4xl rounded-3xl object-cover shadow-2xl">
        <?php endif; ?>
        <div class="prose prose-lg prose-headings:font-bold prose-a:text-brand-600 prose-blockquote:border-brand-400 mx-auto max-w-3xl">
            <?= $hasContent ? $post['content'] : '<p class="text-gray-400">Pronto agregaremos más información sobre esta sección.</p>' ?>
        </div>
    </article>
    <?php do_action('front.after_content', $post) ?>

    <?php if ($parent && count($parent['children']) > 1): ?>
        <!-- Otras páginas de la misma sección -->
        <section class="border-t border-gray-100 bg-brand-50/50 py-14">
            <div class="container-site">
                <p class="eyebrow">También en <?= $this->e(mb_strtolower($parent['label'])) ?></p>
                <ul class="mt-5 flex flex-wrap gap-3">
                    <?php foreach ($parent['children'] as $sibling): ?>
                        <?php $current = ($sibling['url'] ?? '') === $path; ?>
                        <li>
                            <a href="<?= $this->e($sibling['url']) ?>" <?= $current ? 'aria-current="page"' : '' ?>
                               class="inline-flex rounded-full px-4 py-2 text-sm font-semibold transition <?= $current ? 'bg-brand-600 text-white' : 'bg-white text-gray-700 ring-1 ring-gray-200 hover:text-brand-600 hover:ring-brand-300' ?>">
                                <?= $this->e($sibling['label']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    <?php endif; ?>
<?php endif; ?>

<?php $this->insert('partials/footer', get_defined_vars()) ?>
