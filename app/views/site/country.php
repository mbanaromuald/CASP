<section class="sec"><p class="crumb"><a href="<?= e(url('/pays')) ?>"><?= e(t('nav.countries')) ?></a></p>
<h1 class="h1"><span class="fl"><?= e(flag($c['iso2'])) ?></span> <?= e(Content::country_name($c)) ?></h1>
<ul class="facts">
  <li><b><?= e(t('country.region')) ?></b><?= e($regions[$c['region']] ?? $c['region']) ?></li>
  <li><b><?= e(t('country.status')) ?></b><?= e(t('status.' . $c['status'])) ?></li>
  <li><b><?= e(t('country.amb')) ?></b><?= e($c['ambassador'] ?: '—') ?><?= $c['amb_role'] ? '<small>' . e($c['amb_role']) . '</small>' : '' ?></li>
  <li><b><?= e(t('country.structure')) ?></b><?= e($c['structure'] ?: '—') ?><?= $c['legal_status'] ? '<small>' . e($c['legal_status']) . '</small>' : '' ?></li>
  <li><b><?= e(t('country.city')) ?></b><?= e($c['city'] ?: '—') ?></li>
  <?php if ($c['contact']): ?><li><b><?= e(t('country.contact')) ?></b><?= e($c['contact']) ?></li><?php endif; ?>
</ul>
<?php if ($c['amb_bio']): ?><div class="prose"><p><?= nl2br(e($c['amb_bio'])) ?></p></div><?php endif; ?>
<h2 class="h2"><?= e(t('country.parts')) ?></h2>
<?php if ($parts): ?><table class="tbl"><thead><tr><th><?= e(t('nav.editions')) ?></th><th><?= e(t('std.slammer')) ?></th><th><?= e(t('ed.result')) ?></th></tr></thead><tbody>
<?php foreach ($parts as $p): ?><tr><td><a href="<?= e(url('/editions/' . $p['year'])) ?>">CASP <?= (int)$p['year'] ?></a></td><td><?php if ($p['cid']): ?><a href="<?= e(url('/slameurs/' . $p['cid'])) ?>"><?= e($p['stage_name'] ?: $p['full_name']) ?></a><?php endif; ?></td><td><?= e($p['result']) ?></td></tr><?php endforeach; ?></tbody></table>
<?php else: ?><p><?= e(t('country.none')) ?></p><?php endif; ?>
<p><button class="btn ghost" type="button" data-mycountry="<?= e($c['iso2']) ?>"><?= e(t('country.follow')) ?></button></p>
</section>
