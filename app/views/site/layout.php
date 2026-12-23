<?php
$L = $GLOBALS['LANG'];
$title = View::$title ? View::$title . ' — CASP' : t('site.title');
$desc = View::$desc ?: t('site.desc');
$cursorOn = setting('cursor_enabled', '1') === '1';
$path = Router::path();
$bare = preg_replace('#^/(en|pt|ar)(?=/|$)#', '', $path) ?: '/';
$nav = [['/direct', 'nav.live'], ['/classements', 'nav.standings'], ['/actualites', 'nav.news'], ['/editions', 'nav.editions'], ['/pays', 'nav.countries'], ['/a-propos', 'nav.about']];
$more = [['/palmares', 'nav.hall'], ['/format', 'nav.format'], ['/tableau', 'nav.bracket'], ['/programme', 'nav.schedule'], ['/projets', 'nav.projects'], ['/partenaires', 'nav.partners'], ['/equipe', 'nav.team'], ['/pronostics', 'nav.predict'], ['/mediatheque', 'nav.media'], ['/recrutement', 'nav.join'], ['/candidature', 'nav.apply'], ['/contact', 'nav.contact']];
$active = function ($p) use ($bare) { return ($bare === $p || strpos($bare, $p . '/') === 0) ? ' aria-current="page"' : ''; };
?>
<!doctype html>
<html lang="<?= e($L) ?>" dir="<?= lang_is_rtl() ? 'rtl' : 'ltr' ?>" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="theme-color" content="#0d0d0d">
<link rel="manifest" href="<?= e(aurl('/manifest.webmanifest')) ?>">
<link rel="icon" href="<?= e(aurl('/favicon.ico')) ?>" sizes="any">
<link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
<meta property="og:title" content="<?= e($title) ?>"><meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:image" content="<?= e(View::$og ?: site_url() . '/assets/img/og-share.png') ?>"><meta property="og:type" content="website"><meta name="twitter:card" content="summary_large_image">
<link rel="canonical" href="<?= e(site_url() . ($bare === '/' ? '' : $bare)) ?>">
<?php foreach (['fr', 'en', 'pt', 'ar'] as $hl): ?><link rel="alternate" hreflang="<?= $hl ?>" href="<?= e(site_url() . ($hl === 'fr' ? '' : '/' . $hl) . ($bare === '/' ? '' : $bare)) ?>"><?php endforeach; ?>

<link rel="preload" href="<?= e(asset('fonts/Anton.woff')) ?>" as="font" type="font/woff" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script nonce="<?= e(NONCE) ?>">
(function(){try{var d=document.documentElement,t=localStorage.getItem('casp_theme')||'<?= e(setting('theme_default', 'dark')) ?>';d.setAttribute('data-theme',t);
var ds=localStorage.getItem('casp_ds');if(ds==='1'||(ds===null&&(navigator.connection&&(navigator.connection.saveData||/2g/.test(navigator.connection.effectiveType||''))))){d.setAttribute('data-saver','1');}
if(localStorage.getItem('casp_motion')==='0'){d.setAttribute('data-motion','off');}
if(sessionStorage.getItem('casp_loaded')==='1'){d.setAttribute('data-loaded','1');}}catch(e){}})();
window.CASP={base:<?= json_encode(base_path()) ?>,lang:<?= json_encode($L) ?>,csrf:<?= json_encode(Csrf::token()) ?>,vapid:<?= json_encode(Push::public_key()) ?>,cursor:<?= $cursorOn ? 'true' : 'false' ?>,bot:<?= (Ai::chat_on() ? 'true' : 'false') ?>,
i:<?= json_encode(['live' => t('live.label'), 'offline' => t('js.offline'), 'updated' => t('js.updated'), 'soundOn' => t('js.sound_on'), 'soundOff' => t('js.sound_off'), 'install' => t('js.install'), 'newv' => t('js.new_version'), 'botHello' => t('bot.hello'), 'botErr' => t('bot.error'), 'botWait' => t('bot.wait'), 'send' => t('bot.send'), 'sent' => t('js.sent'), 'err' => t('js.error'), 'now' => t('live.now'), 'next' => t('live.next'), 'last' => t('live.last'), 'rank' => t('live.rank'), 'idle' => t('live.idle'), 'pushOn' => t('js.push_on'), 'pushDenied' => t('js.push_denied'), 'pushOff' => t('js.push_off'), 'sources' => t('bot.sources'), 'read' => t('js.read'), 'watch' => t('js.watch'), 'listen' => t('js.listen'), 'slam' => t('js.slam'), 'chatPh' => t('live.chat_ph'), 'reload' => t('js.reload'), 'termsNeeded' => t('bot.terms_needed')], JSON_UNESCAPED_UNICODE) ?>};
</script>
</head>
<body class="<?= e(View::$bodyClass) ?>">
<div class="loader" id="loader" aria-hidden="true">
  <div class="loader-in">
    <div class="loader-logo"><img class="logo-dark" src="<?= e(asset('img/logo-2019-white.png')) ?>" alt="" width="1000" height="709"><img class="logo-light" src="<?= e(asset('img/logo-2019-black.png')) ?>" alt="" width="1000" height="709"></div>
    <i class="loader-bar"><b id="loader-bar"></b></i>
    <p class="loader-txt"><?= e(t('loader.text')) ?><span>.</span><span>.</span><span>.</span></p>
  </div>
