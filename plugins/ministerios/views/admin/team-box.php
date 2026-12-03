<?php
// Fila del equipo; $key identifica la fila (y su foto) dentro del formulario
$row = function (string $key, array $m) {
    $photo = media_url(!empty($m['media_id']) ? (int) $m['media_id'] : null);
    ob_start(); ?>
    <li class="grid gap-4 rounded-2xl border border-gray-100 p-4 dark:border-slate-800 sm:grid-cols-[auto_1fr_auto]" data-team-row>
        <input type="hidden" name="team[<?= $key ?>][media_id]" value="<?= (int) ($m['media_id'] ?? 0) ?>">
        <input type="hidden" name="team[<?= $key ?>][remove_photo]" value="" data-team-remove-photo>

        <!-- Foto -->
        <div class="flex items-start gap-3 sm:block">
            <label class="group relative grid h-24 w-24 shrink-0 cursor-pointer place-items-center overflow-hidden rounded-2xl bg-gray-100 text-gray-400 ring-1 ring-gray-200 transition hover:ring-brand-400 dark:bg-slate-800 dark:ring-slate-700" title="Subir foto">
                <img src="<?= $this->e($photo ?? '') ?>" alt="" class="<?= $photo ? '' : 'hidden' ?> h-full w-full object-cover" data-team-preview>
                <span class="<?= $photo ? 'hidden' : '' ?> flex flex-col items-center gap-1 text-[11px] font-semibold" data-team-placeholder>
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M6.83 6.17A2 2 0 0 1 8.5 5.25h7a2 2 0 0 1 1.67.92l.66 1A2 2 0 0 0 19.5 8H20a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h.5a2 2 0 0 0 1.67-.83l.66-1ZM15.75 13.5a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z"/></svg>
                    Foto
                </span>
                <span class="absolute inset-x-0 bottom-0 bg-black/55 py-1 text-center text-[10px] font-semibold text-white opacity-0 transition group-hover:opacity-100">Cambiar</span>
                <input type="file" name="team_photo[<?= $key ?>]" accept="image/jpeg,image/png,image/gif,image/webp" class="sr-only" data-team-file>
            </label>
            <button type="button" class="<?= $photo ? '' : 'hidden' ?> mt-1.5 block text-[11px] font-semibold text-red-500 hover:underline" data-team-clear-photo>Quitar foto</button>
        </div>

        <!-- Datos -->
        <div class="grid gap-3 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="label">Nombre</label>
                <input type="text" name="team[<?= $key ?>][name]" value="<?= $this->e($m['name'] ?? '') ?>" placeholder="Nombre y apellido" class="input">
            </div>
            <div>
                <label class="label">Cargo</label>
                <input type="text" name="team[<?= $key ?>][role]" value="<?= $this->e($m['role'] ?? '') ?>" placeholder="Líder, coordinadora, maestro…" class="input">
            </div>
            <div>
                <label class="label">Cargo en inglés <span class="font-normal text-gray-400">(opcional)</span></label>
                <input type="text" name="team[<?= $key ?>][role_en]" value="<?= $this->e($m['role_en'] ?? '') ?>" placeholder="Leader, coordinator, teacher…" class="input">
            </div>
            <div class="sm:col-span-2">
                <label class="label">Resumen de su labor <span class="font-normal text-gray-400">(opcional)</span></label>
                <textarea name="team[<?= $key ?>][bio]" rows="3" placeholder="Desde cuándo sirve, qué hace en la iglesia, su familia…" class="input"><?= $this->e($m['bio'] ?? '') ?></textarea>
            </div>
            <details class="sm:col-span-2" <?=trim($m['bio_en'] ?? '') !== '' ? 'open' : '' ?>>
                <summary class="cursor-pointer text-xs font-semibold text-gray-500">Resumen en inglés (opcional)</summary>
                <textarea name="team[<?= $key ?>][bio_en]" rows="3" placeholder="Short summary of their ministry work, in English" class="input mt-2"><?= $this->e($m['bio_en'] ?? '') ?></textarea>
            </details>
        </div>

        <!-- Opciones -->
        <div class="flex items-center justify-between gap-3 sm:flex-col sm:items-end">
            <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-semibold text-gray-700 dark:text-slate-300">
                <input type="checkbox" name="team[<?= $key ?>][leader]" value="1" <?= !empty($m['leader']) ? 'checked' : '' ?> class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                Líder
            </label>
            <button type="button" class="grid h-9 w-9 place-items-center rounded-full text-gray-400 transition hover:bg-red-50 hover:text-red-500 dark:hover:bg-red-500/10" title="Quitar persona" aria-label="Quitar persona" data-team-delete>
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.35 9m-4.78 0L9.26 9m9.97-3.21c.34.05.68.11 1.02.17m-1.02-.17L18.16 19.67A2.25 2.25 0 0 1 15.92 21.75H8.08a2.25 2.25 0 0 1-2.24-2.08L4.77 5.79m14.46 0a48.1 48.1 0 0 0-3.48-.4m-12 .56c.34-.06.68-.12 1.02-.17m0 0a48.1 48.1 0 0 1 3.48-.4m7.5 0v-.92c0-1.18-.91-2.17-2.09-2.2a51.96 51.96 0 0 0-3.32 0c-1.18.03-2.09 1.02-2.09 2.2v.92m7.5 0a48.67 48.67 0 0 0-7.5 0"/></svg>
            </button>
        </div>
    </li>
    <?php return ob_get_clean();
};
?>
<div class="card space-y-5 p-6" id="team-box">
    <input type="hidden" name="team_present" value="1">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <?php if ($isStaff): ?>
                <h3 class="card-title">Staff · líderes de la iglesia</h3>
                <p class="mt-1 text-xs text-gray-400">
                    Cada persona con su foto, cargo y un breve resumen de su labor ministerial. Se muestran en tarjetas debajo del texto.
                    Los marcados como <strong>Líder</strong> aparecen primero.
                </p>
            <?php else: ?>
                <h3 class="card-title">Equipo del ministerio</h3>
                <p class="mt-1 text-xs text-gray-400">
                    Líder y colaboradores, con su foto. Se muestran en la página debajo del texto<?= $isMinistry ? ', antes de las fotos y los próximos eventos' : '' ?>.
                    Los marcados como <strong>Líder</strong> aparecen primero y más grandes.
                </p>
            <?php endif; ?>
        </div>
        <span class="badge-brand" data-team-count><?= count($team) ?> personas</span>
    </div>

    <?php if ($errors): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300">
            <p class="font-semibold">Algunas fotos no se pudieron subir:</p>
            <ul class="mt-1 list-disc pl-5">
                <?php foreach ($errors as $error): ?><li><?= $this->e($error) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <ul class="space-y-3" data-team-list>
        <?php foreach ($team as $i => $member): ?>
            <?= $row((string) $i, $member) ?>
        <?php endforeach; ?>
    </ul>
    <p class="<?= $team ? 'hidden' : '' ?> rounded-xl bg-gray-50 px-4 py-6 text-center text-sm text-gray-400 dark:bg-slate-800/60" data-team-empty>Todavía no hay personas en el equipo.</p>

    <template data-team-template><?= $row('__KEY__', []) ?></template>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <button type="button" class="btn-secondary" data-team-add>
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Agregar persona
        </button>
        <p class="hint !mt-0">Fotos cuadradas o verticales se ven mejor. Los cambios se aplican al pulsar <strong>Guardar</strong>.</p>
    </div>
