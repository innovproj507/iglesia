<?php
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

$svg = fn (string $paths) => '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $paths . '</svg>';
$icons = [
    'book' => $svg('<path d="M12 6.5C10.3 5.2 8 4.5 5 4.5H3v13h2c3 0 5.3.7 7 2 1.7-1.3 4-2 7-2h2v-13h-2c-3 0-5.3.7-7 2Zm0 0v13"/>'),
    'cross' => $svg('<path d="M12 3v18M7 8h10"/>'),
    'pray' => $svg('<path d="M12 20.5s-7.5-4.4-7.5-10A4.3 4.3 0 0 1 12 7.8a4.3 4.3 0 0 1 7.5 2.7c0 5.6-7.5 10-7.5 10Z"/>'),
    'users' => $svg('<circle cx="9" cy="8" r="3.2"/><path d="M3 19.5c.6-3.2 3-5 6-5s5.4 1.8 6 5"/><path d="M16 5a3 3 0 0 1 0 6M18 14.6c1.6.6 2.7 2.2 3 4.9"/>'),
    'video' => $svg('<rect x="3" y="6" width="12.5" height="12" rx="2.5"/><path d="m15.5 10.5 5.5-3v9l-5.5-3"/>'),
    'food' => $svg('<path d="M7 3v8m-2.5-8v5a2.5 2.5 0 0 0 5 0V3M7 11v10M17 21V3c-2.2 1.2-3.5 3.8-3.5 7v3H17"/>'),
    'calendar' => $svg('<rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/>'),
];

$calendarData = [
    'locale' => locale(),
    'events' => $calendar,
    'weekly' => $weekly,
    'icons' => $icons,
    'today' => date('Y-m-d'),
    'initial' => $initialDate ?? null,
    'text' => [
        'heading' => __('Actividades del :date'),
        'empty' => __('No hay actividades programadas para este día.'),
        'weekly' => __('Cada semana'),
        'event' => __('Evento especial'),
        'details' => __('Ver detalles'),
    ],
];
?>
<?php $this->insert('partials/header', array_merge(get_defined_vars(), ['pageTitle' => __('Próximos eventos')])) ?>
<?php $this->insert('partials/page-header', ['eyebrow' => __('Actividades'), 'heading' => __('Próximos eventos'), 'subheading' => __('Marca tu calendario y acompáñanos.')]) ?>

<script>
window.eventCalendar = function (data) {
    const pad = n => String(n).padStart(2, '0');
    const iso = d => d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
    const cap = s => s.charAt(0).toUpperCase() + s.slice(1);

    return {
        ...data,
        year: 0,
        month: 0,
        selected: data.today,
        init() {
            this.selected = data.initial || this.firstWithActivity(data.today);
            const d = new Date(this.selected + 'T12:00:00');
            this.year = d.getFullYear();
            this.month = d.getMonth();
        },
        firstWithActivity(from) {
            const d = new Date(from + 'T12:00:00');
            for (let i = 0; i < 120; i++, d.setDate(d.getDate() + 1)) {
                if (this.itemsFor(iso(d)).length) return iso(d);
            }
            return from;
        },
        itemsFor(date) {
            const dow = new Date(date + 'T12:00:00').getDay();
            const weekly = this.weekly.filter(w => w.days.includes(dow));
            const events = this.events.filter(e => e.date === date);
            return [...events, ...weekly].sort((a, b) => a.sort - b.sort);
        },
        hasEvent(date) { return this.events.some(e => e.date === date); },
        hasWeekly(date) { return this.weekly.some(w => w.days.includes(new Date(date + 'T12:00:00').getDay())); },
        get monthLabel() {
            return cap(new Date(this.year, this.month, 1).toLocaleDateString(this.locale, { month: 'long' })) + ' ' + this.year;
        },
        get weekdays() {
            return [...Array(7)].map((_, i) => cap(new Date(2023, 0, 1 + i).toLocaleDateString(this.locale, { weekday: 'short' }).replace('.', '')));
        },
        get cells() {
            const first = new Date(this.year, this.month, 1);
            const total = new Date(this.year, this.month + 1, 0).getDate();
            const cells = [...Array(first.getDay())].map(() => null);
            for (let day = 1; day <= total; day++) cells.push(iso(new Date(this.year, this.month, day)));
            return cells;
        },
        get selectedLabel() {
            const d = new Date(this.selected + 'T12:00:00');
            return this.text.heading.replace(':date', cap(d.toLocaleDateString(this.locale, { weekday: 'long', day: 'numeric', month: 'long' })));
        },
        get selectedItems() { return this.itemsFor(this.selected); },
        move(step) {
            const d = new Date(this.year, this.month + step, 1);
            this.year = d.getFullYear();
            this.month = d.getMonth();
        },
        pick(date) {
            this.selected = date;
            if (window.innerWidth < 1024) this.$nextTick(() => this.$refs.panel.scrollIntoView({ behavior: 'smooth', block: 'start' }));
        },
    };
};
</script>

