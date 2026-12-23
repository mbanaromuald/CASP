<?php
/**
 * Autotest CASP — à lancer en ligne de commande :   php tools/selftest.php
 * Utilise une base SQLite temporaire (aucune donnée réelle touchée).
 */
if (PHP_SAPI !== 'cli') { exit('CLI uniquement'); }
define('ROOT', dirname(__DIR__));
$tmp = sys_get_temp_dir() . '/casp_selftest_' . getmypid();
@mkdir($tmp . '/config', 0755, true);
@mkdir($tmp . '/pub/cache', 0755, true);
define('PUB', $tmp . '/pub');
$GLOBALS['CFG'] = [];
require ROOT . '/app/bootstrap.php';
$GLOBALS['CFG'] = ['app_key' => bin2hex(random_bytes(32)), 'db' => ['driver' => 'sqlite', 'sqlite' => $tmp . '/t.sqlite'], 'debug' => true];
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SCRIPT_NAME'] = '/index.php';
require_once ROOT . '/app/cli/tasks.php';
foreach (['site', 'api', 'admin_core', 'admin_pages'] as $c) { require_once ROOT . '/app/controllers/' . $c . '.php'; }

$pass = 0; $fail = 0;
function ok($cond, $label)
{
    global $pass, $fail;
    if ($cond) { $pass++; echo "  \033[32m✓\033[0m $label\n"; } else { $fail++; echo "  \033[31m✗ $label\033[0m\n"; }
}
function near($a, $b, $eps = 0.001) { return abs($a - $b) < $eps; }

echo "Schéma et données initiales\n";
DB::run_schema(ROOT . '/database/schema.sql', 'sqlite');
require ROOT . '/database/seed.php';
casp_seed('base');
ok((int)DB::val('SELECT COUNT(*) FROM countries') === 54, '54 pays dans le référentiel');
ok((int)DB::val("SELECT COUNT(*) FROM countries WHERE status='participant'") === 39, '39 pays « participant » (38 de la présentation + Congo)');
ok((int)DB::val('SELECT COUNT(*) FROM editions') === 4, '4 éditions');
ok(DB::val("SELECT c.full_name FROM participations p JOIN candidates c ON c.id=p.candidate_id JOIN editions e ON e.id=p.edition_id WHERE e.year=2025 AND p.rank_final=1") === 'Johnson Jefferson Aristide', 'champion 2025');

echo "Import Excel\n";
$rep = Importer::import_xlsx(ROOT . '/tools/sample/CASP_Database.xlsx');
ok($rep['participations'] > 20, 'participations importées : ' . $rep['participations']);
ok((int)DB::val("SELECT COUNT(*) FROM countries WHERE iso2='km'") === 1 && DB::val("SELECT ambassador FROM countries WHERE ambassador IS NOT NULL LIMIT 1") !== null, 'ambassadeurs importés, Comores résolu en « km »');
ok(DB::val("SELECT COUNT(*) FROM countries WHERE iso2='cmr'") == 0, 'aucun code ISO invalide créé');
ok($rep['ignored'] >= 1, 'ligne d\'exemple / candidats fictifs ignorés (' . $rep['ignored'] . ')');
ok(DB::val("SELECT COUNT(*) FROM candidates WHERE full_name LIKE 'Candidat %' OR full_name LIKE '%(nom complet)%'") == 0, 'aucun candidat fictif importé');
ok((int)DB::val("SELECT COUNT(*) FROM candidates c JOIN countries k ON k.id=c.country_id WHERE k.iso2='sn' AND c.full_name='Al Faruq'") === 1, 'pas de doublon pour Al Faruq (Sénégal)');
$xl = $tmp . '/export.xlsx';
ok(Importer::export_xlsx($xl) && filesize($xl) > 1000, 'export Excel généré');
$back = Xlsx::read($xl);
ok(isset($back['Pays']) && count($back['Pays']) > 40, 'relecture de l\'export Excel (' . count($back['Pays']) . ' lignes)');

