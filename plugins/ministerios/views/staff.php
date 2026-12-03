<section class="container-site pb-20" aria-label="<?= $this->e(__('Staff')) ?>">
    <div class="mx-auto max-w-6xl">
        <?php if ($people): ?>
            <ul class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($people as $i => $p): ?>
                    <li class="reveal flex flex-col overflow-hidden rounded-3xl bg-white shadow-lg ring-1 ring-gray-100 transition hover:-translate-y-1 hover:shadow-xl" style="transition-delay: <?= ($i % 3) * 90 ?>ms">
                        <div class="relative aspect-[4/5] overflow-hidden bg-cream-100">
                            <?php if ($p['photo']): ?>
                                <img src="<?= $this->e($p['photo']) ?>" alt="<?= $this->e($p['name']) ?>" loading="lazy" class="h-full w-full object-cover">
                            <?php else: ?>
                                <span class="grid h-full w-full place-items-center bg-gradient-to-br from-brand-500 to-brand-800 text-6xl font-bold text-white" aria-hidden="true"><?= $this->e($p['initials']) ?></span>
                            <?php endif; ?>
                            <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-brand-950/90 via-brand-950/50 to-transparent px-6 pb-5 pt-16">
                                <p class="text-xl font-bold text-white"><?= $this->e($p['name']) ?></p>
                                <?php if ($p['role']): ?><p class="mt-0.5 text-sm font-semibold text-earth-300"><?= $this->e($p['role']) ?></p><?php endif; ?>
                            </div>
                        </div>
                        <?php if ($p['bio']): ?>
                            <p class="flex-1 p-6 text-[15px] leading-relaxed text-gray-600"><?= nl2br($this->e($p['bio'])) ?></p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <?php if ($isAdmin): ?>
                <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-3xl border-2 border-dashed border-earth-400 bg-earth-50 px-6 py-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-widest text-earth-700">Solo lo ves tú (administrador)</p>
                        <p class="mt-1 font-bold text-gray-900">Todavía no hay líderes en el Staff.</p>
                        <p class="text-sm text-gray-600">Agrégalos con su foto, cargo y un breve resumen de su labor.</p>
                    </div>
                    <a href="<?= $this->e($editUrl) ?>" class="btn-primary">Agregar líderes</a>
                </div>
            <?php endif; ?>
            <div class="rounded-3xl bg-cream-100 px-6 py-14 text-center">
                <p class="font-serif text-2xl italic text-brand-800"><?= $this->e(__('Pronto presentaremos aquí a los líderes de nuestra iglesia.')) ?></p>
            </div>
        <?php endif; ?>
    </div>
</section>
