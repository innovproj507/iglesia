<?php
// Página "Actividades": últimas reuniones y actividades publicadas en el blog
$recentActivities = db()->medoo()->select('posts', '*', [
    'post_type' => 'post',
    'status' => 'published',
    'ORDER' => ['published_at' => 'DESC'],
    'LIMIT' => 3,
]);
$recentActivities = array_map('translate_post', $recentActivities);
?>
<?php if ($recentActivities): ?>
    <section class="bg-cream-100 py-20">
        <div class="container-site">
            <div class="mb-10 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <span class="eyebrow"><?= $this->e(__('Lo que hemos vivido')) ?></span>
                    <h2 class="section-title mt-2"><?= $this->e(option('blog_title') ?: __('Actividades recientes')) ?></h2>
                </div>
                <a href="/blog" class="btn-ghost"><?= $this->e(__('Ver todas')) ?></a>
            </div>
            <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($recentActivities as $activity): ?>
                    <?= $this->fetch('partials/card-post', ['post' => $activity, 'href' => '/' . $activity['slug']]) ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>