</div>

<script>
(function () {
    var box = document.getElementById('team-box');
    var list = box.querySelector('[data-team-list]');
    var template = box.querySelector('[data-team-template]');
    var form = box.closest('form');
    if (form) form.enctype = 'multipart/form-data';

    function refresh() {
        var n = list.children.length;
        box.querySelector('[data-team-count]').textContent = n + (n === 1 ? ' persona' : ' personas');
        box.querySelector('[data-team-empty]').classList.toggle('hidden', n > 0);
    }

    box.querySelector('[data-team-add]').addEventListener('click', function () {
        var key = 'n' + Date.now();
        list.insertAdjacentHTML('beforeend', template.innerHTML.split('__KEY__').join(key));
        refresh();
        list.lastElementChild.querySelector('input[type=text]').focus();
    });

    list.addEventListener('click', function (e) {
        var row = e.target.closest('[data-team-row]');
        if (!row) return;

        if (e.target.closest('[data-team-delete]')) {
            row.remove();
            refresh();
        }

        if (e.target.closest('[data-team-clear-photo]')) {
            row.querySelector('[data-team-remove-photo]').value = '1';
            row.querySelector('[data-team-file]').value = '';
            row.querySelector('[data-team-preview]').classList.add('hidden');
            row.querySelector('[data-team-placeholder]').classList.remove('hidden');
            e.target.classList.add('hidden');
        }
    });

    // Vista previa de la foto elegida
    list.addEventListener('change', function (e) {
        if (!e.target.matches('[data-team-file]') || !e.target.files[0]) return;
        var row = e.target.closest('[data-team-row]');
        var img = row.querySelector('[data-team-preview]');
        img.src = URL.createObjectURL(e.target.files[0]);
        img.classList.remove('hidden');
        row.querySelector('[data-team-placeholder]').classList.add('hidden');
        row.querySelector('[data-team-remove-photo]').value = '';
        row.querySelector('[data-team-clear-photo]').classList.remove('hidden');
    });
})();
</script>
