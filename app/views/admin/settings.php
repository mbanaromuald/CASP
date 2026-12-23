<form class="adm-form" method="post" id="settings-form"><?= Csrf::field() ?>
<?php foreach ($groups as $g => $fields): ?><fieldset><legend><?= e($g) ?></legend>
<?php foreach ($fields as $f): $k = $f[0]; $v = setting($k, ''); ?>
<div class="fld<?= $f[1] === 'textarea' ? ' wide' : '' ?>">
<?php if ($f[1] === 'check'): ?><label class="chk"><input type="checkbox" name="<?= e($k) ?>" value="1"<?= $v === '1' ? ' checked' : '' ?>> <?= e($f[2]) ?></label>
<?php elseif ($f[1] === 'secret'): $has = setting($k . '_enc', '') !== ''; ?><label for="s_<?= e($k) ?>"><?= e($f[2]) ?></label><input id="s_<?= e($k) ?>" type="password" name="<?= e($k) ?>" autocomplete="new-password" placeholder="<?= $has ? '•••••••• (enregistrée — saisir pour remplacer)' : 'Non renseignée' ?>">
<?php elseif ($f[1] === 'select'): ?><label for="s_<?= e($k) ?>"><?= e($f[2]) ?></label><select id="s_<?= e($k) ?>" name="<?= e($k) ?>"><?php foreach ($f[3] as $ov => $o): $ov = is_int($ov) ? $o : $ov; ?><option value="<?= e($ov) ?>"<?= $v === $ov ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select>
<?php elseif ($f[1] === 'textarea'): ?><label for="s_<?= e($k) ?>"><?= e($f[2]) ?></label><textarea id="s_<?= e($k) ?>" name="<?= e($k) ?>" rows="4"><?= e($v) ?></textarea>
<?php else: ?><label for="s_<?= e($k) ?>"><?= e($f[2]) ?></label><input id="s_<?= e($k) ?>" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endif; ?></div>
<?php endforeach; ?></fieldset>
<?php endforeach; ?>
<fieldset><legend>Notifications push (VAPID)</legend><p><?= $vapid ? 'Clés générées. Clé publique : <code>' . e(mb_substr($vapid, 0, 24)) . '…</code>' : 'Aucune clé générée.' ?></p><label class="chk"><input type="checkbox" name="gen_vapid" value="1"> <?= $vapid ? 'Régénérer (déconnecte tous les abonnés existants !)' : 'Générer les clés maintenant' ?></label></fieldset>
<p><button class="btn" type="submit">Enregistrer</button></p></form>
<section class="card"><h2>Tests</h2><p class="inline-actions"><button class="btn ghost sm" data-test="ai">Tester l'API Anthropic</button><button class="btn ghost sm" data-test="chat">Tester l'API de l'assistant</button><button class="btn ghost sm" data-test="mail">Envoyer un e-mail de test</button><button class="btn ghost sm" data-test="push">Envoyer une notification de test</button></p><p class="form-msg" id="test-msg" role="status"></p><p class="meta">Enregistrez les réglages avant de tester.</p></section>
