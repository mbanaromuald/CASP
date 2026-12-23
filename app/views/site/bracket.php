<section class="sec" id="bracket-page"><h1 class="h1"><?= e(t('nav.bracket')) ?></h1>
<div class="bracket" id="bracket">
<?php foreach ($br['rounds'] as $r): ?>
<div class="b-col"><h2><?= e($r['label']) ?></h2>
<?php foreach ($r['performances'] as $p): ?><div class="b-card<?= $p['status'] === 'published' ? ' done' : '' ?>"><span><?= e(flag($p['country'])) ?> <?= e($p['candidate']) ?></span><b><?= $p['score'] !== null ? number_format((float)$p['score'], 2, ',', '') : '·' ?></b></div><?php endforeach; ?>
</div>
<?php endforeach; ?>
<?php if (!$br['rounds']): ?><p class="muted"><?= e(t('bracket.empty')) ?></p><?php endif; ?>
</div></section>
