<?php
$instagram = ($socialLinks ?? [])['instagram'] ?? null;
$card = function (array $e, bool $past = false) {
    ob_start(); ?>
    <a href="/eventos/<?= $this->e($e['slug']) ?>" class="reveal group flex gap-5 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-100 transition hover:-translate-y-0.5 hover:shadow-lg <?= $past ? 'opacity-75 hover:opacity-100' : '' ?>">
        <span class="grid h-20 w-20 shrink-0 place-content-center rounded-2xl text-center <?= $past ? 'bg-gray-100 text-gray-500' : 'bg-brand-600 text-white shadow-md shadow-brand-600/25' ?>">
            <span class="block text-3xl font-extrabold leading-none"><?= $this->e($e['day'] ?: '—') ?></span>
            <span class="mt-1 block text-xs font-bold uppercase tracking-widest"><?= $this->e($e['month']) ?></span>
        </span>
        <span class="min-w-0 flex-1">
            <span class="block text-lg font-bold leading-snug text-gray-900 group-hover:text-brand-600"><?= $this->e($e['title']) ?></span>
            <span class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm text-gray-500">
                <span><?= $this->e($e['long_date']) ?><?= $e['time'] ? ' · ' . $this->e($e['time']) : '' ?></span>
                <?php if ($e['lugar']): ?><span>📍 <?= $this->e($e['lugar']) ?></span><?php endif; ?>
            </span>
            <?php if (!empty($e['excerpt'])): ?>
                <span class="mt-2 block text-sm leading-relaxed text-gray-600 line-clamp-2"><?= $this->e($e['excerpt']) ?></span>
            <?php endif; ?>
        </span>
    </a>
    <?php return ob_get_clean();
};
?>
<?php $this->insert('partials/header', array_merge(get_defined_vars(), ['pageTitle' => 'Próximos eventos'])) ?>
<?php $this->insert('partials/page-header', ['eyebrow' => 'Actividades', 'heading' => 'Próximos eventos', 'subheading' => 'Marca tu calendario y acompáñanos.']) ?>

<section class="container-site py-16">
    <div class="mx-auto max-w-4xl">
        <?php if ($upcoming): ?>
            <div class="grid gap-4">
                <?php foreach ($upcoming as $event): ?>
                    <?= $card($event) ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="rounded-3xl bg-brand-50/60 px-6 py-14 text-center">
                <p class="font-serif text-2xl italic text-brand-800">Pronto anunciaremos nuestros próximos eventos.</p>
                <p class="mt-3 text-gray-600">Mientras tanto, te esperamos en nuestras reuniones de cada semana.</p>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <a href="/horarios" class="btn-primary">Ver horarios</a>
                    <?php if ($instagram): ?><a href="<?= $this->e($instagram) ?>" target="_blank" rel="noopener" class="btn-ghost">Síguenos en Instagram</a><?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($past): ?>
            <h2 class="mb-5 mt-16 text-xl font-bold text-gray-900">Eventos anteriores</h2>
            <div class="grid gap-4">
                <?php foreach ($past as $event): ?>
                    <?= $card($event, true) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php $this->insert('partials/footer', get_defined_vars()) ?>
