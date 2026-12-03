<?php $this->layout('admin::layout', ['title' => $title, 'currentUser' => $currentUser, 'menuItems' => $menuItems, 'activeMenu' => $activeMenu, 'eyebrow' => 'Visitantes', 'flash' => $flash]) ?>
<?php
$icon = fn (string $name, string $class = 'h-5 w-5') => $this->fetch('admin::partials/icon', ['name' => $name, 'class' => $class]);
$tabs = ['nuevas' => 'Por contactar', 'contactadas' => 'Contactadas', 'todas' => 'Todas'];
$waLink = function (string $phone, string $name) {
    $digits = preg_replace('/\D/', '', $phone);
    $digits = strlen($digits) === 8 ? '507' . $digits : $digits; // números de Panamá sin código de país
    $text = '¡Hola ' . $name . '! Te escribimos de la ' . option('site_title', 'iglesia') . ' para darte la bienvenida y coordinar tu visita.';

    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($text);
};
?>

<p class="mb-6 max-w-3xl text-sm text-gray-500 dark:text-slate-400">
    Personas que llenaron el formulario <strong>“Planifica tu visita”</strong> de la página <a href="/visitanos" target="_blank" class="font-semibold text-brand-600 hover:underline">Visítanos</a>.
    Contáctalas antes del día de su visita y márcalas como <strong>contactadas</strong>.
</p>

<div class="mb-5 flex flex-wrap gap-2">
    <?php foreach ($tabs as $key => $label): ?>
        <a href="/admin/visitas?ver=<?= $key ?>" class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition <?= $filter === $key ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 ring-1 ring-gray-200 hover:text-brand-600 dark:bg-slate-900 dark:text-slate-300 dark:ring-slate-700' ?>">
            <?= $label ?> <span class="rounded-full px-2 text-xs <?= $filter === $key ? 'bg-white/20' : 'bg-gray-100 dark:bg-slate-800' ?>"><?= (int) $counts[$key] ?></span>
        </a>
    <?php endforeach; ?>
</div>

<?php if (!$visits): ?>
    <div class="card px-6 py-16 text-center">
        <span class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-500/10"><?= $icon('heart', 'h-7 w-7') ?></span>
        <p class="font-bold text-gray-900 dark:text-white"><?= $filter === 'nuevas' ? 'No hay visitas pendientes por contactar' : 'Todavía no hay solicitudes aquí' ?></p>
        <p class="mt-1 text-sm text-gray-400">Cuando alguien planifique su visita desde el sitio, aparecerá en esta lista.</p>
    </div>
<?php else: ?>
    <div class="grid gap-4 xl:grid-cols-2">
        <?php foreach ($visits as $v): ?>
            <?php $done = $v['status'] === 'contactada'; ?>
            <article class="card p-6 <?= $done ? 'opacity-75' : '' ?>">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-lg font-bold text-gray-900 dark:text-white"><?= $this->e($v['name']) ?></p>
                        <p class="text-xs text-gray-400">Recibida <?= $this->e(time_ago($v['created_at'])) ?><?= $v['locale'] === 'en' ? ' · en inglés' : '' ?></p>
                    </div>
                    <?php if ($done): ?>
                        <span class="badge-gray"><?= $icon('check', 'h-3.5 w-3.5') ?> Contactada</span>
                    <?php else: ?>
                        <span class="badge-amber">Por contactar</span>
                    <?php endif; ?>
                </div>

                <dl class="mt-5 grid gap-3 text-sm sm:grid-cols-2">
                    <div class="rounded-xl bg-gray-50 p-3 dark:bg-slate-800/60">
                        <dt class="text-xs font-semibold text-gray-400">Fecha de visita</dt>
                        <dd class="mt-0.5 font-bold text-gray-900 dark:text-white"><?= $v['visit_date'] ? $this->e(format_date($v['visit_date'])) : 'Sin definir' ?></dd>
                    </div>
                    <div class="rounded-xl bg-gray-50 p-3 dark:bg-slate-800/60">
                        <dt class="text-xs font-semibold text-gray-400">Personas</dt>
                        <dd class="mt-0.5 font-bold text-gray-900 dark:text-white"><?= (int) $v['adults'] ?> adulto<?= (int) $v['adults'] === 1 ? '' : 's' ?><?= (int) $v['children'] ? ' · ' . (int) $v['children'] . ' niño' . ((int) $v['children'] === 1 ? '' : 's') : '' ?></dd>
                    </div>
                    <div class="rounded-xl bg-gray-50 p-3 dark:bg-slate-800/60">
                        <dt class="text-xs font-semibold text-gray-400">Teléfono / WhatsApp</dt>
                        <dd class="mt-0.5 font-bold text-gray-900 dark:text-white"><a href="tel:<?= $this->e(preg_replace('/[^\d+]/', '', $v['phone'])) ?>" class="hover:text-brand-600"><?= $this->e($v['phone']) ?></a></dd>
                    </div>
                    <div class="rounded-xl bg-gray-50 p-3 dark:bg-slate-800/60">
                        <dt class="text-xs font-semibold text-gray-400">Correo</dt>
                        <dd class="mt-0.5 truncate font-bold text-gray-900 dark:text-white"><?= $v['email'] ? '<a href="mailto:' . $this->e($v['email']) . '" class="hover:text-brand-600">' . $this->e($v['email']) . '</a>' : '—' ?></dd>
                    </div>
                </dl>

                <?php if ($v['message']): ?>
                    <p class="mt-4 rounded-xl border-l-4 border-earth-400 bg-earth-50 px-4 py-3 text-sm text-gray-700 dark:bg-slate-800/60 dark:text-slate-300"><?= nl2br($this->e($v['message'])) ?></p>
                <?php endif; ?>

                <div class="mt-5 flex flex-wrap items-center gap-2">
                    <a href="<?= $this->e($waLink($v['phone'], $v['name'])) ?>" target="_blank" rel="noopener" class="btn bg-[#25D366] text-white hover:brightness-95">Escribir por WhatsApp</a>
                    <form method="post" action="/admin/visitas/<?= (int) $v['id'] ?>/estado">
                        <?= csrf_field() ?><input type="hidden" name="ver" value="<?= $filter ?>">
                        <button type="submit" class="btn-secondary"><?= $done ? 'Marcar por contactar' : $icon('check', 'h-4 w-4') . ' Marcar como contactada' ?></button>
                    </form>
                    <form method="post" action="/admin/visitas/<?= (int) $v['id'] ?>/eliminar" class="ml-auto" onsubmit="return confirm('¿Eliminar la solicitud de <?= $this->e($v['name']) ?>?')">
                        <?= csrf_field() ?><input type="hidden" name="ver" value="<?= $filter ?>">
                        <button type="submit" class="icon-btn h-9 w-9 hover:bg-red-50 hover:text-red-500" title="Eliminar" aria-label="Eliminar"><?= $icon('trash', 'h-4 w-4') ?></button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
