<section class="sec"><h1 class="h1"><?= e(t('nav.editions')) ?></h1>
<div class="ed-grid">
<?php foreach ($editions as $ed): ?>
<a class="ed-card" href="<?= e(url('/editions/' . $ed['year'])) ?>">
  <span class="yr"><?= (int)$ed['year'] ?></span>
  <strong><?= e($ed['city']) ?><?= $ed['host_country'] ? ', ' . e($ed['host_country']) : '' ?></strong>
  <em><?= e(t('format.' . $ed['format'])) ?><?= $ed['dates_label'] ? ' · ' . e($ed['dates_label']) : '' ?></em>
  <?php if ($ed['champion']): ?><span class="win"><?= e(t('ed.champion')) ?> : <?= e($ed['champion']) ?> (<?= e($ed['champion_country']) ?>)</span><?php endif; ?>
  <small><?= $ed['countries_count'] ? e(t('ed.countries', ['n' => $ed['countries_count']])) : '' ?><?= $ed['attendance'] ? ' · ~' . number_format((int)$ed['attendance'], 0, ',', ' ') . ' ' . e(t('ed.entries')) : '' ?></small>
</a>
<?php endforeach; ?>
</div></section>
