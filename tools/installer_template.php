<?php
/*
 * CASP — INSTALLATEUR MONOFICHIER
 * Ce seul fichier contient tout le code de la plateforme. Il installe :
 *   1) le code source (extrait dans ce dossier) ;  2) la base de données ;  3) le compte super-administrateur.
 * Tout le reste (clé API Anthropic, newsletter/SMTP, notifications, identité…) se règle ensuite dans l'administration.
 */
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');
const INSTALL_CODE = '__INSTALL_CODE__';
const CASP_PKG_VERSION = '__VERSION__';
define('DEST', __DIR__);
session_name('casp_i');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function is_locked() { return is_file(DEST . '/storage/install.lock'); }

if (is_locked()) {
    http_response_code(403);
    exit('<!doctype html><meta charset="utf-8"><body style="font-family:sans-serif;background:#0d0d0d;color:#f5f2ed;padding:3rem"><h1>Déjà installé</h1><p>La plateforme est installée. Supprimez ce fichier (install.php) du serveur. Pour réinstaller : supprimez storage/install.lock et config/config.php.</p>');
}
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }

function checks()
{
    $c = [];
    $add = function ($label, $ok, $detail = '', $level = 'err') use (&$c) { $c[] = [$label, (bool)$ok, $detail, $level]; };
    $add('PHP 8.1 ou plus', version_compare(PHP_VERSION, '8.1.0', '>='), PHP_VERSION);
    foreach (['pdo' => 'err', 'curl' => 'err', 'mbstring' => 'err', 'openssl' => 'err', 'sodium' => 'warn', 'zip' => 'err', 'simplexml' => 'err', 'json' => 'err', 'fileinfo' => 'warn', 'gd' => 'warn'] as $e => $l) { $add('Extension ' . $e, extension_loaded($e), '', $l); }
    $add('Pilote de base MySQL ou SQLite', extension_loaded('pdo_mysql') || extension_loaded('pdo_sqlite'), (extension_loaded('pdo_mysql') ? 'MySQL ' : '') . (extension_loaded('pdo_sqlite') ? 'SQLite' : ''));
    $add('Écriture dans ce dossier', is_writable(DEST), DEST);
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $add('HTTPS actif', $https, 'Indispensable pour la PWA et les notifications', 'warn');
    $add('Réécriture d\'URL (mod_rewrite)', !function_exists('apache_get_modules') || in_array('mod_rewrite', apache_get_modules(), true), 'à vérifier hors Apache', 'warn');
    return $c;
}

function existing_site()
{
    foreach (['index.php', 'index.html', 'wp-config.php'] as $f) { if (is_file(DEST . '/' . $f)) { return $f; } }
    return null;
}

