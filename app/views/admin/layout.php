<?php
$u = Auth::user();
$fl = admin_flash();
$path = Router::path();
$items = [
  ['/admin', 'Tableau de bord', 'score_or_any', '◧'],
  ['/admin/setup', 'Configuration guidée', 'settings_basic', '★'],
  ['/admin/regie', 'Régie du direct', 'live', '●'],
  ['/admin/jury', 'Console jury', 'score', '✎'],
  ['/admin/competition', 'Compétition', 'competition_light', '⚑'],
  ['/admin/e/editions', 'Éditions', 'competition', ''],
  ['/admin/e/countries', 'Pays et ambassadeurs', ['network', 'own_country'], ''],
  ['/admin/e/candidates', 'Slameurs', ['network', 'own_country'], ''],
  ['/admin/e/participations', 'Résultats', 'network', ''],
  ['/admin/e/news', 'Actualités', 'content', ''],
  ['/admin/e/pages', 'Pages', 'content', ''],
  ['/admin/e/media', 'Médiathèque', 'content', ''],
  ['/admin/e/projects', 'Projets', 'content', ''],
  ['/admin/e/partners', 'Partenaires', 'content', ''],
  ['/admin/e/team', 'Équipe', 'team', ''],
  ['/admin/e/jobs', 'Offres de poste', 'team', ''],
  ['/admin/newsletter', 'Newsletter', 'comms', '✉'],
  ['/admin/ai', 'Atelier IA', 'ai', '✦'],
  ['/admin/inbox', 'Messages', 'moderate_light', ''],
  ['/admin/e/streams', 'Flux vidéo', 'live', ''],
  ['/admin/e/schedule_items', 'Programme', 'competition_light', ''],
  ['/admin/e/criteria', 'Critères de notation', 'competition', ''],
  ['/admin/e/jurors', 'Jurés', 'competition', ''],
  ['/admin/data', 'Données et sauvegardes', 'network', ''],
  ['/admin/e/users', 'Utilisateurs', 'users', ''],
  ['/admin/audit', 'Journal d\'audit', 'audit', ''],
  ['/admin/settings', 'Réglages', 'settings_basic', '⚙'],
  ['/admin/system', 'Système', 'settings_basic', ''],
];
$ok = function ($perm) { if ($perm === 'score_or_any') { return true; } foreach ((array)$perm as $p) { if (Auth::can($p)) { return true; } } return false; };
?>
<!doctype html>
<html lang="fr" data-theme="light">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title><?= e(View::$title ?: 'Administration') ?> — CASP</title>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>"><link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
<link rel="icon" href="<?= e(aurl('/favicon.ico')) ?>">
<script nonce="<?= e(NONCE) ?>">window.CASP={base:<?= json_encode(base_path()) ?>,csrf:<?= json_encode(Csrf::token()) ?>,lang:'fr',i:{}};</script>
</head>
<body class="adm">
<aside class="adm-side">
  <a class="adm-brand" href="<?= e(aurl('/admin')) ?>"><img src="<?= e(asset('img/logo-white-crop.png')) ?>" alt="CASP" width="110"></a>
  <nav><?php foreach ($items as $it): if (!$ok($it[2])) { continue; } $on = ($path === $it[0] || ($it[0] !== '/admin' && strpos($path, $it[0]) === 0)); ?><a href="<?= e(aurl($it[0])) ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= e($it[1]) ?></a><?php endforeach; ?></nav>
  <div class="adm-user"><b><?= e($u['name']) ?></b><small><?= e($u['role']) ?></small><a href="<?= e(aurl('/admin/security')) ?>">Sécurité du compte</a><a href="<?= e(url('/')) ?>" target="_blank">Voir le site ↗</a>
    <form method="post" action="<?= e(aurl('/admin/logout')) ?>"><?= Csrf::field() ?><button class="btn ghost sm" type="submit">Déconnexion</button></form></div>
</aside>
<main class="adm-main">
  <h1 class="adm-h1"><?= e(View::$title) ?></h1>
  <?php if ($fl): ?><div class="adm-flash <?= e($fl[0]) ?>" role="status"><?= e($fl[1]) ?></div><?php endif; ?>
  <?= $content ?>
</main>
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</body></html>
