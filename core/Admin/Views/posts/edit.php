<?php $this->layout('admin::layout', ['title' => $title, 'currentUser' => $currentUser, 'menuItems' => $menuItems, 'activeMenu' => $activeMenu, 'eyebrow' => 'Contenido']) ?>
<?php
$icon = fn (string $name, string $class = 'h-5 w-5') => $this->fetch('admin::partials/icon', ['name' => $name, 'class' => $class]);
$publicUrl = null;
if ($post && $post['status'] === 'published') {
    $publicUrl = match ($post['post_type']) {
        'sermon' => '/sermones/' . $post['slug'],
        'evento' => '/eventos/' . $post['slug'],
        'page', 'post' => '/' . $post['slug'],
        default => null,
    };
}
?>

<?php $this->start('actions') ?>
    <a href="/admin/posts?type=<?= $this->e($postType) ?>" class="btn-secondary">← Volver</a>
    <?php if ($publicUrl): ?>
        <a href="<?= $this->e($publicUrl) ?>" target="_blank" class="btn-secondary"><?= $icon('external', 'h-4 w-4') ?> Ver en el sitio</a>
    <?php endif; ?>
<?php $this->stop() ?>

<form method="post" action="<?= $post ? '/admin/posts/' . (int) $post['id'] : '/admin/posts' ?>" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-3">
    <?= csrf_field() ?>
    <input type="hidden" name="post_type" value="<?= $this->e($postType) ?>">

    <div class="space-y-6 lg:col-span-2">
        <div class="card space-y-5 p-6">
            <div>
                <label class="label" for="title">Título</label>
                <input id="title" type="text" name="title" value="<?= $this->e($post['title'] ?? '') ?>" required class="input text-base font-semibold">
            </div>
            <div>
                <label class="label" for="content">Contenido</label>
                <textarea id="content" name="content" rows="16" class="input font-mono text-[13px] leading-relaxed"><?= $this->e($post['content'] ?? '') ?></textarea>
                <p class="hint">Admite HTML: &lt;h2&gt;, &lt;p&gt;, &lt;strong&gt;, &lt;blockquote&gt;, &lt;a href=""&gt;…</p>
            </div>
            <div>
                <label class="label" for="excerpt">Extracto</label>
                <textarea id="excerpt" name="excerpt" rows="3" class="input"><?= $this->e($post['excerpt'] ?? '') ?></textarea>
                <p class="hint">Resumen corto que aparece en tarjetas y encabezados.</p>
            </div>
        </div>

        <?php $english = $post ? app(\Cms\Content\PostRepository::class)->allMeta((int) $post['id']) : []; ?>
        <details class="card group p-6" <?= trim((string) ($english['content_en'] ?? '')) === '' && trim((string) ($english['title_en'] ?? '')) === '' ? '' : 'open' ?>>
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                <span class="card-title"><span class="grid h-8 w-8 place-items-center rounded-lg bg-sky-50 text-xs font-extrabold text-sky-600 dark:bg-sky-500/10">EN</span> Versión en inglés</span>
                <span class="text-xs text-gray-400 group-open:hidden">Opcional · se muestra en /en<?= $post ? '/' . $this->e($post['slug']) : '' ?></span>
            </summary>
            <input type="hidden" name="i18n_present" value="1">
            <div class="mt-5 space-y-5">
                <p class="hint !mt-0">Si dejas un campo vacío, la versión en inglés del sitio mostrará el texto en español.</p>
                <div>
                    <label class="label" for="title_en">Title</label>
                    <input id="title_en" type="text" name="title_en" value="<?= $this->e($english['title_en'] ?? '') ?>" class="input font-semibold">
                </div>
                <div>
                    <label class="label" for="content_en">Content</label>
                    <textarea id="content_en" name="content_en" rows="12" class="input font-mono text-[13px] leading-relaxed"><?= $this->e($english['content_en'] ?? '') ?></textarea>
                </div>
                <div>
                    <label class="label" for="excerpt_en">Excerpt</label>
                    <textarea id="excerpt_en" name="excerpt_en" rows="2" class="input"><?= $this->e($english['excerpt_en'] ?? '') ?></textarea>
                </div>
            </div>
        </details>

        <?php if ($post): ?>
            <?php do_action('admin.post.edit.meta_boxes', $post); ?>
        <?php endif; ?>
    </div>

    <aside class="space-y-6">
        <div class="card space-y-5 p-6 lg:sticky lg:top-28">
            <h2 class="card-title">Publicación</h2>
            <div>
                <label class="label" for="status">Estado</label>
                <select id="status" name="status" class="input">
                    <?php foreach (['draft' => 'Borrador', 'published' => 'Publicado'] as $value => $label): ?>
                        <option value="<?= $value ?>" <?= ($post['status'] ?? 'draft') === $value ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="label" for="slug">Slug (URL)</label>
                <input id="slug" type="text" name="slug" value="<?= $this->e($post['slug'] ?? '') ?>" placeholder="se-genera-del-titulo" class="input">
            </div>
            <?php if ($post): ?>
                <dl class="space-y-2 rounded-xl bg-gray-50 p-4 text-xs dark:bg-slate-800/60">
                    <div class="flex justify-between"><dt class="text-gray-400">Creado</dt><dd class="font-semibold"><?= $this->e(format_date($post['created_at'])) ?></dd></div>
                    <div class="flex justify-between"><dt class="text-gray-400">Actualizado</dt><dd class="font-semibold"><?= $this->e(time_ago($post['updated_at'])) ?></dd></div>
                </dl>
            <?php else: ?>
                <p class="hint">Los campos extra (predicador, video…) aparecen después de guardar por primera vez.</p>
            <?php endif; ?>
            <button type="submit" class="btn-primary w-full"><?= $icon('check', 'h-4 w-4') ?> Guardar</button>
        </div>
    </aside>
</form>
