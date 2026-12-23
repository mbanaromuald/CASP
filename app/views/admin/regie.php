<div id="regie" class="regie" data-csrf="<?= e(Csrf::token()) ?>">
<?php if (!$ed): ?><p class="adm-note">Aucune édition. Créez-en une dans « Éditions », puis des tours dans « Compétition ».</p><?php endif; ?>
<section class="card stage"><h2>Sur scène</h2>
  <div id="rg-now" class="rg-now"><p class="meta">Aucun passage en cours.</p></div>
  <div class="rg-timer"><b id="rg-clock">0:00</b><span id="rg-max"></span></div>
  <div class="rg-btns"><button class="btn" id="rg-stop" type="button">Fin du passage</button><button class="btn" id="rg-publish" type="button">Publier le score</button><button class="btn ghost" id="rg-reset" type="button">Réinitialiser</button></div>
  <div id="rg-scores" class="rg-scores"></div><p class="form-msg" id="rg-msg" role="status"></p>
</section>
<section class="card"><h2>Ordre de passage</h2>
<?php foreach ($rounds as $r): ?><h3><?= e($r['label']) ?> <small>(<?= e($r['status']) ?>)</small></h3>
  <ol class="rg-list"><?php foreach ($perfs[$r['id']] as $p): ?><li class="st-<?= e($p['status']) ?>"><span><?= (int)$p['stage_order'] ?>. <?= e(flag($p['iso2'])) ?> <?= e($p['stage_name'] ?: $p['full_name']) ?><?= $p['grp'] ? ' · poule ' . e($p['grp']) : '' ?></span>
    <em><?= e($p['status']) ?><?= $p['final_score'] !== null ? ' · ' . number_format((float)$p['final_score'], 2, ',', '') : '' ?></em>
    <?php if ($p['status'] === 'upcoming'): ?><button class="btn sm" type="button" data-start="<?= (int)$p['id'] ?>">Lancer</button><?php elseif ($p['status'] === 'scoring' || $p['status'] === 'on_stage'): ?><button class="btn ghost sm" type="button" data-select="<?= (int)$p['id'] ?>">Suivre</button><?php elseif (Auth::can('competition')): ?><button class="btn ghost sm" type="button" data-reopen="<?= (int)$p['id'] ?>">Rouvrir</button><?php endif; ?></li>
  <?php endforeach; if (!$perfs[$r['id']]): ?><li class="meta">Aucun passage. Faites le tirage dans « Compétition ».</li><?php endif; ?></ol>
<?php endforeach; ?></section>
<section class="card"><h2>Flux vidéo</h2><ul class="rg-list"><?php foreach ($streams as $s): ?><li><span><?= e($s['title']) ?> <small><?= e($s['provider']) ?></small></span><em><?= $s['active'] ? 'EN DIRECT' : 'hors ligne' ?></em><button class="btn ghost sm" type="button" data-stream="<?= (int)$s['id'] ?>" data-active="<?= $s['active'] ? 0 : 1 ?>"><?= $s['active'] ? 'Couper' : 'Diffuser' ?></button></li><?php endforeach; ?></ul>
<p><a href="<?= e(aurl('/admin/e/streams/new')) ?>">Ajouter un flux</a></p></section>
<section class="card"><h2>Bandeau d'actualité du direct</h2><form id="rg-ticker" class="inline-actions"><input id="rg-ticker-t" maxlength="200" placeholder="Message affiché sur tout le site"><button class="btn sm" type="submit">Publier</button><button class="btn ghost sm" type="button" id="rg-ticker-clear">Effacer</button></form></section>
<?php if ($chatReview): ?><section class="card"><h2>Chat à modérer</h2><ul class="rg-list"><?php foreach ($chatReview as $m): ?><li><span><b><?= e($m['nick']) ?></b> <?= e($m['body']) ?></span><form method="post" action="<?= e(aurl('/admin/inbox/chat/' . $m['id'] . '/approve')) ?>"><?= Csrf::field() ?><button class="btn sm">Approuver</button></form><form method="post" action="<?= e(aurl('/admin/inbox/chat/' . $m['id'] . '/hide')) ?>"><?= Csrf::field() ?><button class="btn ghost sm">Masquer</button></form></li><?php endforeach; ?></ul></section><?php endif; ?>
</div>
<script src="<?= e(asset('js/regie.js')) ?>" defer></script>