echo "Compétition et scores\n";
$ed = DB::insert('editions', ['year' => 2099, 'city' => 'Test', 'status' => 'live', 'format' => 'onsite']);
$rid = DB::insert('rounds', ['edition_id' => $ed, 'kind' => 'group', 'label' => 'Poules', 'position' => 1, 'qualify' => 2, 'status' => 'open']);
$rid2 = DB::insert('rounds', ['edition_id' => $ed, 'kind' => 'final', 'label' => 'Finale', 'position' => 2, 'qualify' => 1, 'status' => 'planned']);
$cands = [];
foreach (['sn', 'cm', 'ci', 'ml'] as $i => $iso) {
    $cid = (int)DB::val('SELECT id FROM countries WHERE iso2=?', [$iso]);
    $cands[] = DB::insert('candidates', ['country_id' => $cid, 'full_name' => 'Slameur ' . $iso]);
    DB::insert('participations', ['edition_id' => $ed, 'country_id' => $cid, 'candidate_id' => $cands[$i]]);
}
$draw1 = Scoring::draw($ed, $rid, 2, 12345);
$order1 = array_column(DB::all('SELECT candidate_id, grp FROM performances WHERE round_id=? ORDER BY stage_order', [$rid]), 'grp', 'candidate_id');
$draw2 = Scoring::draw($ed, $rid, 2, 12345);
$order2 = array_column(DB::all('SELECT candidate_id, grp FROM performances WHERE round_id=? ORDER BY stage_order', [$rid]), 'grp', 'candidate_id');
ok($order1 === $order2 && count($order1) === 4, 'tirage au sort reproductible avec la même graine');
$pid = (int)DB::val('SELECT id FROM performances WHERE round_id=? AND candidate_id=?', [$rid, $cands[0]]);
$crit = Scoring::criteria();
ok(count($crit) === 4, '4 critères par défaut');
$jurors = [];
foreach ([8, 7, 9, 3, 8.5, 10] as $n => $v) { $jurors[] = DB::insert('jurors', ['edition_id' => $ed, 'name' => 'J' . $n]); }
foreach ($jurors as $n => $jid) { $v = [8, 7, 9, 3, 8.5, 10][$n]; foreach ($crit as $c) { DB::insert('scores', ['performance_id' => $pid, 'juror_id' => $jid, 'criterion_id' => $c['id'], 'value' => $v]); } }
$r = Scoring::compute($pid);
// 6 jurés : on retire 3 (min) et 10 (max) → (8+7+9+8.5)/4 = 8.125
ok(near($r['final'], 8.125), 'moyenne sans notes extrêmes = 8,125 (obtenu ' . $r['final'] . ')');
ok(count($r['dropped']) === 2, 'deux notes extrêmes écartées');
$an = Scoring::anomalies($pid);
ok(count($an) >= 1, 'écart anormal détecté (' . count($an) . ')');
DB::exec("UPDATE performances SET started_at='2099-01-01 10:00:00', ended_at='2099-01-01 10:03:35' WHERE id=?", [$pid]);
$r2 = Scoring::compute($pid);
// durée 215 s, max 180 + grâce 10 → 25 s de dépassement → ceil(2.5)=3 × 0,5 = 1,5
ok(near($r2['penalty'], 1.5) && near($r2['final'], 6.625), 'pénalité de dépassement 1,5 → 6,625 (obtenu ' . $r2['final'] . ')');
$pub = Scoring::publish($pid, null);
ok($pub && DB::val('SELECT status FROM performances WHERE id=?', [$pid]) === 'published', 'publication et verrouillage');
ok((int)DB::val('SELECT COUNT(*) FROM scores WHERE performance_id=? AND locked=1', [$pid]) === 24, 'notes verrouillées');
foreach ($cands as $k => $cid) {
    if ($k === 0) { continue; }
    $p2 = (int)DB::val('SELECT id FROM performances WHERE round_id=? AND candidate_id=?', [$rid, $cid]);
    foreach ($crit as $c) { DB::insert('scores', ['performance_id' => $p2, 'juror_id' => $jurors[0], 'criterion_id' => $c['id'], 'value' => 5 + $k]); }
    Scoring::publish($p2, null);
}
$std = Scoring::standings($rid);
ok(count($std) === 4 && $std[0]['rank'] === 1 && (float)$std[0]['final_score'] >= (float)$std[1]['final_score'], 'classement trié, rangs attribués');
$added = Scoring::advance($rid, null);
ok($added === 2 && (int)DB::val('SELECT COUNT(*) FROM performances WHERE round_id=?', [$rid2]) === 2, 'qualification des 2 premiers vers la finale');

echo "Snapshots du direct\n";
DB::exec("UPDATE live_state SET last_published=?, status='idle' WHERE id=1", [$pid]);
Snapshot::publish();
foreach (['live', 'standings', 'bracket'] as $n) {
    $j = json_decode((string)@file_get_contents(PUB . '/cache/' . $n . '.json'), true);
    ok(is_array($j) && isset($j['version']), "snapshot $n.json valide (version " . ($j['version'] ?? '?') . ')');
}
$live = json_decode(file_get_contents(PUB . '/cache/live.json'), true);
ok(isset($live['last_result']) && near($live['last_result']['score'], 6.63, 0.01), 'dernier résultat présent dans live.json');
@unlink(PUB . '/cache/live.json'); @unlink(PUB . '/cache/standings.json'); @unlink(PUB . '/cache/bracket.json');

