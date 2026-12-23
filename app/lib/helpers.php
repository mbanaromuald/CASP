<?php
function e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path()
{
    static $b = null;
    if ($b === null) {
        $cfgBase = cfg('base_path');
        if ($cfgBase !== null) { $b = rtrim($cfgBase, '/'); return $b; }
        $d = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $b = ($d === '/' || $d === '.') ? '' : rtrim($d, '/');
    }
    return $b;
}

function site_url()
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_path();
}

function url($path = '/', $lang = null)
{
    $lang = $lang ?: ($GLOBALS['LANG'] ?? 'fr');
    $pre = ($lang !== 'fr') ? '/' . $lang : '';
    if ($path === '' || $path[0] !== '/') { $path = '/' . $path; }
    return base_path() . $pre . ($path === '/' && $pre !== '' ? '' : $path);
}

function aurl($path)
{ // URL absolue de l'application, sans préfixe de langue
    return base_path() . $path;
}

function asset($p)
{
    return base_path() . '/assets/' . $p . '?v=' . CASP_VERSION;
}

function redirect($to, $code = 302)
{
    header('Location: ' . $to, true, $code);
    exit;
}

function json_out($data, $status = 200, $headers = [])
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    foreach ($headers as $h) { header($h); }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_err($code, $msg, $status = 400)
{
    json_out(['error' => ['code' => $code, 'message' => $msg]], $status);
}

function now()
{
    return gmdate('Y-m-d H:i:s');
}

function slugify($s)
{
    $s = mb_strtolower(trim((string)$s));
    $s = strtr($s, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'õ' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u', 'ç' => 'c', 'ñ' => 'n', 'œ' => 'oe', 'æ' => 'ae', 'ß' => 'ss']);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim($s, '-') ?: 'item';
}

function client_ip()
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function ip_hash()
{
    return hash('sha256', client_ip() . '|' . cfg('app_key', 'k') . '|' . gmdate('Y-m'));
}

function device_hash()
{
    $d = $_COOKIE['casp_dev'] ?? '';
    if (!preg_match('/^[a-f0-9]{32}$/', $d)) {
        $d = bin2hex(random_bytes(16));
        if (!headers_sent()) { setcookie('casp_dev', $d, ['expires' => time() + 86400 * 365, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true]); }
    }
    return hash('sha256', $d . '|' . client_ip());
}

function body_json()
{
    static $j = null;
    if ($j === null) {
        $raw = file_get_contents('php://input');
        $j = json_decode($raw ?: 'null', true);
        if (!is_array($j)) { $j = []; }
    }
    return $j;
}

function input($k, $d = null)
{
    if (isset($_POST[$k])) { return $_POST[$k]; }
    if (isset($_GET[$k])) { return $_GET[$k]; }
    $j = body_json();
    return isset($j[$k]) ? $j[$k] : $d;
}

function setting($k, $d = null)
{
    if (!isset($GLOBALS['SETTINGS_CACHE'])) {
        $GLOBALS['SETTINGS_CACHE'] = [];
        try { foreach (DB::all('SELECT k, v FROM settings') as $r) { $GLOBALS['SETTINGS_CACHE'][$r['k']] = $r['v']; } } catch (Throwable $e) { $GLOBALS['SETTINGS_CACHE'] = []; }
    }
    $c = $GLOBALS['SETTINGS_CACHE'];
    return array_key_exists($k, $c) && $c[$k] !== null && $c[$k] !== '' ? $c[$k] : $d;
}

function set_setting($k, $v)
{
    if (DB::val('SELECT COUNT(*) FROM settings WHERE k=?', [$k])) { DB::exec('UPDATE settings SET v=? WHERE k=?', [$v, $k]); }
    else { DB::exec('INSERT INTO settings (k, v) VALUES (?, ?)', [$k, $v]); }
    if (isset($GLOBALS['SETTINGS_CACHE'])) { $GLOBALS['SETTINGS_CACHE'][$k] = $v; }
}

function audit($action, $entity, $id = null, $detail = null)
{
    try {
        DB::exec('INSERT INTO audit_log (user_id, action, entity, entity_id, detail, ip_hash, created_at) VALUES (?,?,?,?,?,?,?)',
            [Auth::id(), $action, $entity, $id === null ? null : (string)$id, is_array($detail) ? json_encode($detail, JSON_UNESCAPED_UNICODE) : $detail, ip_hash(), now()]);
    } catch (Throwable $e) { /* jamais bloquant */ }
}

function sanitize_html($html)
{
    $allowed = '<p><br><strong><b><em><i><u><ul><ol><li><h2><h3><h4><blockquote><a><img><figure><figcaption><hr><span><table><thead><tbody><tr><td><th><iframe>';
    $html = preg_replace('#<(script|style|object|embed)[^>]*>.*?</\1>#is', '', (string)$html);
    $html = strip_tags($html, $allowed);
    $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
    $html = preg_replace('/(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', '$1=$2#$2', $html);
    $html = preg_replace_callback('#<iframe[^>]*src=(["\'])([^"\']+)\1[^>]*></iframe>#i', function ($m) {
        return preg_match('#^https://(www\.)?(youtube-nocookie\.com|youtube\.com)/embed/#', $m[2]) ? '<iframe src="' . e($m[2]) . '" loading="lazy" allowfullscreen></iframe>' : '';
    }, $html);
    return $html;
}

function fmt_date($dt, $withTime = false)
{
    if (!$dt) { return ''; }
    $ts = strtotime($dt . ' UTC');
    if (!$ts) { return e($dt); }
    $lang = $GLOBALS['LANG'] ?? 'fr';
    $m = $lang === 'fr'
        ? ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.']
        : ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    $s = (int)gmdate('j', $ts) . ' ' . $m[(int)gmdate('n', $ts) - 1] . ' ' . gmdate('Y', $ts);
    if ($withTime) { $s .= ' · ' . gmdate('H:i', $ts) . ' UTC'; }
    return $s;
}

function flag($iso)
{ // émoji drapeau depuis un code ISO-2 (renvoie '' pour les codes non standard)
    $iso = strtoupper((string)$iso);
    if (!preg_match('/^[A-Z]{2}$/', $iso)) { return ''; }
    $out = '';
    foreach (str_split($iso) as $ch) { $out .= mb_chr(0x1F1E6 + ord($ch) - 65, 'UTF-8'); }
    return $out;
}

function upload_image($field, $subdir = 'uploads')
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) { return null; }
    $f = $_FILES[$field];
    if ($f['size'] > 8 * 1024 * 1024) { return null; }
    $info = @getimagesize($f['tmp_name']);
    $map = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    if (!$info || !isset($map[$info[2]])) { return null; }
    $dir = PUB . '/' . $subdir . '/' . gmdate('Y-m');
    if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
    $name = bin2hex(random_bytes(8)) . '.' . $map[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) { return null; }
    return $subdir . '/' . gmdate('Y-m') . '/' . $name;
}

