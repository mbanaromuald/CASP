<?php
/* CASP — bootstrap. Chargé par public/index.php, install.php et les scripts CLI. */
define('CASP_VERSION', '1.3.2');
if (!defined('ROOT')) { define('ROOT', dirname(__DIR__)); }
if (!defined('PUB')) { define('PUB', is_dir(ROOT . '/public') ? ROOT . '/public' : ROOT); }
date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');

foreach (['helpers', 'db', 'auth', 'i18n', 'view', 'router', 'scoring', 'snapshot', 'ai', 'mailer', 'push', 'xlsx', 'importer', 'content'] as $f) {
    require_once __DIR__ . '/lib/' . $f . '.php';
}

$GLOBALS['CFG'] = is_file(ROOT . '/config/config.php') ? (require ROOT . '/config/config.php') : [];

function cfg($k, $d = null)
{
    return isset($GLOBALS['CFG'][$k]) ? $GLOBALS['CFG'][$k] : $d;
}

function log_error($msg)
{
    $dir = ROOT . '/storage/logs';
    if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
    @file_put_contents($dir . '/app.log', '[' . gmdate('Y-m-d H:i:s') . '] ' . $msg . "\n", FILE_APPEND);
}

set_error_handler(function ($no, $str, $file, $line) {
    if (!(error_reporting() & $no)) { return false; }
    log_error("PHP[$no] $str @ " . basename($file) . ":$line");
    return true;
});
set_exception_handler(function ($ex) {
    log_error('EXC ' . get_class($ex) . ': ' . $ex->getMessage() . ' @ ' . basename($ex->getFile()) . ':' . $ex->getLine());
    if (PHP_SAPI === 'cli') { fwrite(STDERR, $ex->getMessage() . "\n"); exit(1); }
    if (!headers_sent()) { http_response_code(500); }
    $wantsJson = strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false;
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => ['code' => 'server_error', 'message' => cfg('debug') ? $ex->getMessage() : 'Erreur serveur']]);
    } else {
        echo '<!doctype html><meta charset="utf-8"><title>Erreur</title><body style="font-family:sans-serif;background:#0d0d0d;color:#f5f2ed;padding:3rem"><h1>Une erreur est survenue</h1><p>Réessayez dans un instant.</p>';
        if (cfg('debug')) { echo '<pre>' . htmlspecialchars($ex->getMessage()) . '</pre>'; }
    }
    exit;
});

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('casp_s');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    @session_start();
}
