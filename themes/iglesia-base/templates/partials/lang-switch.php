<?php
// Selector ES | EN. Las URLs son absolutas para que el reescritor de enlaces (/en/…) no las toque.
use Cms\Support\Locale;

$mobile = $mobile ?? false;
$languages = ['es' => ['ES', 'Español'], 'en' => ['EN', 'English']];
?>
<div class="<?= $mobile ? 'flex' : 'hidden sm:flex' ?> shrink-0 items-center rounded-full bg-gray-100 p-0.5 text-xs font-bold" role="group" aria-label="<?= $this->e(__('Idioma')) ?>">
    <?php foreach ($languages as $code => [$short, $name]): ?>
        <?php $active = locale() === $code; ?>
        <a href="<?= $this->e(Locale::alternateUrl($code)) ?>" hreflang="<?= $code ?>" lang="<?= $code ?>" title="<?= $name ?>"
           <?= $active ? 'aria-current="true"' : '' ?>
           class="rounded-full px-2.5 py-1.5 transition <?= $active ? 'bg-white text-brand-700 shadow-sm' : 'text-gray-500 hover:text-brand-700' ?>">
            <?= $short ?><span class="sr-only"> – <?= $name ?></span>
        </a>
    <?php endforeach; ?>
</div>
