<?php
/**
 * Installation NON INTERACTIVE pour Docker :  php tools/docker_install.php
 * Variables : DB_DRIVER (mysql|sqlite) DB_HOST DB_PORT DB_NAME DB_USER DB_PASS ADMIN_EMAIL ADMIN_NAME ADMIN_PASSWORD CASP_SEED (base|empty) CASP_FORCE_REINSTALL
 * Ne configure PAS la clé API Anthropic ni la newsletter : tout cela se règle dans l'administration.
 */
if (PHP_SAPI !== 'cli') { exit('CLI uniquement'); }
define('ROOT', dirname(__DIR__));
define('PUB', is_dir(ROOT . '/public') ? ROOT . '/public' : ROOT);
function env($k, $d = '') { $v = getenv($k); return ($v === false || $v === '') ? $d : $v; }
function out($m) { fwrite(STDOUT, '[casp] ' . $m . "\n"); }

if (is_file(ROOT . '/storage/install.lock')) { out('Déjà installé.'); exit(0); }
$db = ['driver' => env('DB_DRIVER', 'mysql')];
if ($db['driver'] === 'sqlite') { $db['sqlite'] = ROOT . '/storage/casp.sqlite'; }
else { $db += ['host' => env('DB_HOST', 'db'), 'port' => (int)env('DB_PORT', '3306'), 'name' => env('DB_NAME', 'casp'), 'user' => env('DB_USER', 'casp'), 'pass' => env('DB_PASS', '')]; }

// attendre la base (jusqu'à 90 s)
$pdo = null;
for ($i = 0; $i < 45; $i++) {
    try {
        $pdo = $db['driver'] === 'sqlite' ? new PDO('sqlite:' . $db['sqlite']) : new PDO('mysql:host=' . $db['host'] . ';port=' . $db['port'] . ';dbname=' . $db['name'] . ';charset=utf8mb4', $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        break;
    } catch (Throwable $e) { if ($i === 0) { out('Attente de la base de données…'); } sleep(2); }
}
if (!$pdo) { out('ERREUR : base de données injoignable (' . ($e->getMessage() ?? '') . ')'); exit(1); }

if ($db['driver'] === 'mysql') {
    $has = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'settings'")->fetchColumn();
    if ($has && !env('CASP_FORCE_REINSTALL')) {
        out('ERREUR : la base contient déjà des données CASP mais la configuration (config/config.php) est absente.');
        out('Les secrets chiffrés (clé API, SMTP) ne seraient plus lisibles. Restaurez le volume « casp_config », ou relancez avec CASP_FORCE_REINSTALL=1 pour tout réinitialiser (données PERDUES).');
        exit(1);
    }
    if ($has) { $pdo->exec('SET FOREIGN_KEY_CHECKS=0'); foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM) as $t) { $pdo->exec('DROP TABLE IF EXISTS `' . $t[0] . '`'); } }
}

$email = env('ADMIN_EMAIL', 'admin@example.org');
$name = env('ADMIN_NAME', 'Administrateur');
$pass = env('ADMIN_PASSWORD');
$generated = false;
if ($pass === '') { $pass = substr(strtr(base64_encode(random_bytes(18)), '+/=', 'Ab9'), 0, 18); $generated = true; }
if (strlen($pass) < 10) { out('ERREUR : ADMIN_PASSWORD doit contenir au moins 10 caractères.'); exit(1); }
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { out('ERREUR : ADMIN_EMAIL invalide.'); exit(1); }

$cfg = ['app_key' => bin2hex(random_bytes(32)), 'db' => $db, 'installed_at' => gmdate('c'), 'debug' => false];
@mkdir(ROOT . '/config', 0755, true);
file_put_contents(ROOT . '/config/config.php', "<?php\nreturn " . var_export($cfg, true) . ";\n");
@chmod(ROOT . '/config/config.php', 0640);
require ROOT . '/app/bootstrap.php';
$GLOBALS['CFG'] = $cfg;
DB::use_pdo(DB::connect($db));
try {
    DB::run_schema(ROOT . '/database/schema.sql', $db['driver']);
    require ROOT . '/database/seed.php';
    casp_seed(env('CASP_SEED', 'base') === 'empty' ? 'empty' : 'base');
    set_setting('contact_email', $email);
    set_setting('cron_key', bin2hex(random_bytes(16)));
    set_setting('setup_done', '0');
    set_setting('pseudo_cron', '0'); // le conteneur « worker » exécute les tâches planifiées
    try { Push::generate_keys(); } catch (Throwable $e) { out('Avertissement : clés push non générées (' . $e->getMessage() . ')'); }
    DB::insert('users', ['email' => $email, 'name' => $name, 'pass' => Auth::hash($pass), 'role' => 'superadmin', 'created_at' => now()]);
    Importer::detect_issues();
    Snapshot::write_all();
    file_put_contents(ROOT . '/storage/install.lock', gmdate('c'));
} catch (Throwable $e) {
    @unlink(ROOT . '/config/config.php');
    out('ÉCHEC : ' . $e->getMessage());
    exit(1);
}
out('Installation terminée.');
out('────────────────────────────────────────────');
out('Administration : /admin/login');
out('Identifiant      : ' . $email);
if ($generated) { out('Mot de passe     : ' . $pass . '   (généré — notez-le, il ne sera plus affiché)'); }
out('Clé API Anthropic, newsletter (SMTP), notifications : à régler dans Admin → Configuration guidée.');
out('────────────────────────────────────────────');