function page($title, $body)
{
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Installation — CASP</title><style>
:root{color-scheme:dark}*{box-sizing:border-box}body{margin:0;background:#0d0d0d;color:#f5f2ed;font:16px/1.6 system-ui,sans-serif}main{max-width:44rem;margin:auto;padding:2rem 1.2rem 4rem}
h1{font:400 clamp(2.2rem,8vw,3.8rem)/1 Impact,"Arial Narrow",sans-serif;text-transform:uppercase;margin:.2em 0 .4em}h2{font:400 1.5rem Impact,"Arial Narrow",sans-serif;text-transform:uppercase;margin-top:2rem;border-top:2px solid #444;padding-top:1rem}
label{display:block;font-weight:600;margin:1rem 0 .25rem}input,select{width:100%;background:#1a1a1a;color:#f5f2ed;border:2px solid #444;padding:.75rem;font:inherit}input[type=checkbox],input[type=radio]{width:auto}
button,.btn{display:inline-block;background:#f5f2ed;color:#0d0d0d;border:2px solid #f5f2ed;padding:1rem 1.8rem;font:700 .9rem system-ui;letter-spacing:.1em;text-transform:uppercase;cursor:pointer;text-decoration:none;margin-top:1.6rem}
.err{background:#3a1311;border-left:6px solid #e5322d;padding:.7rem 1rem;margin:.6rem 0}.okb{background:#10301a;border-left:6px solid #2f7d32;padding:.7rem 1rem}.ok{color:#7bd27f}.warn{color:#e6b94a}.bad{color:#ff6b66}
ul.c{list-style:none;padding:0;margin:.4rem 0;columns:2;column-gap:2rem}ul.c li{padding:.15rem 0;font-size:.92rem;break-inside:avoid}small,.m{color:#aaa}code{background:#1a1a1a;padding:.1rem .35rem}a{color:#f5f2ed}
details summary{cursor:pointer;color:#aaa}@media(max-width:560px){ul.c{columns:1}}</style></head><body><main><p class="m">Coupe d\'Afrique de Slam Poésie · Installation</p><h1>' . h($title) . '</h1>' . $body . '</main></body></html>';
}

function install(array $p)
{
    // 1. connexion base de données (avant d'écrire quoi que ce soit)
    $db = ['driver' => $p['driver']];
    try {
        if ($p['driver'] === 'sqlite') {
            if (!extension_loaded('pdo_sqlite')) { throw new RuntimeException('SQLite indisponible sur ce serveur'); }
            if (!is_dir(DEST . '/storage')) { @mkdir(DEST . '/storage', 0755, true); }
            $db['sqlite'] = DEST . '/storage/casp.sqlite';
            new PDO('sqlite:' . $db['sqlite']);
        } else {
            $db += ['host' => $p['host'], 'port' => (int)$p['port'] ?: 3306, 'name' => $p['name'], 'user' => $p['user'], 'pass' => $p['pass']];
            $pdo = new PDO('mysql:host=' . $db['host'] . ';port=' . $db['port'] . ';dbname=' . $db['name'] . ';charset=utf8mb4', $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $has = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'settings'")->fetchColumn();
            if ($has && empty($p['overwrite'])) { return 'Cette base contient déjà une installation CASP. Cochez « remplacer » pour la réinstaller (les données seront perdues).'; }
        }
    } catch (Throwable $e) { return 'Connexion à la base impossible : ' . $e->getMessage(); }

    // 2. extraction du code source
    $raw = file_get_contents(__FILE__, false, null, __COMPILER_HALT_OFFSET__);
    $bin = base64_decode(preg_replace('/\s+/', '', (string)$raw), true);
    if ($bin === false || strlen($bin) < 1000) { return 'Le fichier d\'installation est incomplet (envoi FTP interrompu ou en mode texte ?). Renvoyez-le en mode binaire.'; }
    $tmp = tempnam(sys_get_temp_dir(), 'casp');
    file_put_contents($tmp, $bin);
    $zip = new ZipArchive();
    if ($zip->open($tmp) !== true) { return 'Archive interne illisible.'; }
    $skip = ['config/config.php'];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        if (strpos($name, '..') !== false || $name[0] === '/') { continue; }
        if (in_array($name, $skip, true) && is_file(DEST . '/' . $name)) { continue; }
        if ((strpos($name, 'uploads/') === 0 || strpos($name, 'storage/') === 0) && is_file(DEST . '/' . $name) && substr($name, -1) !== '/') { continue; }
        $target = DEST . '/' . $name;
        if (substr($name, -1) === '/') { if (!is_dir($target)) { @mkdir($target, 0755, true); } continue; }
        if (!is_dir(dirname($target))) { @mkdir(dirname($target), 0755, true); }
        if (file_put_contents($target, $zip->getFromIndex($i)) === false) { $zip->close(); @unlink($tmp); return 'Écriture impossible : ' . $name . ' (droits du dossier ?)'; }
    }
    $zip->close();
    @unlink($tmp);
    foreach (['config', 'storage/logs', 'storage/backups', 'storage/queue', 'storage/docs', 'cache', 'uploads'] as $d) { if (!is_dir(DEST . '/' . $d)) { @mkdir(DEST . '/' . $d, 0755, true); } }

    // 3. configuration, base de données, compte administrateur
    try {
        define('ROOT', DEST);
        define('PUB', DEST);
        $cfg = ['app_key' => bin2hex(random_bytes(32)), 'db' => $db, 'installed_at' => gmdate('c'), 'debug' => false];
        if (file_put_contents(DEST . '/config/config.php', "<?php\nreturn " . var_export($cfg, true) . ";\n") === false) { return 'Impossible d\'écrire config/config.php.'; }
        @chmod(DEST . '/config/config.php', 0640);
        require_once DEST . '/app/bootstrap.php';
        $GLOBALS['CFG'] = $cfg;
        DB::use_pdo(DB::connect($cfg['db']));
        if (!empty($p['overwrite']) && $db['driver'] === 'mysql') {
            DB::pdo()->exec('SET FOREIGN_KEY_CHECKS=0');
            foreach (DB::pdo()->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM) as $t) { DB::pdo()->exec('DROP TABLE IF EXISTS `' . $t[0] . '`'); }
        }
        DB::run_schema(DEST . '/database/schema.sql', $db['driver']);
        require_once DEST . '/database/seed.php';
        casp_seed('base');
        set_setting('contact_email', $p['email']);
        set_setting('cron_key', bin2hex(random_bytes(16)));
        set_setting('setup_done', '0');
        try { Push::generate_keys(); } catch (Throwable $e) { /* signalé dans l'administration */ }
        DB::insert('users', ['email' => $p['email'], 'name' => $p['name_admin'], 'pass' => Auth::hash($p['password']), 'role' => 'superadmin', 'created_at' => now()]);
        Importer::detect_issues();
        Snapshot::write_all();
        @file_put_contents(DEST . '/storage/install.lock', gmdate('c'));
    } catch (Throwable $e) {
        @unlink(DEST . '/config/config.php');
        return 'Échec de l\'installation : ' . $e->getMessage();
    }
    return true;
}

$err = [];
$val = ['driver' => 'mysql', 'host' => 'localhost', 'port' => '3306', 'name' => '', 'user' => '', 'email' => '', 'name_admin' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($val as $k => $_) { if (isset($_POST[$k])) { $val[$k] = trim((string)$_POST[$k]); } }
    $att = sys_get_temp_dir() . '/casp_inst_' . md5(__FILE__);
    $n = is_file($att) ? (int)file_get_contents($att) : 0;
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) { $err[] = 'Session expirée : rechargez la page.'; }
    elseif ($n >= 8) { $err[] = 'Trop de tentatives incorrectes. Supprimez le fichier ' . $att . ' ou renvoyez un nouveau install.php.'; }
    elseif (INSTALL_CODE !== '' && !hash_equals(INSTALL_CODE, strtoupper(trim((string)($_POST['code'] ?? ''))))) { @file_put_contents($att, (string)($n + 1)); $err[] = 'Code d\'installation incorrect.'; }
    else {
        $pw = (string)($_POST['password'] ?? '');
        $blocking = array_filter(checks(), function ($c) { return !$c[1] && $c[3] === 'err'; });
        if ($blocking) { $err[] = 'Corrigez d\'abord les points rouges (prérequis).'; }
        if (!filter_var($val['email'], FILTER_VALIDATE_EMAIL)) { $err[] = 'E-mail administrateur invalide.'; }
        if ($val['name_admin'] === '') { $err[] = 'Indiquez le nom du super-administrateur.'; }
        if (mb_strlen($pw) < 10) { $err[] = 'Mot de passe : 10 caractères minimum.'; }
        if ($pw !== (string)($_POST['password2'] ?? '')) { $err[] = 'Les deux mots de passe sont différents.'; }
        if (existing_site() && empty($_POST['replace'])) { $err[] = 'Ce dossier contient déjà un site (' . existing_site() . '). Cochez la case de confirmation pour le remplacer.'; }
        if ($val['driver'] === 'mysql' && ($val['name'] === '' || $val['user'] === '')) { $err[] = 'Renseignez le nom de la base et l\'utilisateur MySQL.'; }
        if (!$err) {
            $r = install($val + ['password' => $pw, 'pass' => (string)($_POST['pass'] ?? ''), 'overwrite' => !empty($_POST['overwrite'])]);
            if ($r === true) {
                $gone = @unlink(__FILE__);
                $body = '<div class="okb"><b>✓ Installation terminée.</b> Le code source et la base de données sont en place.</div>'
                    . '<h2>Dernière étape : le panneau d\'administration</h2><p>Connectez-vous avec <b>' . h($val['email']) . '</b>. Un <b>assistant de configuration</b> s\'ouvre alors pour saisir, quand vous voulez, la <b>clé API Anthropic</b>, les réglages de la <b>newsletter</b> (e-mail/SMTP), les notifications et les contacts du site.</p>'
                    . '<p><a class="btn" href="admin/login">Ouvrir l\'administration →</a> <a class="btn" href="./" style="background:transparent;color:#f5f2ed">Voir le site</a></p>'
                    . '<p class="m">' . ($gone ? 'Le fichier d\'installation a été supprimé automatiquement.' : '<b class="warn">Supprimez maintenant le fichier install.php de votre serveur.</b>') . ' Si les pages du site affichent une erreur 404, l\'hébergeur doit activer la réécriture d\'URL (mod_rewrite).</p>';
                $_SESSION = [];
                page('Bienvenue sur CASP', $body);
                exit;
            }
            $err[] = $r;
        }
    }
}

$rows = '';
$blocked = false;
foreach (checks() as $c) {
    if (!$c[1] && $c[3] === 'err') { $blocked = true; }
    $cls = $c[1] ? 'ok' : ($c[3] === 'warn' ? 'warn' : 'bad');
    $rows .= '<li><b class="' . $cls . '">' . ($c[1] ? '✓' : ($c[3] === 'warn' ? '!' : '✗')) . '</b> ' . h($c[0]) . ($c[2] && !$c[1] ? ' <small>' . h($c[2]) . '</small>' : '') . '</li>';
}
$body = '';
foreach ($err as $e) { $body .= '<p class="err">' . h($e) . '</p>'; }
$body .= '<p>Un seul formulaire : l\'installateur place le code source dans ce dossier, crée la base de données et votre compte super-administrateur. <b>Rien d\'autre n\'est demandé</b> : la clé API, la newsletter et le reste se règlent ensuite dans l\'administration.</p>'
    . '<details' . ($blocked ? ' open' : '') . '><summary>Vérification du serveur ' . ($blocked ? '<b class="bad">— à corriger</b>' : '<b class="ok">— tout est bon</b>') . '</summary><ul class="c">' . $rows . '</ul></details>'
    . '<form method="post"><input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
if (INSTALL_CODE !== '') { $body .= '<label for="code">Code d\'installation</label><input id="code" name="code" autocomplete="off" required placeholder="Fourni avec ce fichier" value="' . h($_POST['code'] ?? '') . '">'; }
$body .= '<h2>1. Base de données</h2><label for="driver">Type</label><select id="driver" name="driver" onchange="document.getElementById(\'my\').style.display=this.value===\'mysql\'?\'block\':\'none\'"><option value="mysql">MySQL / MariaDB (recommandé)</option><option value="sqlite"' . ($val['driver'] === 'sqlite' ? ' selected' : '') . '>SQLite — sans base à créer (petits sites, essais)</option></select>'
    . '<div id="my" style="display:' . ($val['driver'] === 'sqlite' ? 'none' : 'block') . '"><small>Créez la base et son utilisateur dans cPanel → « MySQL Database Wizard » (tous les privilèges), puis recopiez les 3 informations.</small>'
    . '<label for="host">Serveur</label><input id="host" name="host" value="' . h($val['host']) . '"><label for="name">Nom complet de la base</label><input id="name" name="name" value="' . h($val['name']) . '" placeholder="compte_casp"><label for="user">Utilisateur</label><input id="user" name="user" value="' . h($val['user']) . '" autocomplete="off"><label for="pass">Mot de passe</label><input id="pass" type="password" name="pass" autocomplete="new-password">'
    . '<input type="hidden" name="port" value="' . h($val['port']) . '"><label><input type="checkbox" name="overwrite" value="1"> Remplacer une installation CASP existante dans cette base (données perdues)</label></div>'
    . '<h2>2. Super-administrateur</h2><label for="na">Nom</label><input id="na" name="name_admin" value="' . h($val['name_admin']) . '" required><label for="em">E-mail (identifiant de connexion)</label><input id="em" type="email" name="email" value="' . h($val['email']) . '" required autocomplete="username"><label for="pw">Mot de passe (10 caractères minimum)</label><input id="pw" type="password" name="password" required autocomplete="new-password"><label for="pw2">Confirmer le mot de passe</label><input id="pw2" type="password" name="password2" required autocomplete="new-password">';
if (existing_site()) { $body .= '<p class="err"><label style="margin:0"><input type="checkbox" name="replace" value="1"> Ce dossier contient déjà un site (' . h(existing_site()) . ') : je confirme son remplacement.</label></p>'; }
$body .= '<button type="submit"' . ($blocked ? ' disabled' : '') . '>Installer</button></form>';
page('Installer la plateforme', $body);
__halt_compiler();
