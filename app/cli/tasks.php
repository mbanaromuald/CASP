<?php
class Backup
{
    private static function dump_sql()
    {
        $pdo = DB::pdo();
        $driver = DB::driver();
        $out = "-- CASP dump " . gmdate('c') . " driver=$driver\n";
        $tables = $driver === 'sqlite'
            ? array_column(DB::all("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"), 'name')
            : array_map('current', $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM));
        foreach ($tables as $t) {
            if (in_array($t, ['rate_limits', 'ai_cache'], true)) { continue; }
            if ($driver === 'sqlite') { $create = DB::val("SELECT sql FROM sqlite_master WHERE type='table' AND name=?", [$t]); }
            else { $r = $pdo->query('SHOW CREATE TABLE `' . $t . '`')->fetch(PDO::FETCH_NUM); $create = $r[1]; }
            $out .= "-- ;;\nDROP TABLE IF EXISTS $t;\n-- ;;\n$create;\n";
            $st = $pdo->query('SELECT * FROM ' . $t);
            while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
                $vals = [];
                foreach ($row as $v) { $vals[] = $v === null ? 'NULL' : $pdo->quote((string)$v); }
                $out .= "-- ;;\nINSERT INTO $t (" . implode(',', array_keys($row)) . ') VALUES (' . implode(',', $vals) . ");\n";
            }
        }
        return $out;
    }

    public static function create()
    {
        $dir = ROOT . '/storage/backups';
        if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
        $file = $dir . '/casp-' . gmdate('Ymd-His') . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($file, ZipArchive::CREATE) !== true) { return null; }
        $zip->addFromString('dump.sql', self::dump_sql());
        if (is_file(ROOT . '/config/config.php')) { $zip->addFile(ROOT . '/config/config.php', 'config.php'); }
        $up = PUB . '/uploads';
        if (is_dir($up)) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($up, FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) { if ($f->isFile()) { $zip->addFile($f->getPathname(), 'uploads/' . substr($f->getPathname(), strlen($up) + 1)); } }
        }
        $zip->close();
        self::rotate();
        return $file;
    }

    public static function rotate()
    {
        $files = glob(ROOT . '/storage/backups/casp-*.zip') ?: [];
        rsort($files);
        $keep = [];
        $weeks = 0;
        foreach ($files as $i => $f) {
            if ($i < 7) { $keep[$f] = 1; continue; }
            if (preg_match('/casp-(\d{8})-/', $f, $m) && date('w', strtotime($m[1])) === '0' && $weeks < 4) { $keep[$f] = 1; $weeks++; }
        }
        foreach ($files as $f) { if (!isset($keep[$f])) { @unlink($f); } }
    }

    public static function restore($zipPath)
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) { return 'Archive illisible'; }
        $sql = $zip->getFromName('dump.sql');
        if ($sql === false) { return 'dump.sql absent'; }
        $pdo = DB::pdo();
        foreach (explode("-- ;;\n", $sql) as $stmt) {
            $stmt = trim($stmt);
            if ($stmt === '' || strpos($stmt, '-- CASP') === 0) { continue; }
            $pdo->exec($stmt);
        }
        $up = PUB . '/uploads/';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = $zip->getNameIndex($i);
            if (strpos($n, 'uploads/') === 0 && substr($n, -1) !== '/' && strpos($n, '..') === false) {
                $dest = PUB . '/' . $n;
                if (!is_dir(dirname($dest))) { @mkdir(dirname($dest), 0755, true); }
                file_put_contents($dest, $zip->getFromIndex($i));
            }
        }
        $zip->close();
        Snapshot::write_all();
        return null;
    }
}

class Tasks
{
    private static function lock()
    {
        $dir = ROOT . '/storage/queue';
        if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
        $fp = @fopen($dir . '/worker.lock', 'c');
        if ($fp && flock($fp, LOCK_EX | LOCK_NB)) { return $fp; }
        return null;
    }

