<section class="sec"><p class="crumb"><a href="<?= e(url('/editions')) ?>"><?= e(t('nav.editions')) ?></a></p>
<h1 class="h1">CASP <?= (int)$e['year'] ?> <small><?= e($e['city']) ?></small></h1>
<p class="lead"><?= e(lf($e, 'description')) ?></p>
<ul class="facts">
  <li><b><?= e(t('ed.format')) ?></b><?= e(t('format.' . $e['format'])) ?></li>
  <?php if ($e['dates_label']): ?><li><b><?= e(t('ed.dates')) ?></b><?= e($e['dates_label']) ?></li><?php endif; ?>
  <?php if ($e['host_country']): ?><li><b><?= e(t('ed.host')) ?></b><?= e($e['host_country']) ?></li><?php endif; ?>
  <?php if ($e['countries_count']): ?><li><b><?= e(t('nav.countries')) ?></b><?= (int)$e['countries_count'] ?></li><?php endif; ?>
  <?php if ($e['attendance']): ?><li><b><?= e(t('ed.entries')) ?></b>~<?= number_format((int)$e['attendance'], 0, ',', ' ') ?> <small>(<?= e($e['attendance_basis']) ?>)</small></li><?php endif; ?>
</ul>
<?php if ($rounds): foreach ($rounds as $r): ?>
<h2 class="h2"><?= e($r['label']) ?></h2>
<?php foreach ($r['groups'] as $g => $rows): ?>
  <?php if (count($r['groups']) > 1): ?><h3><?= e(t('std.group')) ?> <?= e($g) ?></h3><?php endif; ?>
  <table class="tbl"><thead><tr><th>#</th><th><?= e(t('std.slammer')) ?></th><th><?= e(t('std.country')) ?></th><th class="num"><?= e(t('std.score')) ?></th></tr></thead><tbody>
  <?php foreach ($rows as $x): ?><tr><td><?= (int)$x['rank'] ?></td><td><a href="<?= e(url('/slameurs/' . $x['cid'])) ?>"><?= e($x['stage_name'] ?: $x['full_name']) ?></a></td><td><?= e(flag($x['iso2'])) ?> <?= e(Content::country_name($x)) ?></td><td class="num"><?= number_format((float)$x['final_score'], 2, ',', '') ?></td></tr><?php endforeach; ?>
  </tbody></table>
<?php endforeach; endforeach; endif; ?>
<h2 class="h2"><?= e(t('ed.participants')) ?></h2>
<table class="tbl"><thead><tr><th>#</th><th><?= e(t('std.country')) ?></th><th><?= e(t('std.slammer')) ?></th><th><?= e(t('ed.result')) ?></th></tr></thead><tbody>
<?php foreach ($parts as $p): ?><tr><td><?= $p['rank_final'] ? (int)$p['rank_final'] : '' ?></td><td><a href="<?= e(url('/pays/' . $p['iso2'])) ?>"><?= e(flag($p['iso2'])) ?> <?= e(Content::country_name($p)) ?></a></td><td><?php if ($p['cid']): ?><a href="<?= e(url('/slameurs/' . $p['cid'])) ?>"><?= e($p['stage_name'] ?: $p['full_name']) ?></a><?php endif; ?></td><td><?= e($p['result']) ?></td></tr><?php endforeach; ?>
</tbody></table>
<?php if ($schedule): ?><h2 class="h2"><?= e(t('nav.schedule')) ?></h2><ul class="sched"><?php foreach ($schedule as $s): ?><li><time data-utc="<?= e($s['starts_at']) ?>"><?= e(fmt_date($s['starts_at'], true)) ?></time><strong><?= e($s['title']) ?></strong><em><?= e($s['location']) ?></em></li><?php endforeach; ?></ul><?php endif; ?>
</section>
