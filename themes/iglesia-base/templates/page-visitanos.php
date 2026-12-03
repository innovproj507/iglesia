<?php
// Página "Visítanos": bienvenida, qué esperar (contenido editable), horarios y formulario "Planifica tu visita".
$hasForm = class_exists(\Plugins\Visitas\Visitas::class);
$state = $hasForm ? \Plugins\Visitas\Visitas::formState() : ['ok' => null, 'errors' => [], 'old' => []];
$sent = $state['ok'] !== null || isset($_GET['enviado']);
$errors = $state['errors'];
$old = $state['old'] + ['name' => '', 'phone' => '', 'email' => '', 'visit_date' => $hasForm ? \Plugins\Visitas\Visitas::nextSunday() : '', 'adults' => 1, 'children' => 0, 'message' => ''];
$error = fn (string $field) => isset($errors[$field]) ? '<p class="mt-1 text-sm font-medium text-coral-600">' . $this->e($errors[$field]) . '</p>' : '';
$whatsappUrl = whatsapp_url();
$address = option('address');
$photo = option_array('welcome_images')[0] ?? option('hero_image');
?>
<?php $this->insert('partials/header', array_merge(get_defined_vars(), ['pageTitle' => $post['title']])) ?>
<?php $this->insert('partials/page-header', ['eyebrow' => __('Primera visita'), 'heading' => $post['title'], 'subheading' => $post['excerpt'] ?? '']) ?>

<!-- Bienvenida -->
<section class="container-site grid items-center gap-12 py-20 lg:grid-cols-2">
    <div class="reveal">
        <span class="eyebrow"><?= $this->e(__('¡Qué alegría que vengas!')) ?></span>
        <h2 class="section-title mt-3"><?= $this->e(__('Aquí hay un lugar para ti')) ?></h2>
        <p class="mt-6 text-lg leading-relaxed text-gray-600"><?= $this->e(__('Visitar una iglesia por primera vez puede generar preguntas. Queremos que te sientas en casa desde que llegas: aquí te contamos qué esperar un domingo con nosotros.')) ?></p>
        <p class="mt-4 text-lg leading-relaxed text-gray-600"><?= $this->e(__('Si nos avisas que vienes, alguien de la congregación te estará esperando para recibirte, presentarte a la familia de la iglesia y ayudarte con lo que necesites.')) ?></p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="#planifica" class="btn-primary"><?= $this->e(__('Planifica tu visita')) ?></a>
            <?php if ($address): ?><a href="<?= $this->e(maps_url()) ?>" target="_blank" rel="noopener" class="btn-ghost"><?= $this->e(__('Cómo llegar')) ?></a><?php endif; ?>
        </div>
    </div>
    <?php if ($photo): ?>
        <div class="reveal relative">
            <img src="<?= $this->e($photo) ?>" alt="" class="aspect-[4/3] w-full rounded-3xl object-cover shadow-2xl">
            <div class="absolute -bottom-6 -left-4 hidden rounded-2xl bg-white px-6 py-4 shadow-xl sm:block">
                <p class="text-xs font-bold uppercase tracking-widest text-coral-600"><?= $this->e(__('Todos los domingos')) ?></p>
                <p class="text-lg font-extrabold text-gray-900"><?= $this->e(__('¡Te esperamos!')) ?></p>
            </div>
        </div>
    <?php endif; ?>
</section>

<!-- Qué esperar (contenido editable de la página) -->
<?php if (trim(strip_tags($post['content'] ?? '')) !== ''): ?>
    <section class="bg-cream-100 py-20">
        <div class="container-site">
            <div class="reveal mx-auto mb-12 max-w-2xl text-center">
                <span class="eyebrow"><?= $this->e(__('Tu primer domingo')) ?></span>
                <h2 class="section-title mt-3"><?= $this->e(__('Qué esperar')) ?></h2>
            </div>
            <div class="visit-content"><?= $post['content'] ?></div>
        </div>
    </section>
<?php endif; ?>

