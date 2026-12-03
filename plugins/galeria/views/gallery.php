<?php
$photos = array_map(fn ($item) => ['src' => '/' . $item['file_path'], 'alt' => (string) ($item['alt_text'] ?? '')], $items);
?>
<section class="container-site pb-20" aria-label="<?= $this->e(__('Galería de fotos')) ?>"
         x-data="{
            photos: <?= $this->e(json_encode($photos, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>,
            open: false,
            current: 0,
            show(i) { this.current = i; this.open = true; document.body.style.overflow = 'hidden'; },
            close() { this.open = false; document.body.style.overflow = ''; },
            next() { this.current = (this.current + 1) % this.photos.length },
            prev() { this.current = (this.current - 1 + this.photos.length) % this.photos.length },
         }"
         @keydown.window.escape="open && close()"
         @keydown.window.arrow-right="open && next()"
         @keydown.window.arrow-left="open && prev()">

    <div class="mx-auto max-w-6xl">
        <div class="mb-6 flex items-end justify-between gap-4 border-t border-gray-100 pt-12">
            <div>
                <span class="eyebrow"><?= $this->e(__('Galería')) ?></span>
                <h2 class="mt-2 text-2xl font-bold text-gray-900"><?= $this->e(__('Fotos')) ?></h2>
            </div>
            <?php if (($layout ?? 'grid') === 'reel' && count($photos) > 1): ?>
                <div class="flex gap-2">
                    <button type="button" @click="$refs.reel.scrollBy({ left: -$refs.reel.clientWidth * 0.8, behavior: 'smooth' })" class="grid h-11 w-11 place-items-center rounded-full bg-white text-brand-700 shadow ring-1 ring-gray-200 transition hover:bg-brand-500 hover:text-white" aria-label="<?= $this->e(__('Anterior')) ?>">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" d="m15 19-7-7 7-7"/></svg>
                    </button>
                    <button type="button" @click="$refs.reel.scrollBy({ left: $refs.reel.clientWidth * 0.8, behavior: 'smooth' })" class="grid h-11 w-11 place-items-center rounded-full bg-white text-brand-700 shadow ring-1 ring-gray-200 transition hover:bg-brand-500 hover:text-white" aria-label="<?= $this->e(__('Siguiente')) ?>">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" d="m9 5 7 7-7 7"/></svg>
                    </button>
                </div>
            <?php else: ?>
                <span class="text-sm text-gray-400"><?= count($photos) ?> <?= $this->e(count($photos) === 1 ? __('foto') : __('fotos')) ?></span>
            <?php endif; ?>
        </div>

        <?php if (($layout ?? 'grid') === 'reel'): ?>
            <!-- Carrusel horizontal (se desliza con el dedo o con las flechas) -->
            <ul x-ref="reel" class="-mx-4 flex snap-x snap-mandatory gap-4 overflow-x-auto scroll-smooth px-4 pb-4 [scrollbar-width:none] sm:mx-0 sm:px-0 [&::-webkit-scrollbar]:hidden">
                <?php foreach ($photos as $i => $photo): ?>
                    <li class="w-64 shrink-0 snap-start sm:w-72">
                        <button type="button" @click="show(<?= $i ?>)" class="group relative block aspect-[4/5] w-full overflow-hidden rounded-3xl bg-gray-100 shadow-md focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-400"
                                aria-label="<?= $this->e(__('Ver foto :n en grande', [':n' => $i + 1])) ?>">
                            <img src="<?= $this->e($photo['src']) ?>" alt="<?= $this->e($photo['alt']) ?>" loading="lazy"
                                 class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            <span class="absolute inset-0 bg-brand-950/0 transition group-hover:bg-brand-950/20"></span>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            <?php foreach ($photos as $i => $photo): ?>
                <li class="<?= $i === 0 && count($photos) >= 5 ? 'col-span-2 row-span-2' : '' ?>">
                    <button type="button" @click="show(<?= $i ?>)" class="group relative block aspect-square w-full overflow-hidden rounded-2xl bg-gray-100 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-400"
                            aria-label="<?= $this->e(__('Ver foto :n en grande', [':n' => $i + 1])) ?>">
                        <img src="<?= $this->e($photo['src']) ?>" alt="<?= $this->e($photo['alt']) ?>" loading="lazy"
                             class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                        <span class="absolute inset-0 bg-brand-950/0 transition group-hover:bg-brand-950/20"></span>
                    </button>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>

    <!-- Visor a pantalla completa -->
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-[70] flex items-center justify-center bg-black/90 p-4"
         @click.self="close()" role="dialog" aria-modal="true" aria-label="<?= $this->e(__('Visor de fotos')) ?>">
        <img :src="photos[current].src" :alt="photos[current].alt" class="max-h-[85vh] max-w-full rounded-lg object-contain shadow-2xl">

        <button type="button" @click="close()" class="absolute right-4 top-4 grid h-11 w-11 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="<?= $this->e(__('Cerrar')) ?>">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M6 18 18 6M6 6l12 12"/></svg>
        </button>
        <template x-if="photos.length > 1">
            <div>
                <button type="button" @click="prev()" class="absolute left-3 top-1/2 grid h-12 w-12 -translate-y-1/2 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20 sm:left-6" aria-label="<?= $this->e(__('Anterior')) ?>">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" d="m15 19-7-7 7-7"/></svg>
                </button>
                <button type="button" @click="next()" class="absolute right-3 top-1/2 grid h-12 w-12 -translate-y-1/2 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20 sm:right-6" aria-label="<?= $this->e(__('Siguiente')) ?>">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" d="m9 5 7 7-7 7"/></svg>
                </button>
            </div>
        </template>
        <p class="absolute bottom-5 left-1/2 -translate-x-1/2 rounded-full bg-white/10 px-4 py-1.5 text-sm text-white" x-text="(current + 1) + ' / ' + photos.length"></p>
    </div>
</section>
