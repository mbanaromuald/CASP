<section class="sec narrow"><h1 class="h1"><?= e(t('nav.predict')) ?></h1><p class="lead"><?= e(t('predict.lead')) ?></p>
<?php if ($open): ?>
<form class="form" id="predict-form" method="post" action="<?= e(aurl('/api/v1/predict')) ?>" data-ajax>
<?= Csrf::field() ?><input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
<label for="pn"><?= e(t('live.nick')) ?></label><input id="pn" name="nick" maxlength="30" required>
<?php for ($i = 1; $i <= 3; $i++): ?><label for="p<?= $i ?>"><?= e(t('predict.pick', ['n' => $i])) ?></label><select id="p<?= $i ?>" name="pick<?= $i ?>" required><option value=""></option><?php foreach ($cands as $c): ?><option value="<?= (int)$c['cid'] ?>"><?= e(flag($c['iso2'])) ?> <?= e($c['stage_name'] ?: $c['full_name']) ?></option><?php endforeach; ?></select><?php endfor; ?>
<button class="btn" type="submit"><?= e(t('predict.go')) ?></button><p class="form-msg" role="status"></p></form>
<?php else: ?><p class="muted"><?= e(t('predict.closed')) ?></p><?php endif; ?>
<h2 class="h2"><?= e(t('predict.board')) ?></h2>
<ol class="mini-list"><?php foreach ($board as $b): ?><li><strong><?= e($b['nick']) ?></strong> <b><?= (int)$b['points'] ?></b></li><?php endforeach; ?></ol></section>
