<section class="sec"><h1 class="h1"><?= e(t('nav.projects')) ?></h1><p class="lead"><?= e(t('proj.lead')) ?></p>
<div class="proj-grid"><?php foreach ($projects as $p): ?>
<a class="proj" href="<?= e(url('/projets/' . $p['slug'])) ?>"><strong><?= e(lf($p, 'title')) ?></strong><p><?= e(excerpt(lf($p, 'body'), 170)) ?></p><?php if ($p['donors']): ?><small><?= e(t('proj.donors')) ?> : <?= e($p['donors']) ?></small><?php endif; ?></a>
<?php endforeach; ?></div></section>