    private static function track_links($html, $cid)
    {
        $secret = cfg('app_key', 'k');
        return preg_replace_callback('/href="(https?:\/\/[^"]+)"/i', function ($m) use ($cid, $secret) {
            if (strpos($m[1], '/newsletter/unsub') !== false || strpos($m[1], '/newsletter/confirm') !== false) { return $m[0]; }
            $u = rtrim(strtr(base64_encode($m[1]), '+/', '-_'), '=');
            return 'href="' . site_url() . '/nl/c/' . $cid . '?u=' . $u . '&s=' . substr(hash_hmac('sha256', $cid . $u, $secret), 0, 16) . '"';
        }, $html);
    }

    public static function start_campaign($cid)
    {
        $c = DB::one('SELECT * FROM campaigns WHERE id=?', [$cid]);
        if (!$c) { return 0; }
        $sql = 'SELECT id, prefs FROM subscribers WHERE confirmed_at IS NOT NULL AND unsub_at IS NULL';
        $p = [];
        if ($c['lang'] !== 'all') { $sql .= ' AND lang=?'; $p[] = $c['lang']; }
        $n = 0;
        foreach (DB::all($sql, $p) as $s) {
            if (!empty($c['segment'])) {
                $pr = json_decode((string)$s['prefs'], true);
                if (!is_array($pr) || strtolower($pr['country'] ?? '') !== strtolower($c['segment'])) { continue; }
            }
            if (DB::val('SELECT COUNT(*) FROM campaign_sends WHERE campaign_id=? AND subscriber_id=?', [$cid, $s['id']])) { continue; }
            DB::insert('campaign_sends', ['campaign_id' => $cid, 'subscriber_id' => $s['id'], 'status' => 'queued']);
            $n++;
        }
        DB::exec("UPDATE campaigns SET status='sending', total=? WHERE id=?", [$n, $cid]);
        return $n;
    }

    public static function process_campaigns()
    {
        foreach (DB::all("SELECT id FROM campaigns WHERE status='scheduled' AND scheduled_at IS NOT NULL AND scheduled_at <= ?", [now()]) as $c) { self::start_campaign($c['id']); }
        $batch = max(10, (int)setting('mail_batch', 60));
        $sent = 0;
        foreach (DB::all("SELECT * FROM campaigns WHERE status='sending' ORDER BY id") as $c) {
            if ($sent >= $batch) { break; }
            $rows = DB::all("SELECT s.id AS sid, sub.email, sub.token, sub.lang FROM campaign_sends s JOIN subscribers sub ON sub.id=s.subscriber_id WHERE s.campaign_id=? AND s.status='queued' LIMIT " . ($batch - $sent), [$c['id']]);
            foreach ($rows as $r) {
                $unsub = site_url() . '/newsletter/unsub/' . $r['token'];
                $html = Mailer::wrap(self::track_links($c['body_html'], $c['id']) . '<img src="' . site_url() . '/nl/o/' . (int)$c['id'] . '.gif" width="1" height="1" alt="">', $unsub);
                list($ok, $err) = Mailer::send($r['email'], $c['subject'], $html, ['unsub' => $unsub]);
                DB::exec('UPDATE campaign_sends SET status=?, sent_at=? WHERE id=?', [$ok ? 'sent' : 'failed', now(), $r['sid']]);
                if ($ok) { DB::exec('UPDATE campaigns SET sent = sent + 1 WHERE id=?', [$c['id']]); }
                $sent++;
            }
            if (!DB::val("SELECT COUNT(*) FROM campaign_sends WHERE campaign_id=? AND status='queued'", [$c['id']])) { DB::exec("UPDATE campaigns SET status='sent' WHERE id=?", [$c['id']]); }
        }
        return $sent;
    }

