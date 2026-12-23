<section class="sec"><h1 class="h1"><?= e(t('nav.countries')) ?> <small><?= count($countries) ?></small></h1>
<div class="chips" role="tablist">
  <a href="<?= e(url('/pays')) ?>"<?= $region === '' ? ' aria-current="true"' : '' ?>><?= e(t('region.all')) ?></a>
  <?php foreach ($regions as $k => $v): ?><a href="<?= e(url('/pays') . '?region=' . $k) ?>"<?= $region === $k ? ' aria-current="true"' : '' ?>><?= e($v) ?></a><?php endforeach; ?>
  <a href="<?= e(url('/pays') . '?status=participant') ?>"<?= $status === 'participant' ? ' aria-current="true"' : '' ?>><?= e(t('status.participant')) ?></a>
</div>
<div class="c-grid"><?php foreach ($countries as $c): ?>
<a class="c-card" href="<?= e(url('/pays/' . $c['iso2'])) ?>"><span class="fl"><?= e(flag($c['iso2'])) ?></span><strong><?= e(Content::country_name($c)) ?></strong><small><?= e($c['ambassador'] ?: t('country.no_amb')) ?></small><?php if ($c['verification'] === 'todo'): ?><i class="todo" title="<?= e(t('country.todo')) ?>"></i><?php endif; ?></a>
<?php endforeach; ?></div></section>
