<!doctype html><html lang="fr" data-theme="dark"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Connexion — CASP</title>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>"><link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>"></head>
<body class="login"><form class="login-box" method="post" autocomplete="on">
<img src="<?= e(asset('img/logo-white-crop.png')) ?>" alt="Coupe d'Afrique de Slam Poésie" width="240"><?= Csrf::field() ?>
<?php if ($err): ?><p class="adm-flash err" role="alert"><?= e($err) ?></p><?php endif; ?>
<label for="em">E-mail</label><input id="em" type="email" name="email" value="<?= e($email) ?>" required autocomplete="username">
<label for="pw">Mot de passe</label><input id="pw" type="password" name="password" required autocomplete="current-password">
<?php if ($needTotp): ?><label for="tp">Code à 6 chiffres</label><input id="tp" name="totp" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus><?php endif; ?>
<button class="btn" type="submit">Se connecter</button></form></body></html>
