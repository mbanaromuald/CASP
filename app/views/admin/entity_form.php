<?php $name = $e['name']; ?>
<form class="adm-form" method="post" action="<?= e(aurl('/admin/e/' . $name . '/save')) ?>" enctype="multipart/form-data">
<?= Csrf::field() ?><input type="hidden" name="id" value="<?= (int)($row['id'] ?? 0) ?>">
<?php foreach ($e['fields'] as $f): list($col, $type, $label) = $f; $opts = $f[3] ?? []; $val = $row[$col] ?? ($type === 'check' ? ($col === 'active' ? 1 : 0) : ''); $id = 'f_' . $col;
  if (Auth::role() === 'ambassador' && in_array($col, ['status', 'region', 'verification', 'iso2', 'name_fr', 'name_en'], true)) { continue; } ?>
<div class="fld<?= in_array($type, ['textarea', 'html'], true) ? ' wide' : '' ?>">
<?php if ($type === 'check'): ?><label class="chk"><input type="checkbox" name="<?= e($col) ?>" value="1"<?= $val ? ' checked' : '' ?>> <?= e($label) ?></label>
<?php else: ?><label for="<?= e($id) ?>"><?= e($label) ?><?= !empty($opts['req']) ? ' *' : '' ?></label>
  <?php if ($type === 'textarea' || $type === 'html'): ?><textarea id="<?= e($id) ?>" name="<?= e($col) ?>" rows="<?= $type === 'html' ? 14 : 5 ?>"><?= e($val) ?></textarea>
  <?php elseif ($type === 'select'): ?><select id="<?= e($id) ?>" name="<?= e($col) ?>"><?php foreach ($opts['opts'] as $o): ?><option value="<?= e($o) ?>"<?= (string)$val === (string)$o ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select>
  <?php elseif (in_array($type, ['country', 'edition', 'candidate', 'round', 'user'], true)): ?><select id="<?= e($id) ?>" name="<?= e($col) ?>"><option value=""></option><?php foreach (admin_lookup($type) as $k => $n): ?><option value="<?= (int)$k ?>"<?= (string)$val === (string)$k ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select>
  <?php elseif ($type === 'datetime'): ?><input id="<?= e($id) ?>" type="datetime-local" name="<?= e($col) ?>" value="<?= $val ? e(gmdate('Y-m-d\TH:i', strtotime($val . ' UTC'))) : '' ?>">
  <?php elseif ($type === 'image'): ?><?php if ($val): ?><img class="thumb" src="<?= e(aurl('/' . $val)) ?>" alt=""><?php endif; ?><input id="<?= e($id) ?>" type="file" name="f_<?= e($col) ?>" accept="image/*">
  <?php elseif ($type === 'password'): ?><input id="<?= e($id) ?>" type="password" name="<?= e($col) ?>" autocomplete="new-password">
  <?php elseif ($type === 'number'): ?><input id="<?= e($id) ?>" type="number" step="<?= e($opts['step'] ?? '1') ?>" name="<?= e($col) ?>" value="<?= e($val) ?>">
  <?php else: ?><input id="<?= e($id) ?>" type="text" name="<?= e($col) ?>" value="<?= e($val) ?>" maxlength="300"><?php endif; ?>
<?php endif; ?></div>
<?php endforeach; ?>
<div class="fld wide"><button class="btn" type="submit">Enregistrer</button> <a class="btn ghost" href="<?= e(aurl('/admin/e/' . $name)) ?>">Annuler</a></div>
</form>
<?php if (($e['ai'] ?? '') === 'news' && !empty($row['id']) && Auth::can('ai')): ?>
<section class="card"><h2>Traduire avec l'IA</h2><p class="meta">Crée une traduction en brouillon « à relire », rattachée à cet article.</p>
<p><?php foreach (['en' => 'Anglais', 'pt' => 'Portugais', 'ar' => 'Arabe', 'fr' => 'Français'] as $l => $lab): if ($l === $row['lang']) { continue; } ?><button class="btn ghost sm" data-ai-translate="<?= (int)$row['id'] ?>" data-target="<?= $l ?>"><?= e($lab) ?></button> <?php endforeach; ?></p><p class="form-msg" id="ai-msg"></p></section>
<?php endif; ?>
<?php if (($e['ai'] ?? '') === 'campaign' && !empty($row['id'])): ?>
<section class="card"><h2>Envoi</h2><p>Statut : <b><?= e($row['status']) ?></b> · envoyés <?= (int)$row['sent'] ?>/<?= (int)$row['total'] ?> · ouvertures <?= (int)$row['opens'] ?> · clics <?= (int)$row['clicks'] ?></p>
<form method="post" class="inline-actions"><?= Csrf::field() ?>
<button class="btn ghost sm" formaction="<?= e(aurl('/admin/newsletter/test/' . (int)$row['id'])) ?>">Envoyer un test</button>
<button class="btn sm" formaction="<?= e(aurl('/admin/newsletter/send/' . (int)$row['id'])) ?>" onclick="return confirm('Envoyer cette campagne à tous les abonnés ciblés ?')">Envoyer maintenant</button>
<button class="btn ghost sm" formaction="<?= e(aurl('/admin/newsletter/schedule/' . (int)$row['id'])) ?>">Planifier (date ci-dessus)</button></form></section>
<?php endif; ?>
