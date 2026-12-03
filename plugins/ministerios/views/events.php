<section class="bg-cream-100 py-16" aria-labelledby="ministry-events-title">
    <div class="container-site">
        <div class="mx-auto max-w-6xl">
            <div class="reveal mb-8 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <span class="eyebrow"><?= $this->e(__('Agenda')) ?></span>
                    <h2 id="ministry-events-title" class="mt-2 text-2xl font-bold text-gray-900 sm:text-3xl"><?= $this->e(__('Próximos eventos de :ministry', [':ministry' => $title])) ?></h2>
                </div>
                <a href="/eventos" class="btn-ghost"><?= $this->e(__('Todos los eventos')) ?></a>
            </div>

            <?php if ($events): ?>
                <div class="grid gap-5 md:grid-cols-2">
                    <?php foreach ($events as $i => $e): ?>
                        <a href="/eventos/<?= $this->e($e['slug']) ?>" class="reveal group flex gap-5 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-black/5 transition hover:-translate-y-0.5 hover:shadow-lg" style="transition-delay: <?= ($i % 2) * 80 ?>ms">
                            <span class="grid h-20 w-20 shrink-0 place-content-center rounded-2xl bg-brand-500 text-center text-white shadow-md shadow-brand-500/25">
                                <span class="block text-3xl font-extrabold leading-none"><?= $this->e($e['day'] ?: '—') ?></span>
                                <span class="mt-1 block text-xs font-bold uppercase tracking-widest text-earth-300"><?= $this->e($e['month']) ?></span>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-lg font-bold leading-snug text-gray-900 group-hover:text-brand-600"><?= $this->e($e['title']) ?></span>
                                <span class="mt-1 block text-sm text-gray-500"><?= $this->e($e['long_date']) ?><?= $e['time'] ? ' · ' . $this->e($e['time']) : '' ?></span>
                                <?php if ($e['lugar']): ?><span class="mt-0.5 block text-sm text-gray-500">📍 <?= $this->e($e['lugar']) ?></span><?php endif; ?>
                                <?php if (!empty($e['excerpt'])): ?>
                                    <span class="mt-2 block text-sm leading-relaxed text-gray-600 line-clamp-2"><?= $this->e($e['excerpt']) ?></span>
                                <?php endif; ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="reveal rounded-3xl bg-white px-6 py-10 text-center shadow-sm ring-1 ring-black/5">
                    <p class="font-serif text-xl italic text-brand-800"><?= $this->e(__('Pronto anunciaremos los próximos eventos de este ministerio.')) ?></p>
                    <p class="mt-2 text-gray-600"><?= $this->e(__('Mientras tanto, te esperamos en nuestras reuniones de cada semana.')) ?></p>
                    <a href="/horarios" class="btn-primary mt-6"><?= $this->e(__('Ver horarios')) ?></a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