<section class="container-site py-16">
    <div class="mx-auto max-w-6xl">
        <div x-data="eventCalendar(<?= $this->e(json_encode($calendarData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>)" x-cloak
             class="grid items-start gap-6 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)]">

            <!-- Calendario -->
            <div class="rounded-3xl bg-white p-5 shadow-xl shadow-brand-900/5 ring-1 ring-gray-100 sm:p-7">
                <div class="mb-5 flex items-center justify-between">
                    <h2 class="text-xl font-bold text-brand-900" x-text="monthLabel" aria-live="polite"></h2>
                    <div class="flex gap-1">
                        <button type="button" @click="move(-1)" class="grid h-10 w-10 place-items-center rounded-full text-brand-800 transition hover:bg-cream-100" aria-label="<?= $this->e(__('Mes anterior')) ?>">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"/></svg>
                        </button>
                        <button type="button" @click="move(1)" class="grid h-10 w-10 place-items-center rounded-full text-brand-800 transition hover:bg-cream-100" aria-label="<?= $this->e(__('Mes siguiente')) ?>">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6"/></svg>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-7 rounded-xl bg-cream-50 py-2.5 text-center text-xs font-bold uppercase tracking-wide text-gray-500">
                    <template x-for="name in weekdays" :key="name"><span x-text="name"></span></template>
                </div>

                <div class="mt-2 grid grid-cols-7 gap-y-1 text-center">
                    <template x-for="(date, i) in cells" :key="i">
                        <div class="flex justify-center py-0.5">
                            <template x-if="date">
                                <button type="button" @click="pick(date)"
                                        class="relative grid h-11 w-11 place-items-center rounded-full text-[15px] font-semibold transition sm:h-12 sm:w-12"
                                        :class="date === selected
                                            ? 'bg-brand-800 text-earth-300 shadow-lg shadow-brand-900/25'
                                            : (date === today ? 'text-brand-700 ring-2 ring-earth-300 hover:bg-cream-100' : (itemsFor(date).length ? 'text-gray-800 hover:bg-cream-100' : 'text-gray-400 hover:bg-gray-50'))"
                                        :aria-pressed="date === selected"
                                        :aria-label="date">
                                    <span x-text="Number(date.slice(8))"></span>
                                    <span class="absolute bottom-1 flex gap-0.5">
                                        <span x-show="hasEvent(date)" class="h-1.5 w-1.5 rounded-full bg-coral-500"></span>
                                        <span x-show="hasWeekly(date)" class="h-1.5 w-1.5 rounded-full" :class="date === selected ? 'bg-earth-300' : 'bg-earth-400'"></span>
                                    </span>
                                </button>
                            </template>
                        </div>
                    </template>
                </div>

                <div class="mt-5 flex flex-wrap gap-x-5 gap-y-2 border-t border-gray-100 pt-4 text-xs text-gray-500">
                    <span class="inline-flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-earth-400"></span><?= $this->e(__('Reuniones semanales')) ?></span>
                    <span class="inline-flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-coral-500"></span><?= $this->e(__('Eventos especiales')) ?></span>
                </div>
            </div>

            <!-- Actividades del día elegido -->
            <div x-ref="panel" class="scroll-mt-28 rounded-3xl bg-white p-5 shadow-xl shadow-brand-900/5 ring-1 ring-gray-100 sm:p-7">
                <h2 class="text-xl font-bold text-brand-900" x-text="selectedLabel" aria-live="polite"></h2>

                <ul class="mt-4 divide-y divide-earth-200" x-show="selectedItems.length">
                    <template x-for="(item, i) in selectedItems" :key="selected + i">
                        <li class="flex gap-4 py-4">
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full"
                                  :class="item.kind === 'event' ? 'bg-coral-50 text-coral-600' : 'bg-cream-100 text-earth-700'"
                                  x-html="icons[item.icon] || icons.calendar"></span>
                            <div class="min-w-0 flex-1">
                                <p class="font-bold leading-snug text-gray-900">
                                    <template x-if="item.url"><a :href="item.url" class="hover:text-brand-600" x-text="item.title"></a></template>
                                    <template x-if="!item.url"><span x-text="item.title"></span></template>
                                </p>
                                <p class="mt-0.5 text-sm font-medium text-brand-700" x-show="item.time" x-text="item.time"></p>
                                <p class="text-sm text-gray-500" x-show="item.place" x-text="item.place"></p>
                                <p class="mt-1 text-xs font-semibold uppercase tracking-wide"
                                   :class="item.kind === 'event' ? 'text-coral-600' : 'text-earth-600'"
                                   x-text="item.kind === 'event' ? text.event : text.weekly"></p>
                            </div>
                            <template x-if="item.url">
                                <a :href="item.url" class="self-center text-sm font-semibold text-brand-600 hover:text-brand-800" x-text="text.details + ' →'"></a>
                            </template>
                        </li>
                    </template>
                </ul>

                <p x-show="!selectedItems.length" class="mt-6 rounded-2xl bg-cream-50 px-5 py-8 text-center text-gray-500" x-text="text.empty"></p>
            </div>
        </div>

        <?php if ($upcoming): ?>
            <h2 class="mb-5 mt-16 text-xl font-bold text-gray-900"><?= $this->e(__('Próximos eventos especiales')) ?></h2>
            <div class="grid gap-4 md:grid-cols-2">
                <?php foreach ($upcoming as $event): ?>
                    <?= $card($event) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($past): ?>
            <h2 class="mb-5 mt-16 text-xl font-bold text-gray-900"><?= $this->e(__('Eventos anteriores')) ?></h2>
            <div class="grid gap-4 md:grid-cols-2">
                <?php foreach ($past as $event): ?>
                    <?= $card($event, true) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php $this->insert('partials/footer', get_defined_vars()) ?>
