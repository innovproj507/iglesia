<?php
$avatar = function (array $p, string $class) {
    return $p['photo']
        ? '<img src="' . $this->e($p['photo']) . '" alt="' . $this->e($p['name']) . '" loading="lazy" class="' . $class . ' object-cover">'
        : '<span class="' . $class . ' grid place-items-center bg-gradient-to-br from-brand-500 to-brand-800 font-bold text-white" aria-hidden="true">' . $this->e($p['initials']) . '</span>';
};
?>
<section class="container-site pb-16" aria-labelledby="team-title">
    <div class="mx-auto max-w-6xl border-t border-gray-100 pt-12">
        <div class="reveal mb-10">
            <span class="eyebrow"><?= $this->e(__('Nuestro equipo')) ?></span>
            <h2 id="team-title" class="mt-2 text-2xl font-bold text-gray-900 sm:text-3xl"><?= $this->e(__('Quienes sirven en este ministerio')) ?></h2>
        </div>

        <div class="grid gap-10 <?= $leaders && $members ? 'lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]' : '' ?>">
            <?php if ($leaders): ?>
                <div class="grid gap-6 <?= $members ? '' : (count($leaders) > 1 ? 'sm:grid-cols-2 lg:grid-cols-3' : 'max-w-sm') ?>">
                    <?php foreach ($leaders as $p): ?>
                        <figure class="reveal overflow-hidden rounded-3xl bg-white shadow-lg ring-1 ring-gray-100">
                            <div class="relative">
                                <?= $avatar($p, 'aspect-[4/5] w-full text-6xl') ?>
                                <span class="absolute left-4 top-4 rounded-full bg-earth-400 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-brand-900 shadow"><?= $this->e(__('Líder')) ?></span>
                            </div>
                            <figcaption class="p-6">
                                <p class="text-xl font-bold text-gray-900"><?= $this->e($p['name']) ?></p>
                                <?php if ($p['role']): ?><p class="mt-1 text-sm font-semibold text-coral-600"><?= $this->e($p['role']) ?></p><?php endif; ?>
                                <?php if ($p['bio']): ?><p class="mt-3 text-sm leading-relaxed text-gray-600"><?= nl2br($this->e($p['bio'])) ?></p><?php endif; ?>
                            </figcaption>
                        </figure>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($members): ?>
                <div>
                    <?php if ($leaders): ?>
                        <h3 class="mb-6 text-sm font-bold uppercase tracking-[0.2em] text-gray-400"><?= $this->e(__('Colaboradores')) ?></h3>
                    <?php endif; ?>
                    <ul class="grid grid-cols-2 gap-x-6 gap-y-8 sm:grid-cols-3 <?= $leaders ? '' : 'lg:grid-cols-4' ?>">
                        <?php foreach ($members as $i => $p): ?>
                            <li class="reveal text-center" style="transition-delay: <?= ($i % 4) * 70 ?>ms">
                                <?= $avatar($p, 'mx-auto h-28 w-28 rounded-full text-2xl shadow-md ring-4 ring-cream-100 sm:h-32 sm:w-32') ?>
                                <p class="mt-4 font-bold leading-snug text-gray-900"><?= $this->e($p['name']) ?></p>
                                <?php if ($p['role']): ?><p class="mt-0.5 text-sm text-gray-500"><?= $this->e($p['role']) ?></p><?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