    public static function process_queue()
    {
        $done = 0;
        foreach (DB::all("SELECT * FROM jobs_queue WHERE status='queued' AND run_at <= ? ORDER BY id LIMIT 10", [now()]) as $j) {
            DB::exec("UPDATE jobs_queue SET status='running', attempts=attempts+1 WHERE id=?", [$j['id']]);
            $pl = json_decode((string)$j['payload'], true) ?: [];
            try {
                if ($j['type'] === 'push') {
                    $finished = Push::process($pl);
                    if ($finished) { DB::exec("UPDATE jobs_queue SET status='done' WHERE id=?", [$j['id']]); }
                    else { $pl['offset'] = (int)($pl['offset'] ?? 0) + 80; DB::exec("UPDATE jobs_queue SET status='queued', payload=? WHERE id=?", [json_encode($pl), $j['id']]); }
                } elseif ($j['type'] === 'ai_translate') {
                    $n = DB::one('SELECT * FROM news WHERE id=?', [(int)($pl['news_id'] ?? 0)]);
                    if ($n) { admin_translate_news($n, $pl['target'] ?? 'en'); }
                    DB::exec("UPDATE jobs_queue SET status='done' WHERE id=?", [$j['id']]);
                } else { DB::exec("UPDATE jobs_queue SET status='done' WHERE id=?", [$j['id']]); }
            } catch (Throwable $e) {
                log_error('job ' . $j['id'] . ': ' . $e->getMessage());
                DB::exec("UPDATE jobs_queue SET status=?, result=? WHERE id=?", [$j['attempts'] >= 2 ? 'failed' : 'queued', mb_substr($e->getMessage(), 0, 200), $j['id']]);
            }
            $done++;
        }
        return $done;
    }

    public static function worker()
    {
        $lock = self::lock();
        if (!$lock) { return ['locked' => true]; }
        $r = ['jobs' => self::process_queue(), 'mails' => self::process_campaigns()];
        set_setting('cron_last', gmdate('Y-m-d H:i:s'));
        flock($lock, LOCK_UN);
        return $r;
    }

    public static function snapshots() { Snapshot::write_all(); return true; }

    public static function housekeeping()
    {
        DB::exec('DELETE FROM rate_limits WHERE reset_at < ?', [time()]);
        DB::exec('DELETE FROM ai_cache WHERE created_at < ?', [gmdate('Y-m-d H:i:s', time() - 86400 * 7)]);
        DB::exec("DELETE FROM jobs_queue WHERE status IN ('done','failed') AND run_at < ?", [gmdate('Y-m-d H:i:s', time() - 86400 * 14)]);
        DB::exec('DELETE FROM chat_messages WHERE created_at < ?', [gmdate('Y-m-d H:i:s', time() - 86400 * 60)]);
        DB::exec('DELETE FROM ai_requests WHERE created_at < ?', [gmdate('Y-m-d H:i:s', time() - 86400 * 120)]);
        Importer::detect_issues();
        $log = ROOT . '/storage/logs/app.log';
        if (is_file($log) && filesize($log) > 5 * 1024 * 1024) { @rename($log, $log . '.1'); }
        set_setting('housekeeping_last', gmdate('Y-m-d H:i:s'));
        return true;
    }

    public static function digest()
    {
        $subs = (int)DB::val('SELECT COUNT(*) FROM subscribers WHERE confirmed_at IS NOT NULL AND unsub_at IS NULL');
        $hits = (int)DB::val('SELECT COALESCE(SUM(hits),0) FROM page_hits WHERE d >= ?', [gmdate('Y-m-d', time() - 86400 * 7)]);
        $new = (int)DB::val("SELECT COUNT(*) FROM contact_messages WHERE status='new'") + (int)DB::val("SELECT COUNT(*) FROM applications WHERE status='new'");
        $ai = Ai::usage('month');
        $issues = (int)DB::val("SELECT COUNT(*) FROM data_issues WHERE status='open'");
        $html = '<h2>Résumé hebdomadaire CASP</h2><ul><li>Abonnés newsletter : <strong>' . $subs . '</strong></li><li>Pages vues (7 j) : <strong>' . $hits . '</strong></li><li>Messages et candidatures à traiter : <strong>' . $new . '</strong></li><li>Jetons IA ce mois : <strong>' . ($ai['in'] + $ai['out']) . '</strong> (' . $ai['requests'] . ' requêtes)</li><li>Anomalies de données ouvertes : <strong>' . $issues . '</strong></li></ul>';
        $to = setting('contact_email', '');
        if ($to) { Mailer::send($to, '[CASP] Résumé hebdomadaire', Mailer::wrap($html)); }
        return true;
    }
}
