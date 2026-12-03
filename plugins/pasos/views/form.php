<?php
$errors = $state['errors'];
$old = $state['old'] + ['first_name' => '', 'last_name' => '', 'email' => '', 'phone' => '', 'follow_up' => '', 'options' => [], 'message' => ''];
$sent = $state['ok'] !== null;
$openOnLoad = $sent || $errors;
$error = fn (string $field) => isset($errors[$field]) ? '<p class="mt-1 text-sm font-medium text-coral-600">' . $this->e($errors[$field]) . '</p>' : '';
$input = 'w-full rounded-xl border-0 bg-gray-100 px-4 py-3 text-gray-900 ring-1 ring-transparent transition focus:bg-white focus:ring-2 focus:ring-brand-500';
$required = '<span class="ml-1 text-xs font-normal text-gray-400">(' . $this->e(__('obligatorio')) . ')</span>';
?>
<section id="paso-form" class="container-site scroll-mt-24 pb-20"
         x-data="{ open: <?= $openOnLoad ? 'true' : 'false' ?> }"
         x-init="$watch('open', v => document.body.style.overflow = v ? 'hidden' : '')"
         @keydown.window.escape="open = false">

    <!-- Llamado a la acción -->
    <div class="reveal relative isolate mx-auto max-w-5xl overflow-hidden rounded-[2rem] bg-brand-800 px-8 py-12 text-center text-white shadow-2xl sm:px-16">
        <div class="absolute -right-24 -top-24 -z-10 h-72 w-72 rounded-full bg-coral-500/25 blur-3xl"></div>
        <div class="absolute -bottom-24 -left-24 -z-10 h-72 w-72 rounded-full bg-earth-400/20 blur-3xl"></div>
        <h2 class="text-3xl font-bold sm:text-4xl"><?= $this->e(__($form['heading'])) ?></h2>
        <p class="mx-auto mt-4 max-w-2xl text-lg text-brand-100/90"><?= $this->e(__($form['text'])) ?></p>
        <button type="button" @click="open = true" class="btn-primary mt-8 px-8 py-4 text-base"><?= $this->e(__($form['button'])) ?></button>
    </div>

    <!-- Ventana con el formulario -->
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-[70] flex items-start justify-center overflow-y-auto bg-brand-950/70 p-4 backdrop-blur-sm sm:items-center"
         @click.self="open = false" role="dialog" aria-modal="true" aria-labelledby="paso-form-title">
        <div class="relative my-8 w-full max-w-xl rounded-3xl bg-white p-6 text-gray-700 shadow-2xl sm:p-10" x-show="open" x-transition>
            <button type="button" @click="open = false" class="absolute right-4 top-4 grid h-10 w-10 place-items-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-700" aria-label="<?= $this->e(__('Cerrar')) ?>">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>

            <?php if ($sent): ?>
                <div class="py-6 text-center">
                    <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-earth-100 text-earth-700"><svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg></span>
                    <h3 id="paso-form-title" class="mt-6 text-2xl font-bold text-gray-900"><?= $this->e(__('¡Gracias, :name!', [':name' => $state['ok']])) ?></h3>
                    <p class="mx-auto mt-3 max-w-sm text-gray-600">
                        <?= $this->e($form['type'] === 'oracion' ? __('Recibimos tu petición. Estaremos orando por ti.') : __('Recibimos tu solicitud. Un hermano de la iglesia se pondrá en contacto contigo pronto.')) ?>
                    </p>
                    <button type="button" @click="open = false" class="btn-ghost mt-8"><?= $this->e(__('Cerrar')) ?></button>
                </div>
            <?php else: ?>
                <h3 id="paso-form-title" class="pr-10 text-2xl font-extrabold uppercase tracking-wide text-brand-800"><?= $this->e(__($form['title'])) ?></h3>

                <form method="post" action="/pasos/<?= $this->e($form['type']) ?>" class="mt-6 space-y-5" novalidate>
                    <?= csrf_field() ?>
                    <div class="absolute -left-[9999px]" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                    <?php if (isset($errors['form'])): ?>
                        <p class="rounded-xl bg-coral-50 px-4 py-3 text-sm font-medium text-coral-700"><?= $this->e($errors['form']) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($form['message_required'])): ?>
                        <div>
                            <label for="p-message" class="mb-1.5 block text-sm font-bold text-gray-800"><?= $this->e(__($form['message_label'])) ?><?= $required ?></label>
                            <textarea id="p-message" name="message" rows="4" required class="<?= $input ?>"><?= $this->e($old['message']) ?></textarea>
                            <?= $error('message') ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($form['follow_up'])): ?>
                        <fieldset>
                            <legend class="mb-2 text-sm font-bold text-gray-800"><?= $this->e(__('¿Te gustaría que alguien te contacte?')) ?><?= $required ?></legend>
                            <div class="flex gap-3">
                                <?php foreach (['si' => __('Sí'), 'no' => __('No')] as $value => $label): ?>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="follow_up" value="<?= $value ?>" <?= $old['follow_up'] === $value ? 'checked' : '' ?> class="peer sr-only">
                                        <span class="inline-flex min-w-[4.5rem] justify-center rounded-full border-2 border-gray-200 px-5 py-2 text-sm font-bold text-gray-600 transition peer-checked:border-brand-500 peer-checked:bg-brand-500 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400"><?= $this->e($label) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <?= $error('follow_up') ?>
                        </fieldset>
                    <?php endif; ?>

                    <?php if ($form['options']): ?>
                        <fieldset>
                            <legend class="mb-2 text-sm font-bold text-gray-800"><?= $this->e(__($form['options_label'])) ?></legend>
                            <div class="flex flex-wrap gap-2">
                                <?php foreach ($form['options'] as $option): ?>
                                    <label class="cursor-pointer">
                                        <input type="checkbox" name="options[]" value="<?= $this->e($option) ?>" <?= in_array($option, $old['options'], true) ? 'checked' : '' ?> class="peer sr-only">
                                        <span class="inline-flex items-center rounded-full border-2 border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 transition peer-checked:border-earth-400 peer-checked:bg-earth-50 peer-checked:text-brand-900 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400"><?= $this->e(__($option)) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                    <?php endif; ?>

                    <div>
                        <p class="mb-1.5 text-sm font-bold text-gray-800"><?= $this->e(__('Nombre')) ?></p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="p-first" class="mb-1 block text-xs text-gray-500"><?= $this->e(__('Nombre')) ?><?= $required ?></label>
                                <input id="p-first" type="text" name="first_name" value="<?= $this->e($old['first_name']) ?>" required autocomplete="given-name" class="<?= $input ?>">
                                <?= $error('first_name') ?>
                            </div>
                            <div>
                                <label for="p-last" class="mb-1 block text-xs text-gray-500"><?= $this->e(__('Apellido')) ?></label>
                                <input id="p-last" type="text" name="last_name" value="<?= $this->e($old['last_name']) ?>" autocomplete="family-name" class="<?= $input ?>">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="p-email" class="mb-1.5 block text-sm font-bold text-gray-800"><?= $this->e(__('Correo')) ?></label>
                        <input id="p-email" type="email" name="email" value="<?= $this->e($old['email']) ?>" autocomplete="email" class="<?= $input ?>">
                        <?= $error('email') ?>
                    </div>

                    <div>
                        <label for="p-phone" class="mb-1.5 block text-sm font-bold text-gray-800"><?= $this->e(__('Teléfono o WhatsApp')) ?></label>
                        <input id="p-phone" type="tel" name="phone" value="<?= $this->e($old['phone']) ?>" autocomplete="tel" placeholder="6000-0000" class="<?= $input ?>">
                        <?= $error('phone') ?>
                        <p class="mt-1 text-xs text-gray-400"><?= $this->e(__('Déjanos al menos un teléfono o un correo.')) ?></p>
                    </div>

                    <?php if (empty($form['message_required'])): ?>
                        <div>
                            <label for="p-message" class="mb-1.5 block text-sm font-bold text-gray-800"><?= $this->e(__($form['message_label'])) ?></label>
                            <textarea id="p-message" name="message" rows="3" class="<?= $input ?>"><?= $this->e($old['message']) ?></textarea>
                        </div>
                    <?php endif; ?>

                    <div class="pt-2 text-center">
                        <button type="submit" class="btn-primary px-10 py-3.5 text-base"><?= $this->e(__($form['submit'])) ?></button>
                        <p class="mt-3 text-xs text-gray-400"><?= $this->e(__('Tus datos solo los verán los hermanos encargados de contactarte.')) ?></p>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
