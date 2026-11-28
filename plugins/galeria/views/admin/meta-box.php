<div class="card space-y-5 p-6" id="gallery-box">
    <input type="hidden" name="gallery_present" value="1">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="card-title">Galería de fotos</h3>
            <p class="mt-1 text-xs text-gray-400">Se muestra debajo del contenido. Arrastra las fotos para cambiar el orden.</p>
        </div>
        <span class="badge-brand" data-gallery-count><?= count($items) ?> fotos</span>
    </div>

    <?php if ($errors): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300">
            <p class="font-semibold">Algunas fotos no se pudieron subir:</p>
            <ul class="mt-1 list-disc pl-5">
                <?php foreach ($errors as $error): ?><li><?= $this->e($error) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Fotos actuales -->
    <ul class="grid grid-cols-3 gap-3 sm:grid-cols-4 lg:grid-cols-5" data-gallery-list>
        <?php foreach ($items as $item): ?>
            <li class="group relative aspect-square cursor-move overflow-hidden rounded-xl bg-gray-100 ring-1 ring-gray-200 dark:bg-slate-800 dark:ring-slate-700" draggable="true">
                <input type="hidden" name="gallery_keep[]" value="<?= (int) $item['id'] ?>">
                <img src="/<?= $this->e($item['file_path']) ?>" alt="<?= $this->e($item['alt_text'] ?? '') ?>" loading="lazy" class="pointer-events-none h-full w-full object-cover">
                <button type="button" data-gallery-remove title="Quitar de la galería" aria-label="Quitar de la galería"
                        class="absolute right-1.5 top-1.5 grid h-7 w-7 place-items-center rounded-full bg-white/95 text-red-500 opacity-0 shadow transition group-hover:opacity-100 focus:opacity-100">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </li>
        <?php endforeach; ?>
    </ul>
    <p class="<?= $items ? 'hidden' : '' ?> rounded-xl bg-gray-50 px-4 py-6 text-center text-sm text-gray-400 dark:bg-slate-800/60" data-gallery-empty>Esta página todavía no tiene fotos.</p>

    <!-- Subir nuevas -->
    <label class="flex cursor-pointer items-center gap-4 rounded-2xl border-2 border-dashed border-gray-200 px-5 py-4 transition hover:border-brand-400 hover:bg-brand-50/40 dark:border-slate-700 dark:hover:bg-slate-800" data-gallery-drop>
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0 3 3m-3-3-3 3M6.75 19.5a4.5 4.5 0 0 1-1.41-8.78 5.25 5.25 0 0 1 10.23-2.33 3 3 0 0 1 3.76 3.83A3.75 3.75 0 0 1 18 19.5H6.75Z"/></svg>
        </span>
        <span class="min-w-0">
            <span class="block text-sm font-bold text-gray-900 dark:text-white">Subir fotos nuevas</span>
            <span class="block truncate text-xs text-gray-400" data-gallery-files>Puedes elegir varias a la vez (JPG, PNG, WebP · máx. 20 MB c/u)</span>
        </span>
        <input type="file" name="gallery_upload[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple class="sr-only">
    </label>

    <!-- Elegir de la biblioteca -->
    <?php if ($library): ?>
        <details class="rounded-2xl border border-gray-100 dark:border-slate-800">
            <summary class="cursor-pointer select-none px-5 py-3 text-sm font-semibold text-gray-700 dark:text-slate-300">Elegir fotos que ya están en Media (<?= count($library) ?>)</summary>
            <div class="grid max-h-80 grid-cols-4 gap-2 overflow-y-auto p-4 pt-1 sm:grid-cols-6">
                <?php foreach ($library as $media): ?>
                    <label class="relative block aspect-square cursor-pointer overflow-hidden rounded-lg ring-1 ring-gray-200 has-[:checked]:ring-4 has-[:checked]:ring-brand-500 dark:ring-slate-700">
                        <input type="checkbox" name="gallery_add[]" value="<?= (int) $media['id'] ?>" class="peer absolute left-1.5 top-1.5 z-10 rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                        <img src="/<?= $this->e($media['file_path']) ?>" alt="" loading="lazy" class="h-full w-full object-cover peer-checked:opacity-80">
                    </label>
                <?php endforeach; ?>
            </div>
        </details>
    <?php endif; ?>

    <p class="hint">Los cambios en la galería se aplican al pulsar <strong>Guardar</strong>.</p>
</div>

<script>
(function () {
    var box = document.getElementById('gallery-box');
    var list = box.querySelector('[data-gallery-list]');
    var empty = box.querySelector('[data-gallery-empty]');
    var count = box.querySelector('[data-gallery-count]');
    var input = box.querySelector('input[type=file]');
    var dragged = null;

    // El formulario debe enviar archivos
    var form = box.closest('form');
    if (form) form.enctype = 'multipart/form-data';

    function refresh() {
        var n = list.children.length;
        count.textContent = n + (n === 1 ? ' foto' : ' fotos');
        empty.classList.toggle('hidden', n > 0);
    }

    list.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-gallery-remove]');
        if (btn) { btn.closest('li').remove(); refresh(); }
    });

    // Reordenar arrastrando
    list.addEventListener('dragstart', function (e) { dragged = e.target.closest('li'); dragged.classList.add('opacity-40'); });
    list.addEventListener('dragend', function () { if (dragged) dragged.classList.remove('opacity-40'); dragged = null; });
    list.addEventListener('dragover', function (e) {
        e.preventDefault();
        var over = e.target.closest('li');
        if (!dragged || !over || over === dragged) return;
        var rect = over.getBoundingClientRect();
        list.insertBefore(dragged, (e.clientX - rect.left) > rect.width / 2 ? over.nextSibling : over);
    });

    input.addEventListener('change', function () {
        var n = input.files.length;
        box.querySelector('[data-gallery-files]').textContent = n ? n + (n === 1 ? ' foto seleccionada' : ' fotos seleccionadas') + ' — se subirán al guardar' : '';
    });
})();
</script>
