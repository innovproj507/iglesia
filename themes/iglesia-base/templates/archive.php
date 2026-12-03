<?php $blogTitle = option('blog_title') ?: __('Noticias y reflexiones'); ?>
<?php $this->insert('partials/header', array_merge(get_defined_vars(), ['pageTitle' => $blogTitle])) ?>
<?php $this->insert('partials/page-header', ['heading' => $blogTitle, 'subheading' => option('blog_subtitle') ?: __('Lo que Dios está haciendo en nuestra comunidad.')]) ?>

<div class="container-site py-20">
    <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach (($posts ?? []) as $post): ?>
            <?= $this->fetch('partials/card-post', ['post' => $post, 'href' => '/' . $post['slug']]) ?>
        <?php endforeach; ?>
        <?php if (empty($posts)): ?>
            <p class="col-span-full py-12 text-center text-gray-400"><?= $this->e(__('Aún no hay entradas publicadas.')) ?></p>
        <?php endif; ?>
    </div>

    <?php $pages = (int) ceil(($total ?? 0) / max($perPage ?? 12, 1)); ?>
    <?php if ($pages > 1): ?>
        <nav class="mt-14 flex flex-wrap items-center justify-center gap-2" aria-label="<?= $this->e(__('Paginación')) ?>">
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <a href="/blog<?= $i > 1 ? '?page=' . $i : '' ?>" <?= $i === ($page ?? 1) ? 'aria-current="page"' : '' ?>
                   class="grid h-11 min-w-[2.75rem] place-items-center rounded-full px-3 text-sm font-bold transition <?= $i === ($page ?? 1) ? 'bg-brand-600 text-white' : 'bg-white text-gray-600 ring-1 ring-gray-200 hover:text-brand-600' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
</div>

<?php $this->insert('partials/footer', get_defined_vars()) ?>
