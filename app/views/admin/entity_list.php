<?php $name = $e['name']; $lk = ['country_id' => 'country', 'edition_id' => 'edition', 'candidate_id' => 'candidate', 'round_id' => 'round', 'user_id' => 'user']; ?>
<div class="adm-bar"><form method="get"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher"><button class="btn ghost sm">Rechercher</button></form>
<?php if (Auth::role() !== 'ambassador'): ?><a class="btn sm" href="<?= e(aurl('/admin/e/' . $name . '/new')) ?>">+ Nouveau</a><?php endif; ?></div>
<p class="meta"><?= (int)$total ?> élément(s)</p>
<div class="tbl-wrap"><table class="tbl"><thead><tr><?php foreach ($e['cols'] as $c => $lab): ?><th><?= e($lab) ?></th><?php endforeach; ?><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
<?php foreach ($e['cols'] as $c => $lab): $v = $r[$c] ?? ''; if (isset($lk[$c]) && $v !== null && $v !== '') { $m = admin_lookup($lk[$c]); $v = $m[$v] ?? $v; } elseif (in_array($c, ['ai_consent', 'active', 'ai_generated'], true)) { $v = $v ? 'oui' : 'non'; } ?><td><?= e(mb_substr((string)$v, 0, 80)) ?></td><?php endforeach; ?>
<td class="act"><a href="<?= e(aurl('/admin/e/' . $name . '/' . $r['id'])) ?>">Modifier</a>
<?php if (Auth::role() !== 'ambassador'): ?><form method="post" action="<?= e(aurl('/admin/e/' . $name . '/' . $r['id'] . '/delete')) ?>" onsubmit="return confirm('Supprimer cet élément ?')"><?= Csrf::field() ?><button class="lnk" type="submit">Supprimer</button></form><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<nav class="pager"><?php if ($page > 1): ?><a class="btn ghost sm" href="?page=<?= $page - 1 ?>&q=<?= urlencode($q) ?>">←</a><?php endif; ?><span>Page <?= $page ?>/<?= $pages ?></span><?php if ($page < $pages): ?><a class="btn ghost sm" href="?page=<?= $page + 1 ?>&q=<?= urlencode($q) ?>">→</a><?php endif; ?></nav>
