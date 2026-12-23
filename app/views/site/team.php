<section class="sec"><h1 class="h1"><?= e(t('nav.team')) ?></h1><p class="lead"><?= e(t('team.lead')) ?></p>
<?php foreach ([1 => 'team.l1', 2 => 'team.l2'] as $lv => $lab): if (!empty($team[$lv])): ?>
<h2 class="h2"><?= e(t($lab)) ?></h2><div class="proj-grid"><?php foreach ($team[$lv] as $m): ?><article class="proj"><strong><?= e($m['role']) ?></strong><small><?= e($m['name']) ?></small><?php if ($m['bio']): ?><p><?= e($m['bio']) ?></p><?php endif; ?></article><?php endforeach; ?></div>
<?php endif; endforeach; ?>
<h2 class="h2"><?= e(t('team.l3')) ?></h2><p><?= e(t('team.l3_text', ['n' => $ambassadors])) ?> <a href="<?= e(url('/pays')) ?>"><?= e(t('home.all')) ?></a></p>
<h2 class="h2"><?= e(t('team.l4')) ?></h2><p><?= e(t('team.l4_text')) ?> <a href="<?= e(url('/recrutement') . '#benevole') ?>"><?= e(t('nav.join')) ?></a></p></section>