<!-- Horarios y ubicación -->
<section class="container-site grid gap-10 py-20 lg:grid-cols-5">
    <div class="reveal lg:col-span-3">
        <span class="eyebrow"><?= $this->e(__('Horarios')) ?></span>
        <h2 class="section-title mt-3"><?= $this->e(__('Cuándo nos reunimos')) ?></h2>
        <ul class="mt-8 grid gap-4 sm:grid-cols-2">
            <?php foreach (service_schedule() as $item): ?>
                <li class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-100">
                    <p class="text-xs font-bold uppercase tracking-widest text-coral-600"><?= $this->e($item['title']) ?></p>
                    <p class="mt-1 text-xl font-extrabold text-brand-800"><?= $this->e($item['time']) ?></p>
                    <p class="text-sm text-gray-500"><?= $this->e($item['day']) ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php if ($address): ?>
        <div class="reveal flex flex-col justify-center rounded-3xl bg-brand-800 p-8 text-white lg:col-span-2">
            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-white/10 text-earth-300">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.14-7.5 11.25-7.5 11.25S4.5 17.64 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg>
            </span>
            <p class="mt-5 text-xs font-bold uppercase tracking-widest text-earth-300"><?= $this->e(__('Dónde estamos')) ?></p>
            <p class="mt-2 text-2xl font-bold"><?= $this->e($address) ?></p>
            <a href="<?= $this->e(maps_url()) ?>" target="_blank" rel="noopener" class="btn mt-6 w-fit bg-white text-brand-800 hover:bg-cream-100"><?= $this->e(__('Abrir en Google Maps')) ?></a>
        </div>
    <?php endif; ?>
</section>