</div>
<a class="skip" href="#main"><?= e(t('a11y.skip')) ?></a>
<header class="top" id="top">
  <a class="brand" href="<?= e(url('/')) ?>" aria-label="CASP">
    <img class="logo-dark" src="<?= e(asset('img/logo-2019-white.png')) ?>" alt="Coupe d'Afrique de Slam Poésie" width="120" height="85">
    <img class="logo-light" src="<?= e(asset('img/logo-2019-black.png')) ?>" alt="" width="120" height="85" aria-hidden="true">
  </a>
  <nav class="nav" aria-label="<?= e(t('a11y.nav')) ?>">
    <?php foreach ($nav as $n): ?><a href="<?= e(url($n[0])) ?>"<?= $active($n[0]) ?>><?= e(t($n[1])) ?></a><?php endforeach; ?>
  </nav>
  <div class="tools">
    <a class="livepill" id="livepill" href="<?= e(url('/direct')) ?>" hidden><i></i><?= e(t('live.label')) ?></a>
    <button class="tbtn" id="btn-search" aria-label="<?= e(t('search.open')) ?>" type="button">⌕</button>
    <button class="tbtn" id="btn-theme" aria-label="<?= e(t('a11y.theme')) ?>" type="button">◐</button>
    <button class="tbtn" id="btn-sound" aria-pressed="false" aria-label="<?= e(t('js.sound_on')) ?>" type="button">♪</button>
    <button class="tbtn menu" id="btn-menu" aria-expanded="false" aria-controls="menu" type="button"><?= e(t('nav.menu')) ?></button>
  </div>
</header>
<div class="menu-panel" id="menu" hidden>
  <div class="menu-in">
    <?php foreach (array_merge($nav, $more) as $n): ?><a href="<?= e(url($n[0])) ?>"><?= e(t($n[1])) ?></a><?php endforeach; ?>
    <div class="langs"><?php foreach (supported_langs() as $l): ?><a href="<?= e(url($bare, $l)) ?>" hreflang="<?= $l ?>"<?= $l === $L ? ' aria-current="true"' : '' ?>><?= strtoupper($l) ?></a><?php endforeach; ?></div>
    <label class="switch"><input type="checkbox" id="opt-saver"> <?= e(t('opt.saver')) ?></label>
    <label class="switch"><input type="checkbox" id="opt-motion"> <?= e(t('opt.reduce')) ?></label>
    <button class="btn ghost" id="btn-push" type="button" hidden><?= e(t('push.enable')) ?></button>
    <button class="btn ghost" id="btn-install" type="button" hidden><?= e(t('js.install')) ?></button>
  </div>
</div>
<div class="search-panel" id="search" hidden role="dialog" aria-label="<?= e(t('search.open')) ?>">
  <form action="<?= e(url('/recherche')) ?>" method="get"><input type="search" name="q" id="search-q" placeholder="<?= e(t('search.ph')) ?>" autocomplete="off" aria-label="<?= e(t('search.ph')) ?>"><button class="btn" type="submit"><?= e(t('search.go')) ?></button></form>
  <ul id="search-res"></ul>
