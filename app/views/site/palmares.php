<section class="sec"><h1 class="h1"><?= e(t('nav.hall')) ?></h1><p class="lead"><?= e(t('hall.lead')) ?></p>
<div class="champs big"><?php foreach ($rows as $c): ?>
<a class="champ" href="<?= e(url('/slameurs/' . $c['cid'])) ?>"><span class="yr"><?= (int)$c['year'] ?></span><strong><?= e($c['stage_name'] ?: $c['full_name']) ?></strong><span><?= e(flag($c['iso2'])) ?> <?= e(Content::country_name($c)) ?> · <?= e($c['city']) ?></span></a>
<?php endforeach; ?></div></section>
