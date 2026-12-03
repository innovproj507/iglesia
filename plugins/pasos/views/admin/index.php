<?php $this->layout('admin::layout', ['title' => $title, 'currentUser' => $currentUser, 'menuItems' => $menuItems, 'activeMenu' => $activeMenu, 'eyebrow' => 'Solicitudes', 'flash' => $flash]) ?>
<?php
$icon = fn (string $name, string $class = 'h-5 w-5') => $this->fetch('admin::partials/icon', ['name' => $name, 'class' => $class]);
$url = fn (array $params) => '/admin/pasos?' . http_build_query(array_merge(['tipo' => $type, 'ver' => $ver], $params));
$waLink = function (string $phone, string $name) {
    $digits = preg_replace('/\D/', '', $phone);
    $digits = strlen($digits) === 8 ? '507' . $digits : $digits; // números de Panamá sin código de país
    $text = '¡Hola ' . $name . '! Te escribimos de la ' . option('site_title', 'iglesia') . '.';

    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($text);
};
?>

<p class="mb-6 max-w-3xl text-sm text-gray-500 dark:text-slate-400">
    Personas que llenaron un formulario de <strong>Próximos pasos</strong> en el sitio (oración, conocer a Jesús, bautismo, servir…).
    Contáctalas y márcalas como <strong>contactadas</strong>.
</p>

<!-- Tipo de solicitud -->
<div class="mb-3 flex flex-wrap gap-2">
    <?php foreach (['' => 'Todas'] + array_map(fn ($f) => $f['label'], $forms) as $key => $label): ?>
        <?php $n = $key === '' ? array_sum($countsByType) : ($countsByType[$key] ?? 0); ?>
        <a href="<?= $this->e($url(['tipo' => $key])) ?>" class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition <?= $type === $key ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 ring-1 ring-gray-200 hover:text-brand-600 dark:bg-slate-900 dark:text-slate-300 dark:ring-slate-700' ?>">
            <?= $this->e($label) ?>
            <?php if ($n): ?><span class="rounded-full bg-amber-400 px-2 text-xs font-bold text-gray-900"><?= $n ?></span><?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Estado -->
<div class="mb-6 flex flex-wrap gap-4 text-sm">
    <?php foreach (['nuevas' => 'Por contactar', 'contactadas' => 'Contactadas', 'todas' => 'Todas'] as $key => $label): ?>
        <a href="<?= $this->e($url(['ver' => $key])) ?>" class="border-b-2 pb-1 font-semibold <?= $ver === $key ? 'border-brand-500 text-brand-600' : 'border-transparent text-gray-400 hover:text-gray-600' ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>

<?php if (!$requests): ?>
    <div class="card px-6 py-16 text-center">
        <span class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-500/10"><?= $icon('heart', 'h-7 w-7') ?></span>
        <p class="font-bold text-gray-900 dark:text-white"><?= $ver === 'nuevas' ? 'No hay solicitudes pendientes' : 'Todavía no hay solicitudes aquí' ?></p>
        <p class="mt-1 text-sm text-gray-400">Cuando alguien llene un formulario de Próximos pasos, aparecerá en esta lista.</p>
    </div>