function upload_doc($field)
{ // CV / pièces : PDF, DOC(X) uniquement, stockés hors web
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) { return null; }
    $f = $_FILES[$field];
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['pdf', 'doc', 'docx'], true) || $f['size'] > 8 * 1024 * 1024) { return null; }
    $dir = ROOT . '/storage/docs';
    if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
    $name = bin2hex(random_bytes(10)) . '.' . $ext;
    return move_uploaded_file($f['tmp_name'], $dir . '/' . $name) ? $name : null;
}

function excerpt($html, $n = 160)
{
    $t = trim(preg_replace('/\s+/', ' ', strip_tags((string)$html)));
    return mb_strlen($t) > $n ? mb_substr($t, 0, $n - 1) . '…' : $t;
}

function atomic_write($path, $content)
{
    $tmp = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, $content) === false) { return false; }
    return @rename($tmp, $path);
}

function human_bytes($b)
{
    $u = ['o', 'Ko', 'Mo', 'Go'];
    $i = 0;
    while ($b >= 1024 && $i < 3) { $b /= 1024; $i++; }
    return round($b, 1) . ' ' . $u[$i];
}

function track_hit($path)
{
    try {
        $d = gmdate('Y-m-d');
        $path = mb_substr($path, 0, 120);
        if (DB::val('SELECT COUNT(*) FROM page_hits WHERE d=? AND path=?', [$d, $path])) { DB::exec('UPDATE page_hits SET hits = hits + 1 WHERE d=? AND path=?', [$d, $path]); }
        else { DB::exec('INSERT INTO page_hits (d, path, hits) VALUES (?,?,1)', [$d, $path]); }
    } catch (Throwable $e) { }
}
