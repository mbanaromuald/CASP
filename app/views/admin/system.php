<section class="card"><h2>Autodiagnostic</h2><ul class="chk-list"><?php foreach ($chk as $c): ?><li class="<?= $c['ok'] ? 'ok' : $c['level'] ?>"><b><?= $c['ok'] ? '✓' : ($c['level'] === 'warn' ? '!' : '✗') ?></b> <?= e($c['label']) ?><?= $c['detail'] ? ' <small>' . e($c['detail']) . '</small>' : '' ?></li><?php endforeach; ?></ul></section>
<div class="grid2"><section class="card"><h2>Informations</h2><ul><li>Version : <b><?= e($info['version']) ?></b></li><li>PHP : <?= e($info['php']) ?> · Base : <?= e($info['db']) ?></li><li>Espace disque libre : <?= e($info['disk']) ?></li><li>Dernier cron : <?= e($info['cron_last']) ?></li><li>File de jobs : <?= (int)$info['queue'] ?></li></ul>
<form method="post" class="inline-actions"><?= Csrf::field() ?><button class="btn ghost sm" formaction="<?= e(aurl('/admin/system/snapshots')) ?>">Régénérer les snapshots</button><button class="btn ghost sm" formaction="<?= e(aurl('/admin/system/worker')) ?>">Exécuter le worker</button><button class="btn ghost sm" formaction="<?= e(aurl('/admin/system/housekeeping')) ?>">Nettoyage</button></form></section>
<section class="card"><h2>Tâches cron à créer (cPanel)</h2><pre class="out">* * * * *     php <?= e(ROOT) ?>/app/cli/worker.php
*/5 * * * *   php <?= e(ROOT) ?>/app/cli/cron.php snapshots
0 3 * * *     php <?= e(ROOT) ?>/app/cli/backup.php
30 3 * * *    php <?= e(ROOT) ?>/app/cli/cron.php housekeeping
0 8 * * 1     php <?= e(ROOT) ?>/app/cli/cron.php digest</pre>
<p class="meta">Sans cron : appelez chaque minute <code><?= e(site_url()) ?>/cron/tick?key=<?= e($info['cron_key']) ?></code> depuis un service de supervision gratuit.</p></section></div>
<section class="card"><h2>Journal d'erreurs (40 dernières lignes)</h2><pre class="out"><?= e($tail ?: 'Aucune erreur enregistrée.') ?></pre></section>
