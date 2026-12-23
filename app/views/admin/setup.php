<?php $badge = function ($ok) { return '<b class="pill ' . ($ok ? 'ok' : 'todo') . '">' . ($ok ? '✓ configuré' : 'à configurer') . '</b>'; }; ?>
<?php if (!$done): ?><p class="adm-note"><b>Bienvenue !</b> L'installation est terminée : le site fonctionne déjà. Les réglages ci-dessous sont facultatifs et peuvent être faits dans l'ordre que vous voulez, ou plus tard. Chaque bloc s'enregistre séparément et se teste en un clic.</p><?php endif; ?>
<ol class="steps-list"><?php foreach ($status as $s): ?><li><a href="#sec-<?= e($s[0]) ?>"><?= e($s[1]) ?></a> <?= $badge($s[2]) ?></li><?php endforeach; ?></ol>

<section class="card" id="sec-ai"><h2>1. Intelligence artificielle <?= $badge($hasKey) ?></h2>
<p class="meta">Active l'assistant du site, la traduction, la rédaction d'actualités et de newsletters, la modération et les rapports. Créez une clé sur <b>console.anthropic.com</b> (menu « API keys ») et fixez-y une limite de dépense mensuelle.</p>
<form class="adm-form" method="post" action="<?= e(aurl('/admin/setup/ai')) ?>"><?= Csrf::field() ?>
<div class="fld wide"><label for="ai_key">Clé API Anthropic</label><input id="ai_key" type="password" name="ai_key" autocomplete="off" placeholder="<?= $hasKey ? '•••••••• enregistrée — saisir une nouvelle clé pour la remplacer' : 'sk-ant-…' ?>"><?php if ($hasKey): ?><label class="chk"><input type="checkbox" name="ai_key_clear" value="1"> Supprimer la clé enregistrée</label><?php endif; ?></div>
<div class="fld"><label for="ai_model_fast">Modèle rapide (assistant, modération)</label><input id="ai_model_fast" name="ai_model_fast" value="<?= e(setting('ai_model_fast', 'claude-haiku-5-5')) ?>"></div>
<div class="fld"><label for="ai_model_quality">Modèle de qualité (rédaction, traduction)</label><input id="ai_model_quality" name="ai_model_quality" value="<?= e(setting('ai_model_quality', 'claude-sonnet-5-5')) ?>"></div>
<div class="fld"><label for="ai_budget_day">Plafond quotidien (jetons)</label><input id="ai_budget_day" name="ai_budget_day" value="<?= e(setting('ai_budget_day', '400000')) ?>"></div>
<div class="fld"><label for="ai_budget_month">Plafond mensuel (jetons)</label><input id="ai_budget_month" name="ai_budget_month" value="<?= e(setting('ai_budget_month', '8000000')) ?>"></div>
<div class="fld"><label class="chk"><input type="checkbox" name="ai_enabled" value="1"<?= setting('ai_enabled', '1') === '1' ? ' checked' : '' ?>> IA activée</label><label class="chk"><input type="checkbox" name="mod_ai" value="1"<?= setting('mod_ai', '1') === '1' ? ' checked' : '' ?>> Modération du chat assistée par l'IA</label></div>
<div class="fld wide inline-actions"><button class="btn sm" type="submit">Enregistrer</button><button class="btn ghost sm" type="button" data-savetest="ai">Enregistrer et tester la connexion</button><span class="form-msg" role="status"></span></div></form></section>