</div>
<div class="ticker" id="ticker" hidden aria-live="polite"></div>
<main id="main"><?= $content ?></main>
<footer class="foot">
  <div class="foot-grid">
    <div>
      <img class="logo-dark" src="<?= e(asset('img/logo-white-crop.png')) ?>" alt="CASP" width="160" height="122" loading="lazy">
      <img class="logo-light" src="<?= e(asset('img/logo-black-crop.png')) ?>" alt="" width="160" height="113" loading="lazy" aria-hidden="true">
      <p><?= e(t('foot.tag')) ?></p>
    </div>
    <div>
      <h2><?= e(t('foot.newsletter')) ?></h2>
      <form class="nl" id="nl-form" action="<?= e(aurl('/api/v1/newsletter/subscribe')) ?>" method="post">
        <?= Csrf::field() ?>
        <label class="sr" for="nl-email"><?= e(t('nl.email')) ?></label>
        <input id="nl-email" type="email" name="email" required placeholder="<?= e(t('nl.email')) ?>" autocomplete="email">
        <select name="lang" aria-label="<?= e(t('nl.lang')) ?>"><?php foreach (['fr' => 'Français', 'en' => 'English', 'pt' => 'Português', 'ar' => 'العربية'] as $k => $v): ?><option value="<?= $k ?>"<?= $k === $L ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
        <button class="btn" type="submit"><?= e(t('nl.go')) ?></button>
        <p class="nl-msg" id="nl-msg" role="status"></p>
      </form>
    </div>
    <div>
      <h2><?= e(t('foot.contact')) ?></h2>
      <p><?= e(setting('contact_address', '')) ?><br><a href="tel:<?= e(preg_replace('/\s+/', '', setting('contact_phone', ''))) ?>"><?= e(setting('contact_phone', '')) ?></a><br><a href="mailto:<?= e(setting('contact_email', '')) ?>"><?= e(setting('contact_email', '')) ?></a></p>
      <p><a href="<?= e(setting('social_facebook', '#')) ?>" rel="noopener" target="_blank">Facebook</a> · <a href="<?= e(setting('social_youtube', '#')) ?>" rel="noopener" target="_blank">YouTube</a></p>
    </div>
  </div>
  <p class="legal">© <?= gmdate('Y') ?> CASP · <a href="<?= e(url('/legal/mentions-legales')) ?>"><?= e(t('foot.legal')) ?></a> · <a href="<?= e(url('/legal/confidentialite')) ?>"><?= e(t('foot.privacy')) ?></a> · <a href="<?= e(url('/legal/cookies')) ?>">Cookies</a> · <a href="<?= e(url('/legal/conditions')) ?>"><?= e(t('foot.terms')) ?></a> · <button type="button" class="linkish" data-consent-open><?= e(t('consent.manage')) ?></button></p>
</footer>
<div class="toast" id="toast" role="status" aria-live="polite" hidden></div>
<dialog class="consent" id="consent" aria-labelledby="consent-t" aria-describedby="consent-d">
  <form method="dialog">
    <h2 id="consent-t"><?= e(t('consent.title')) ?></h2>
    <p id="consent-d"><?= e(t('consent.text')) ?></p>
    <label class="consent-opt"><input type="checkbox" checked disabled> <span><?= e(t('consent.necessary')) ?> <small><?= e(t('consent.always')) ?></small></span></label>
    <label class="consent-opt"><input type="checkbox" id="consent-prefs"> <span><?= e(t('consent.prefs')) ?></span></label>
    <label class="consent-opt"><input type="checkbox" id="consent-terms"> <span><?= e(t('consent.terms')) ?></span></label>
    <p class="consent-links"><a href="<?= e(url('/legal/cookies')) ?>"><?= e(t('consent.policy')) ?></a> · <a href="<?= e(url('/legal/conditions')) ?>"><?= e(t('consent.cgu')) ?></a> · <a href="<?= e(url('/legal/confidentialite')) ?>"><?= e(t('consent.privacy')) ?></a></p>
    <div class="consent-btns"><button class="btn" type="button" data-consent="all"><?= e(t('consent.accept')) ?></button><button class="btn ghost" type="button" data-consent="none"><?= e(t('consent.refuse')) ?></button><button class="btn ghost" type="button" data-consent="save"><?= e(t('consent.save')) ?></button></div>
  </form>
</dialog>
<?php if (Ai::chat_on()): ?>
<button class="bot-fab" id="bot-fab" type="button" aria-expanded="false" aria-controls="bot"><span>CASP</span> <?= e(t('bot.title')) ?></button>
<section class="bot" id="bot" hidden aria-label="<?= e(t('bot.title')) ?>">
  <header><strong><?= e(t('bot.title')) ?></strong><small><?= e(t('bot.ai_label')) ?></small><button type="button" id="bot-x" aria-label="<?= e(t('js.close')) ?>">×</button></header>
  <div class="bot-log" id="bot-log" aria-live="polite"></div>
  <form id="bot-form"><input id="bot-q" maxlength="500" autocomplete="off" placeholder="<?= e(t('bot.ph')) ?>" aria-label="<?= e(t('bot.ph')) ?>"><button class="btn" type="submit"><?= e(t('bot.send')) ?></button></form>
</section>
<?php endif; ?>
<?php if ($cursorOn): ?><canvas id="ink" aria-hidden="true"></canvas><div id="pen" aria-hidden="true"><svg viewBox="0 0 40 64" width="30" height="48"><path d="M20 2 C26 12 30 26 26 40 L21 62 L19 62 L14 40 C10 26 14 12 20 2Z" fill="currentColor"/><path d="M20 8 L20 58" stroke="var(--cursor-bg)" stroke-width="1.2"/><path d="M14 20 L20 26 M26 20 L20 26 M13 30 L20 36 M27 30 L20 36" stroke="var(--cursor-bg)" stroke-width="1"/></svg><span id="pen-label"></span></div><?php endif; ?>
<script type="module" src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
