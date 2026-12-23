<section class="sec" id="std-page"><h1 class="h1"><?= e(t('nav.standings')) ?> <small id="std-stamp"><?= $std['edition'] ? 'CASP ' . (int)$std['edition'] : '' ?></small></h1>
<div class="chips" id="std-tabs"><button type="button" data-tab="general" aria-current="true"><?= e(t('std.general')) ?></button><?php foreach ($std['rounds'] as $r): ?><button type="button" data-tab="r<?= (int)$r['id'] ?>"><?= e($r['label']) ?></button><?php endforeach; ?><button type="button" data-tab="mine" id="tab-mine" hidden><?= e(t('std.mine')) ?></button></div>
<div id="std-body"><?= View::partial('site/_std_tables', ['std' => $std]) ?></div>
<?php if (!$std['general'] && !array_filter($std['rounds'], function ($r) { return $r['total'] > 0; })): ?><p class="muted"><?= e(t('std.empty')) ?></p><?php endif; ?>
</section>