<section class="card" id="sec-mail"><h2>2. Newsletter et e-mails <?= $badge(setting('smtp_host') && setting('mail_from')) ?></h2>
<p class="meta">Adresse et serveur d'envoi utilisés pour la confirmation d'inscription et les newsletters. Les informations SMTP sont dans l'espace « Comptes e-mail » de votre hébergeur (ou chez votre service d'envoi). Mot de passe stocké chiffré.</p>
<form class="adm-form" method="post" action="<?= e(aurl('/admin/setup/mail')) ?>"><?= Csrf::field() ?>
<div class="fld"><label for="mail_from_name">Nom de l'expéditeur</label><input id="mail_from_name" name="mail_from_name" value="<?= e(setting('mail_from_name', 'CASP')) ?>"></div>
<div class="fld"><label for="mail_from">Adresse d'expédition</label><input id="mail_from" type="email" name="mail_from" value="<?= e(setting('mail_from', '')) ?>" placeholder="newsletter@votre-domaine.org"></div>
<div class="fld"><label for="mail_reply_to">Adresse de réponse (facultatif)</label><input id="mail_reply_to" type="email" name="mail_reply_to" value="<?= e(setting('mail_reply_to', '')) ?>"></div>
<div class="fld"><label for="mail_batch">Envois par minute (selon la limite de l'hébergeur)</label><input id="mail_batch" name="mail_batch" value="<?= e(setting('mail_batch', '60')) ?>"></div>
<div class="fld"><label for="smtp_host">Serveur SMTP</label><input id="smtp_host" name="smtp_host" value="<?= e(setting('smtp_host', '')) ?>" placeholder="mail.votre-domaine.org"></div>
<div class="fld"><label for="smtp_port">Port</label><input id="smtp_port" name="smtp_port" value="<?= e(setting('smtp_port', '587')) ?>"></div>
<div class="fld"><label for="smtp_secure">Sécurité</label><select id="smtp_secure" name="smtp_secure"><?php foreach (['tls' => 'STARTTLS (587)', 'ssl' => 'SSL (465)', 'none' => 'Aucune'] as $k => $v): ?><option value="<?= $k ?>"<?= setting('smtp_secure', 'tls') === $k ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
<div class="fld"><label for="smtp_user">Identifiant SMTP</label><input id="smtp_user" name="smtp_user" value="<?= e(setting('smtp_user', '')) ?>" autocomplete="off"></div>
<div class="fld"><label for="smtp_pass">Mot de passe SMTP</label><input id="smtp_pass" type="password" name="smtp_pass" autocomplete="new-password" placeholder="<?= $hasSmtp ? '•••••••• enregistré' : '' ?>"></div>
<div class="fld wide"><label for="newsletter_footer">Texte ajouté en bas de chaque newsletter (adresse postale, mentions…)</label><textarea id="newsletter_footer" name="newsletter_footer" rows="3"><?= e(setting('newsletter_footer', '')) ?></textarea></div>
<div class="fld wide inline-actions"><button class="btn sm" type="submit">Enregistrer</button><button class="btn ghost sm" type="button" data-savetest="mail">Enregistrer et m'envoyer un e-mail de test</button><span class="form-msg" role="status"></span></div></form>
<p class="meta">Sans serveur SMTP, la fonction d'envoi de l'hébergeur est utilisée (déconseillé pour les envois groupés). Ajoutez aussi les enregistrements SPF, DKIM et DMARC de votre domaine pour éviter les spams. Créez ensuite vos campagnes dans <a href="<?= e(aurl('/admin/newsletter')) ?>">Newsletter</a>.</p></section>

<section class="card" id="sec-push"><h2>3. Notifications push <?= $badge($vapid !== '') ?></h2>
<p class="meta">Les clés techniques sont générées automatiquement. Les visiteurs activent les notifications depuis le menu du site (HTTPS obligatoire).</p>
<form method="post" action="<?= e(aurl('/admin/setup/push')) ?>" class="inline-actions"><?= Csrf::field() ?>
<?php if ($vapid === ''): ?><button class="btn sm" type="submit">Générer les clés</button><?php else: ?><button class="btn ghost sm" type="submit" onclick="return confirm('Régénérer les clés déconnecte tous les abonnés existants. Continuer ?')">Régénérer (déconseillé)</button><?php endif; ?>
<button class="btn ghost sm" type="button" data-test="push">Envoyer une notification de test</button></form><p class="form-msg" id="test-msg" role="status"></p></section>

<section class="card" id="sec-cron"><h2>4. Tâches planifiées <?= $badge(($cron_last && strtotime($cron_last . ' UTC') > time() - 600) || setting('pseudo_cron', '1') === '1') ?></h2>
<p class="meta">Elles envoient les newsletters par lots, les notifications, les sauvegardes et le nettoyage. <b>Rien à faire pour démarrer</b> : le mode intégré (déclenché par les visites) est activé. Pour plus de précision, créez une tâche cron chaque minute dans cPanel.</p>
<form method="post" action="<?= e(aurl('/admin/setup/cron')) ?>"><?= Csrf::field() ?><label class="chk"><input type="checkbox" name="pseudo_cron" value="1"<?= setting('pseudo_cron', '1') === '1' ? ' checked' : '' ?>> Mode intégré (pseudo-cron)</label><button class="btn sm" type="submit">Enregistrer</button></form>
<p class="meta">Dernière exécution : <?= $cron_last ? e($cron_last) . ' UTC' : 'jamais' ?></p>
<pre class="out">* * * * *   <?= e($php) ?> <?= e(ROOT) ?>/app/cli/worker.php
0 3 * * *   <?= e($php) ?> <?= e(ROOT) ?>/app/cli/backup.php
30 3 * * *  <?= e($php) ?> <?= e(ROOT) ?>/app/cli/cron.php housekeeping</pre>
<p class="meta">Si votre hébergeur n'a pas de cron : appelez chaque minute <code><?= e(site_url()) ?>/cron/tick?key=<?= e($cron_key) ?></code> depuis un service de surveillance gratuit.</p></section>

<section class="card" id="sec-identity"><h2>5. Identité et contacts <?= $badge(setting('contact_email') && setting('site_name')) ?></h2>
<form class="adm-form" method="post" action="<?= e(aurl('/admin/setup/identity')) ?>"><?= Csrf::field() ?>
<?php foreach (['site_name' => 'Nom du site', 'contact_email' => 'E-mail de contact', 'contact_phone' => 'Téléphone', 'contact_address' => 'Adresse', 'social_facebook' => 'Lien Facebook', 'social_youtube' => 'Lien YouTube', 'stat_members' => 'Pays membres (chiffre clé)', 'stat_entries' => 'Entrées cumulées (chiffre clé)'] as $k => $lab): ?>
<div class="fld"><label for="<?= $k ?>"><?= e($lab) ?></label><input id="<?= $k ?>" name="<?= $k ?>" value="<?= e(setting($k, '')) ?>"></div><?php endforeach; ?>
<div class="fld wide"><button class="btn sm" type="submit">Enregistrer</button></div></form></section>

<section class="card"><h2>6. Aller plus loin</h2><ul>
<li><a href="<?= e(aurl('/admin/data')) ?>">Importer votre fichier Excel</a> (pays, ambassadeurs, candidats, résultats)</li>
<li><a href="<?= e(aurl('/admin/e/streams')) ?>">Ajouter le flux vidéo YouTube</a> · <a href="<?= e(aurl('/admin/e/editions')) ?>">Créer la prochaine édition</a> · <a href="<?= e(aurl('/admin/e/users')) ?>">Inviter l'équipe (jurés, régie, communication)</a></li>
<li><a href="<?= e(aurl('/admin/security')) ?>">Activer la double authentification</a> · <a href="<?= e(aurl('/admin/system')) ?>">Autodiagnostic du système</a></li></ul>
<?php if (!$done): ?><form method="post" action="<?= e(aurl('/admin/setup/done')) ?>"><?= Csrf::field() ?><button class="btn" type="submit">Terminer la configuration</button></form><?php endif; ?></section>
