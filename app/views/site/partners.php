<section class="sec"><h1 class="h1"><?= e(t('nav.partners')) ?></h1><p class="lead"><?= e(t('partners.lead')) ?></p>
<div class="proj-grid"><?php foreach ($partners as $p): ?>
<article class="proj"><strong><?= $p['url'] ? '<a href="' . e($p['url']) . '" rel="noopener" target="_blank">' . e($p['name']) . '</a>' : e($p['name']) ?></strong><small><?= e($p['kind']) ?></small><p><?= e($p['description']) ?></p></article>
<?php endforeach; ?></div>
<h2 class="h2"><?= e(t('partners.become')) ?></h2><p><?= e(t('partners.become_text')) ?></p><p><a class="btn" href="<?= e(url('/contact') . '?topic=partnership') ?>"><?= e(t('nav.contact')) ?></a></p></section>
