<?php
$place = $event['lugar'] ?: option('address', '');
$mapUrl = $event['mapa_url'] ?: ($place ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($place) : null);
?>
<?php $this->insert('partials/header', array_merge(get_defined_vars(), ['pageTitle' => $event['title'], 'post' => $event])) ?>
<?php $this->insert('partials/page-header', ['eyebrow' => $isPast ? __('Evento anterior') : __('Próximo evento'), 'heading' => $event['title'], 'subheading' => $event['excerpt'] ?? '']) ?>

<nav class="border-b border-gray-100 bg-white" aria-label="<?= $this->e(__('Ruta')) ?>">
    <ol class="container-site flex flex-wrap items-center gap-2 py-3 text-sm text-gray-500">
        <li><a href="/" class="hover:text-brand-600"><?= $this->e(__('Inicio')) ?></a></li>
        <li aria-hidden="true">/</li>
        <li><a href="/eventos" class="hover:text-brand-600"><?= $this->e(__('Próximos eventos')) ?></a></li>
        <li aria-hidden="true">/</li>
        <li class="font-semibold text-gray-800"><?= $this->e($event['title']) ?></li>
    </ol>
</nav>

<article class="container-site grid gap-10 py-16 lg:grid-cols-3">
    <aside class="lg:order-2">
        <div class="space-y-5 rounded-3xl bg-white p-6 shadow-lg ring-1 ring-gray-100 lg:sticky lg:top-28">
            <div class="flex items-center gap-4">
                <span class="grid h-16 w-16 shrink-0 place-content-center rounded-2xl bg-brand-600 text-center text-white">
                    <span class="block text-2xl font-extrabold leading-none"><?= $this->e($event['day'] ?: '—') ?></span>
                    <span class="block text-[11px] font-bold uppercase tracking-widest"><?= $this->e($event['month']) ?></span>
                </span>
                <span>
                    <span class="block font-bold text-gray-900"><?= $this->e($event['long_date']) ?></span>
                    <?php if ($event['time']): ?><span class="block text-sm text-gray-500"><?= $this->e($event['time']) ?></span><?php endif; ?>
                </span>
            </div>
            <?php if ($place): ?>
                <p class="flex gap-3 text-sm text-gray-600">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-brand-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.14-7.5 11.25-7.5 11.25S4.5 17.64 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg>
                    <?= $this->e($place) ?>
                </p>
            <?php endif; ?>
            <div class="grid gap-2">
                <?php if ($event['calendar_url'] && !$isPast): ?>
                    <a href="<?= $this->e($event['calendar_url']) ?>" target="_blank" rel="noopener" class="btn-primary w-full"><?= $this->e(__('Agregar a mi calendario')) ?></a>
                <?php endif; ?>
                <?php if ($mapUrl): ?>
                    <a href="<?= $this->e($mapUrl) ?>" target="_blank" rel="noopener" class="btn-ghost w-full"><?= $this->e(__('Cómo llegar')) ?></a>
                <?php endif; ?>
            </div>
        </div>
    </aside>

    <div class="lg:col-span-2 lg:order-1">
        <div class="prose prose-lg prose-a:text-brand-600 max-w-none">
            <?= trim(strip_tags($event['content'] ?? '')) !== '' ? $event['content'] : '<p>' . $this->e(__('Pronto compartiremos más detalles de este evento.')) . '</p>' ?>
        </div>
        <a href="/eventos" class="mt-12 inline-block font-bold text-brand-600 hover:text-brand-700">← <?= $this->e(__('Todos los eventos')) ?></a>
    </div>
</article>
<?php do_action('front.after_content', $event) ?>

<?php $this->insert('partials/footer', get_defined_vars()) ?>
