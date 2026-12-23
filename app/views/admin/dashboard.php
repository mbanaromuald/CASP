<?php if (!empty($setup) && setting('setup_done', '0') !== '1'): $todo = array_filter($setup, function ($x) { return !$x[2]; }); ?>
<div class="adm-note"><b>Configuration à finaliser</b> : <?php foreach ($setup as $x): ?><span class="pill <?= $x[2] ? 'ok' : 'todo' ?>"><?= $x[2] ? '✓' : '○' ?> <?= e($x[1]) ?></span> <?php endforeach; ?> <a class="btn sm" href="<?= e(aurl('/admin/setup')) ?>">Ouvrir la configuration guidée</a></div>
<?php endif; ?>
<div class="kpis">
  <div class="kpi"><b><?= $k['subs'] ?></b><span>abonnés newsletter</span><small><?= $k['pending_subs'] ?> en attente de confirmation</small></div>
  <div class="kpi"><b><?= $k['push'] ?></b><span>appareils notifiés</span></div>
  <div class="kpi"><b><?= $k['msgs'] + $k['apps'] ?></b><span>messages / candidatures à traiter</span><a href="<?= e(aurl('/admin/inbox')) ?>">Ouvrir</a></div>
  <div class="kpi"><b><?= $k['review'] ?></b><span>messages de chat à modérer</span></div>
  <div class="kpi"><b><?= $k['countries'] - $k['countries_todo'] ?>/<?= $k['countries'] ?></b><span>fiches pays vérifiées</span><a href="<?= e(aurl('/admin/data')) ?>"><?= $k['issues'] ?> anomalie(s)</a></div>
  <div class="kpi"><b><?= $ai_day['requests'] ?></b><span>requêtes IA aujourd'hui</span><small><?= number_format($ai_month['in'] + $ai_month['out'], 0, ',', ' ') ?> jetons ce mois · IA <?= $ai_on ? 'active' : 'inactive' ?></small></div>
</div>
<div class="grid2">
  <section class="card"><h2>Direct</h2>
    <p>Édition : <b><?= $ed ? 'CASP ' . (int)$ed['year'] . ' — ' . e($ed['city']) . ' (' . e($ed['status']) . ')' : 'aucune' ?></b></p>
    <p>État : <b><?= e($live['status']) ?></b> · version snapshot <?= (int)$live['version'] ?></p>
    <p><a class="btn" href="<?= e(aurl('/admin/regie')) ?>">Ouvrir la régie</a></p>
    <p class="meta">Dernier cron : <?= $cron_last ? e($cron_last) . ' UTC' : '<b>jamais exécuté</b> (voir Système)' ?> · file de jobs : <?= $k['queue'] ?></p>
  </section>
  <section class="card"><h2>Pages vues (14 derniers jours)</h2>
    <?php $max = max(1, max(array_map(function ($h) { return (int)$h['h']; }, $hits ?: [['h' => 1]]))); ?>
    <div class="spark"><?php foreach ($hits as $h): ?><i style="height:<?= max(4, (int)round(100 * $h['h'] / $max)) ?>%" title="<?= e($h['d']) ?> : <?= (int)$h['h'] ?>"></i><?php endforeach; ?><?php if (!$hits): ?><span class="meta">Pas encore de données.</span><?php endif; ?></div>
  </section>
</div>
<section class="card"><h2>Activité récente</h2><table class="tbl"><tbody><?php foreach ($recent as $r): ?><tr><td><?= e($r['created_at']) ?></td><td><?= e($r['name'] ?: '—') ?></td><td><?= e($r['action']) ?> <?= e($r['entity']) ?> <?= e($r['entity_id']) ?></td></tr><?php endforeach; ?></tbody></table></section>