echo "Sécurité\n";
ok(TOTP::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 1) === '287082', 'TOTP conforme au vecteur de test RFC 6238 (temps 59 s)');
$h = Auth::hash('MotDePasseTrèsLong123');
ok(password_verify('MotDePasseTrèsLong123', $h) && !password_verify('x', $h), 'hachage du mot de passe');
$enc = Secrets::enc('sk-ant-secret');
ok($enc !== 'sk-ant-secret' && Secrets::dec($enc) === 'sk-ant-secret', 'chiffrement des secrets (' . (function_exists('sodium_crypto_secretbox') ? 'libsodium' : 'OpenSSL AES-GCM') . ')');
$x = sanitize_html('<p onclick="x()">ok</p><script>alert(1)</script><a href="javascript:alert(1)">l</a><img src=x onerror=alert(1)><iframe src="https://evil.com/x"></iframe>');
ok(strpos($x, 'script') === false && strpos($x, 'onclick') === false && strpos($x, 'onerror') === false && strpos($x, 'javascript:') === false && strpos($x, 'evil.com') === false, 'assainissement HTML (XSS)');
ok(slugify('Éléphant d\'Or – 2027!') === 'elephant-d-or-2027', 'slugify (' . slugify('Éléphant d\'Or – 2027!') . ')');
$allowed = 0; for ($i = 0; $i < 10; $i++) { if (RateLimit::hit('t', 5, 60)) { $allowed++; } }
ok($allowed === 5, 'limitation de débit : 5 requêtes acceptées sur 10');

echo "Web Push\n";
if (function_exists('openssl_pkey_new') && @openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC])) {
    ok(Push::generate_keys(), 'génération des clés VAPID');
    $pub = base64_decode(strtr(Push::public_key(), '-_', '+/') . '==');
    ok(strlen($pub) === 65 && $pub[0] === "\x04", 'clé publique : 65 octets non compressés');
    $m = new ReflectionMethod('Push', 'jwt'); $m->setAccessible(true);
    $jwt = $m->invoke(null, 'https://fcm.googleapis.com');
    $parts = explode('.', (string)$jwt);
    ok(count($parts) === 3 && strlen(base64_decode(strtr($parts[2], '-_', '+/') . '==')) === 64, 'JWT ES256 : signature de 64 octets');
} else { echo "  (courbe P-256 indisponible : test ignoré)\n"; }

echo "Modération et contenu\n";
$m1 = Ai::moderate('Super performance ! Bravo au Sénégal');
ok($m1['verdict'] === 'ok', 'message normal accepté');
$m2 = Ai::moderate('achetez http://a.com et http://b.com');
ok($m2['verdict'] === 'block', 'spam à liens multiples bloqué');
$s = Content::search('Sénégal');
ok(count($s) >= 1, 'recherche plein texte : ' . count($s) . ' résultat(s)');
$k = Content::knowledge('Qui est le champion 2023 à Bamako ?');
ok(count($k) >= 1, 'base de connaissances de l\'assistant : ' . count($k) . ' passage(s)');
ok(!Ai::enabled(), 'IA inactive sans clé (aucun appel réseau)');
set_setting('ai_chat_provider', 'openai'); $GLOBALS['SETTINGS_CACHE'] = null; unset($GLOBALS['SETTINGS_CACHE']);
ok(Ai::compat('openai') === null && Ai::chat_on(), 'assistant affiché, API OpenAI ignorée sans clé');
$la = Ai::local_answer(Content::knowledge('édition Conakry', 3));
ok($la['ok'] && !empty($la['local']) && mb_strpos($la['text'], '•') !== false, 'assistant sans API : réponse tirée des pages du site');
set_setting('ai_chat_provider', 'anthropic'); unset($GLOBALS['SETTINGS_CACHE']);

echo "Export / sauvegarde\n";
$bk = Backup::create();
ok($bk && is_file($bk) && filesize($bk) > 1000, 'sauvegarde ZIP créée');
if ($bk) { @unlink($bk); }

echo "\n" . ($fail === 0 ? "\033[32mTous les tests passent ($pass)\033[0m" : "\033[31m$fail échec(s), $pass réussite(s)\033[0m") . "\n";
// nettoyage
foreach (glob($tmp . '/*') ?: [] as $f) { @unlink($f); }
exit($fail === 0 ? 0 : 1);