<?php else: ?>
    <div class="grid gap-4 xl:grid-cols-2">
        <?php foreach ($requests as $r): ?>
            <?php
            $done = $r['status'] === 'contactada';
            $name = trim($r['first_name'] . ' ' . ($r['last_name'] ?? ''));
            $form = $forms[$r['type']] ?? ['label' => $r['type'], 'message_label' => 'Mensaje'];
            $options = $r['options'] ? (json_decode($r['options'], true) ?: []) : [];
            ?>
            <article class="card p-6 <?= $done ? 'opacity-75' : '' ?>">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <span class="badge-brand"><?= $this->e($form['label']) ?></span>
                        <p class="mt-2 text-lg font-bold text-gray-900 dark:text-white"><?= $this->e($name) ?></p>
                        <p class="text-xs text-gray-400">Recibida <?= $this->e(time_ago($r['created_at'])) ?><?= $r['locale'] === 'en' ? ' · en inglés' : '' ?></p>
                    </div>
                    <?php if ($done): ?>
                        <span class="badge-gray"><?= $icon('check', 'h-3.5 w-3.5') ?> Contactada</span>
                    <?php elseif ($r['follow_up'] !== null && !(int) $r['follow_up']): ?>
                        <span class="badge-gray">No pidió contacto</span>
                    <?php else: ?>
                        <span class="badge-amber">Por contactar</span>
                    <?php endif; ?>
                </div>

                <?php if ($r['message']): ?>
                    <div class="mt-4 rounded-xl border-l-4 border-earth-400 bg-earth-50 px-4 py-3 dark:bg-slate-800/60">
                        <p class="text-xs font-semibold text-gray-400"><?= $this->e($form['message_label']) ?></p>
                        <p class="mt-1 text-sm text-gray-800 dark:text-slate-200"><?= nl2br($this->e($r['message'])) ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($options): ?>
                    <div class="mt-4 flex flex-wrap gap-1.5">
                        <?php foreach ($options as $option): ?><span class="badge-gray"><?= $this->e($option) ?></span><?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div class="rounded-xl bg-gray-50 p-3 dark:bg-slate-800/60">
                        <dt class="text-xs font-semibold text-gray-400">Teléfono / WhatsApp</dt>
                        <dd class="mt-0.5 font-bold text-gray-900 dark:text-white"><?= $r['phone'] ? '<a href="tel:' . $this->e(preg_replace('/[^\d+]/', '', $r['phone'])) . '" class="hover:text-brand-600">' . $this->e($r['phone']) . '</a>' : '—' ?></dd>
                    </div>
                    <div class="rounded-xl bg-gray-50 p-3 dark:bg-slate-800/60">
                        <dt class="text-xs font-semibold text-gray-400">Correo</dt>
                        <dd class="mt-0.5 truncate font-bold text-gray-900 dark:text-white"><?= $r['email'] ? '<a href="mailto:' . $this->e($r['email']) . '" class="hover:text-brand-600">' . $this->e($r['email']) . '</a>' : '—' ?></dd>
                    </div>
                    <?php if ($r['follow_up'] !== null): ?>
                        <div class="rounded-xl bg-gray-50 p-3 dark:bg-slate-800/60 sm:col-span-2">
                            <dt class="text-xs font-semibold text-gray-400">¿Quiere que lo contacten?</dt>
                            <dd class="mt-0.5 font-bold text-gray-900 dark:text-white"><?= (int) $r['follow_up'] ? 'Sí' : 'No, solo pidió oración' ?></dd>
                        </div>
                    <?php endif; ?>
                </dl>

                <div class="mt-5 flex flex-wrap items-center gap-2">
                    <?php if ($r['phone']): ?>
                        <a href="<?= $this->e($waLink($r['phone'], $r['first_name'])) ?>" target="_blank" rel="noopener" class="btn bg-[#25D366] text-white hover:brightness-95">WhatsApp</a>
                    <?php endif; ?>
                    <form method="post" action="/admin/pasos/<?= (int) $r['id'] ?>/estado">
                        <?= csrf_field() ?><input type="hidden" name="tipo" value="<?= $this->e($type) ?>"><input type="hidden" name="ver" value="<?= $this->e($ver) ?>">
                        <button type="submit" class="btn-secondary"><?= $done ? 'Marcar por contactar' : $icon('check', 'h-4 w-4') . ' Marcar como contactada' ?></button>
                    </form>
                    <form method="post" action="/admin/pasos/<?= (int) $r['id'] ?>/eliminar" class="ml-auto" onsubmit="return confirm('¿Eliminar la solicitud de <?= $this->e($name) ?>?')">
                        <?= csrf_field() ?><input type="hidden" name="tipo" value="<?= $this->e($type) ?>"><input type="hidden" name="ver" value="<?= $this->e($ver) ?>">
                        <button type="submit" class="icon-btn h-9 w-9 hover:bg-red-50 hover:text-red-500" title="Eliminar" aria-label="Eliminar"><?= $icon('trash', 'h-4 w-4') ?></button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