<!-- Planifica tu visita -->
<section id="planifica" class="relative isolate scroll-mt-24 overflow-hidden bg-brand-800 py-20 text-white">
    <div class="absolute -right-32 -top-32 -z-10 h-96 w-96 rounded-full bg-coral-500/20 blur-3xl"></div>
    <div class="container-site grid items-start gap-12 lg:grid-cols-5">
        <div class="reveal lg:col-span-2">
            <span class="eyebrow text-earth-300"><?= $this->e(__('¿Listo para visitarnos?')) ?></span>
            <h2 class="mt-3 text-3xl font-bold sm:text-4xl"><?= $this->e(__('Planifica tu visita')) ?></h2>
            <p class="mt-5 text-lg leading-relaxed text-brand-100/90"><?= $this->e(__('Déjanos tus datos y alguien de nuestra congregación te contactará antes de tu visita para darte la bienvenida, acompañarte el día que vengas y responder tus preguntas.')) ?></p>
            <ul class="mt-8 space-y-3 text-brand-50">
                <?php foreach ([__('Te recibimos personalmente en la entrada'), __('Te ayudamos a encontrar la clase de tus niños'), __('Respondemos todas tus preguntas')] as $point): ?>
                    <li class="flex items-center gap-3">
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-earth-400 text-brand-900"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg></span>
                        <?= $this->e($point) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="reveal rounded-3xl bg-white p-6 text-gray-700 shadow-2xl sm:p-10 lg:col-span-3">
            <?php if ($sent): ?>
                <div class="py-6 text-center">
                    <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-earth-100 text-earth-700"><svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg></span>
                    <h3 class="mt-6 text-2xl font-bold text-gray-900"><?= $this->e($state['ok'] ? __('¡Gracias, :name!', [':name' => $state['ok']]) : __('¡Gracias!')) ?></h3>
                    <p class="mx-auto mt-3 max-w-md text-gray-600"><?= $this->e(__('Recibimos tu solicitud. Alguien de nuestra congregación te contactará antes de tu visita. ¡Nos alegra mucho que vengas!')) ?></p>
                    <div class="mt-8 flex flex-wrap justify-center gap-3">
                        <?php if ($whatsappUrl): ?><a href="<?= $this->e($whatsappUrl) ?>" target="_blank" rel="noopener" class="btn bg-[#25D366] text-white hover:brightness-95"><?= $this->e(__('Escríbenos por WhatsApp')) ?></a><?php endif; ?>
                        <?php if ($address): ?><a href="<?= $this->e(maps_url()) ?>" target="_blank" rel="noopener" class="btn-ghost"><?= $this->e(__('Cómo llegar')) ?></a><?php endif; ?>
                    </div>
                </div>
            <?php elseif ($hasForm): ?>
                <form method="post" action="/visitanos" class="grid gap-5 sm:grid-cols-2" novalidate>
                    <?= csrf_field() ?>
                    <!-- Campo trampa para robots (oculto) -->
                    <div class="absolute -left-[9999px]" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                    <?php if (isset($errors['form'])): ?>
                        <p class="rounded-xl bg-coral-50 px-4 py-3 text-sm font-medium text-coral-700 sm:col-span-2"><?= $this->e($errors['form']) ?></p>
                    <?php endif; ?>

                    <div class="sm:col-span-2">
                        <label for="v-name" class="mb-1.5 block text-sm font-bold text-gray-800"><?= $this->e(__('Nombre')) ?> <span class="text-coral-600">*</span></label>
                        <input id="v-name" type="text" name="name" value="<?= $this->e($old['name']) ?>" required autocomplete="name" class="w-full rounded-xl border-gray-200 px-4 py-3 focus:border-brand-500 focus:ring-brand-500">
                        <?= $error('name') ?>
                    </div>
                    <div>
                        <label for="v-phone" class="mb-1.5 block text-sm font-bold text-gray-800"><?= $this->e(__('Teléfono o WhatsApp')) ?> <span class="text-coral-600">*</span></label>
                        <input id="v-phone" type="tel" name="phone" value="<?= $this->e($old['phone']) ?>" required autocomplete="tel" placeholder="6000-0000" class="w-full rounded-xl border-gray-200 px-4 py-3 focus:border-brand-500 focus:ring-brand-500">
                        <?= $error('phone') ?>
                    </div>
                    <div>
                        <label for="v-email" class="mb-1.5 block text-sm font-bold text-gray-800"><?= $this->e(__('Correo')) ?> <span class="font-normal text-gray-400">(<?= $this->e(__('opcional')) ?>)</span></label>
                        <input id="v-email" type="email" name="email" value="<?= $this->e($old['email']) ?>" autocomplete="email" class="w-full rounded-xl border-gray-200 px-4 py-3 focus:border-brand-500 focus:ring-brand-500">
                        <?= $error('email') ?>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="v-date" class="mb-1.5 block text-sm font-bold text-gray-800"><?= $this->e(__('¿Qué día nos visitarás?')) ?></label>
                        <input id="v-date" type="date" name="visit_date" value="<?= $this->e($old['visit_date']) ?>" min="<?= date('Y-m-d') ?>" class="w-full rounded-xl border-gray-200 px-4 py-3 focus:border-brand-500 focus:ring-brand-500">
                        <?= $error('visit_date') ?>
                    </div>
                    <div>
                        <label for="v-adults" class="mb-1.5 block text-sm font-bold text-gray-800"><?= $this->e(__('Adultos')) ?></label>
                        <input id="v-adults" type="number" name="adults" value="<?= (int) $old['adults'] ?>" min="1" max="30" class="w-full rounded-xl border-gray-200 px-4 py-3 focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div>
                        <label for="v-children" class="mb-1.5 block text-sm font-bold text-gray-800"><?= $this->e(__('Niños')) ?></label>
                        <input id="v-children" type="number" name="children" value="<?= (int) $old['children'] ?>" min="0" max="30" class="w-full rounded-xl border-gray-200 px-4 py-3 focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="v-message" class="mb-1.5 block text-sm font-bold text-gray-800"><?= $this->e(__('¿Algo que debamos saber o una pregunta?')) ?> <span class="font-normal text-gray-400">(<?= $this->e(__('opcional')) ?>)</span></label>
                        <textarea id="v-message" name="message" rows="3" class="w-full rounded-xl border-gray-200 px-4 py-3 focus:border-brand-500 focus:ring-brand-500"><?= $this->e($old['message']) ?></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="btn-primary w-full py-4 text-base"><?= $this->e(__('Planificar mi visita')) ?></button>
                        <p class="mt-3 text-center text-xs text-gray-400"><?= $this->e(__('Solo usaremos tus datos para coordinar tu visita.')) ?></p>
                    </div>
                </form>
            <?php elseif ($whatsappUrl): ?>
                <div class="py-6 text-center">
                    <p class="text-lg text-gray-600"><?= $this->e(__('Escríbenos y coordinamos tu visita.')) ?></p>
                    <a href="<?= $this->e($whatsappUrl) ?>" target="_blank" rel="noopener" class="btn mt-6 bg-[#25D366] text-white hover:brightness-95"><?= $this->e(__('Escríbenos por WhatsApp')) ?></a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php $this->insert('partials/footer', get_defined_vars()) ?>
