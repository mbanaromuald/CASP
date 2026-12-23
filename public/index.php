<?php
/* CASP — point d'entrée unique */
define('ROOT', is_file(__DIR__ . '/../app/bootstrap.php') ? dirname(__DIR__) : __DIR__);
define('PUB', __DIR__);
require ROOT . '/app/bootstrap.php';
if (!is_file(ROOT . '/config/config.php')) { header('Location: ' . (rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\')) . '/install.php'); exit; }
require_once ROOT . '/app/cli/tasks.php';
foreach (['site', 'api', 'admin_core', 'admin_pages'] as $c) { require_once ROOT . '/app/controllers/' . $c . '.php'; }
require_once ROOT . '/app/routes.php';

define('NONCE', rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='));
$GLOBALS['FLASH'] = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('X-Frame-Options: SAMEORIGIN');
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
if ($https) { header('Strict-Transport-Security: max-age=31536000; includeSubDomains'); }
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-" . NONCE . "' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob: https:; media-src 'self' blob: https:; "
    . "font-src 'self'; connect-src 'self' https:; frame-src https://www.youtube-nocookie.com https://www.youtube.com https://www.facebook.com; worker-src 'self'; manifest-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");

$path = Router::path();
$isAsset = (bool)preg_match('#^/(api|admin|cache|assets|nl|health|cron)(/|$)#', $path) || preg_match('#\.(json|ics|xml|webmanifest)$#', $path);
if (!$isAsset && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    site_maintenance_guard();
    track_hit(preg_replace('#^/(en|pt|ar)(?=/|$)#', '', $path) ?: '/');
}

register_shutdown_function(function () {
    try {
        if (setting('pseudo_cron', '1') !== '1' || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') { return; }
        $last = setting('cron_last', '');
        if ($last && strtotime($last . ' UTC') > time() - 60) { return; }
        if (function_exists('fastcgi_finish_request')) { fastcgi_finish_request(); }
        Tasks::worker();
    } catch (Throwable $e) { }
});

Router::dispatch();
