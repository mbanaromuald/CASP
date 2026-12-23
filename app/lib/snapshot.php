<?php
class Snapshot
{
    public static function state()
    {
        $s = DB::one('SELECT * FROM live_state WHERE id=1');
        if (!$s) {
            DB::exec("INSERT INTO live_state (id, status, max_sec, version) VALUES (1, 'idle', 180, 1)");
            $s = DB::one('SELECT * FROM live_state WHERE id=1');
        }
        return $s;
    }

    public static function bump()
    {
        DB::exec('UPDATE live_state SET version = version + 1 WHERE id=1');
    }

    private static function perf_row($pid)
    {
        return DB::one("SELECT p.id, p.round_id, p.grp, p.final_score, p.status, p.stage_order, p.video_ref, c.id AS cid, c.full_name, c.stage_name, k.iso2, k.name_fr, k.name_en, r.label AS round_label, r.kind AS round_kind, r.edition_id
            FROM performances p JOIN candidates c ON c.id=p.candidate_id JOIN countries k ON k.id=c.country_id JOIN rounds r ON r.id=p.round_id WHERE p.id=?", [$pid]);
    }

    private static function pub_perf($r)
    {
        if (!$r) { return null; }
        return ['performance_id' => (int)$r['id'], 'candidate' => $r['stage_name'] ?: $r['full_name'], 'full_name' => $r['full_name'], 'country' => strtolower($r['iso2']),
            'country_name' => $r['name_fr'], 'country_name_en' => $r['name_en'] ?: $r['name_fr'], 'group' => $r['grp'], 'round' => $r['round_label'], 'round_kind' => $r['round_kind']];
    }

    public static function build_live()
    {
        $s = self::state();
        $ed = Content::current_edition();
        $out = [
            'version' => (int)$s['version'], 'updated_at' => gmdate('c'), 'server_ms' => (int)(microtime(true) * 1000),
            'status' => $s['status'], 'edition' => $ed ? ['year' => (int)$ed['year'], 'city' => $ed['city'], 'status' => $ed['status']] : null,
            'now' => null, 'next' => [], 'last_result' => null, 'ticker' => [], 'stream' => null, 'round' => null, 'reveal_at' => $s['reveal_at'] ? (int)$s['reveal_at'] : null,
        ];
        $roundId = null;
        if (!empty($s['performance_id'])) {
            $r = self::perf_row($s['performance_id']);
            if ($r) {
                $roundId = (int)$r['round_id'];
                $now = self::pub_perf($r);
                $now['started_at_ms'] = $s['timer_start'] ? (int)$s['timer_start'] : null;
                $now['max_sec'] = (int)$s['max_sec'];
                $now['state'] = $s['status'];
                $now['video_ref'] = $r['video_ref'];
                $out['now'] = $now;
                $out['round'] = ['id' => $roundId, 'label' => $r['round_label'], 'kind' => $r['round_kind']];
            }
        }
        if ($roundId === null && $ed) {
            $rr = DB::one("SELECT * FROM rounds WHERE edition_id=? AND status IN ('open','planned') ORDER BY position ASC LIMIT 1", [$ed['id']]);
            if ($rr) { $roundId = (int)$rr['id']; $out['round'] = ['id' => $roundId, 'label' => $rr['label'], 'kind' => $rr['kind']]; }
        }
        if ($roundId !== null) {
            $curOrder = 0;
            if (!empty($s['performance_id'])) { $curOrder = (int)DB::val('SELECT stage_order FROM performances WHERE id=?', [$s['performance_id']]); }
            $nx = DB::all("SELECT id FROM performances WHERE round_id=? AND status='upcoming' AND stage_order>? ORDER BY stage_order ASC LIMIT 3", [$roundId, $curOrder]);
            foreach ($nx as $x) { $out['next'][] = self::pub_perf(self::perf_row($x['id'])); }
        }
        if (!empty($s['last_published'])) {
            $r = self::perf_row($s['last_published']);
            if ($r && $r['final_score'] !== null) {
                $lr = self::pub_perf($r);
                $lr['score'] = round((float)$r['final_score'], 2);
                $std = Scoring::standings($r['round_id']);
                foreach ($std as $x) { if ((int)$x['id'] === (int)$r['id']) { $lr['rank'] = $x['rank']; } }
                $out['last_result'] = $lr;
            }
        }
        if (!empty($s['ticker'])) {
            $t = json_decode($s['ticker'], true);
            if (is_array($t)) { $out['ticker'] = array_slice($t, 0, 8); }
        }
        $st = DB::one('SELECT * FROM streams WHERE active=1 ORDER BY id DESC LIMIT 1');
        if ($st) {
            $out['stream'] = ['id' => (int)$st['id'], 'title' => $st['title'], 'provider' => $st['provider'], 'ref' => $st['ref'], 'audio_ref' => $st['audio_ref'], 'scene' => $st['scene']];
        } else {
            $nextSt = DB::one("SELECT title, starts_at FROM streams WHERE starts_at IS NOT NULL AND starts_at > ? ORDER BY starts_at ASC LIMIT 1", [now()]);
            if ($nextSt) { $out['next_stream'] = $nextSt; }
        }
        $out['reactions'] = [];
        foreach (DB::all('SELECT kind, cnt FROM reactions') as $x) { $out['reactions'][$x['kind']] = (int)$x['cnt']; }
        return $out;
    }

    public static function build_standings()
    {
        $s = self::state();
        $ed = Content::current_edition();
        $o = ['version' => (int)$s['version'], 'updated_at' => gmdate('c'), 'edition' => $ed ? (int)$ed['year'] : null, 'rounds' => [], 'general' => []];
        if (!$ed) { return $o; }
        foreach (DB::all('SELECT * FROM rounds WHERE edition_id=? ORDER BY position', [$ed['id']]) as $r) {
            $rows = Scoring::standings($r['id']);
            $groups = Scoring::by_group($rows);
            $o['rounds'][] = ['id' => (int)$r['id'], 'label' => $r['label'], 'kind' => $r['kind'], 'status' => $r['status'], 'groups' => self::pub_groups($groups), 'total' => count($rows)];
        }
        $o['general'] = self::pub_rows(Scoring::general($ed['id']));
        return $o;
    }

    private static function pub_rows($rows)
    {
        $o = [];
        foreach ($rows as $r) {
            $o[] = ['rank' => $r['rank'], 'candidate' => $r['stage_name'] ?: $r['full_name'], 'full_name' => $r['full_name'], 'country' => strtolower($r['iso2']), 'country_name' => $r['name_fr'],
                'country_name_en' => $r['name_en'] ?: $r['name_fr'], 'score' => round((float)$r['final_score'], 2), 'cid' => (int)$r['cid']];
        }
        return $o;
    }

    private static function pub_groups($groups)
    {
        $o = [];
        foreach ($groups as $g => $rows) { $o[$g] = self::pub_rows($rows); }
        return $o;
    }

    public static function build_bracket()
    {
        $s = self::state();
        $ed = Content::current_edition();
        $o = ['version' => (int)$s['version'], 'updated_at' => gmdate('c'), 'rounds' => []];
        if (!$ed) { return $o; }
        foreach (DB::all("SELECT * FROM rounds WHERE edition_id=? AND kind IN ('r16','r8','quarter','semi','final') ORDER BY position", [$ed['id']]) as $r) {
            $perfs = DB::all("SELECT p.id, p.final_score, p.status, p.stage_order, c.full_name, c.stage_name, k.iso2, k.name_fr, k.name_en FROM performances p JOIN candidates c ON c.id=p.candidate_id JOIN countries k ON k.id=c.country_id WHERE p.round_id=? ORDER BY p.stage_order", [$r['id']]);
            $list = [];
            foreach ($perfs as $p) {
                $list[] = ['candidate' => $p['stage_name'] ?: $p['full_name'], 'country' => strtolower($p['iso2']), 'country_name' => $p['name_fr'], 'score' => $p['status'] === 'published' ? round((float)$p['final_score'], 2) : null, 'status' => $p['status']];
            }
            $o['rounds'][] = ['id' => (int)$r['id'], 'label' => $r['label'], 'kind' => $r['kind'], 'status' => $r['status'], 'performances' => $list];
        }
        return $o;
    }

    /** Écrit les 3 fichiers publics de façon atomique. */
    public static function write_all()
    {
        $dir = PUB . '/cache';
        if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        atomic_write($dir . '/live.json', json_encode(self::build_live(), $flags));
        atomic_write($dir . '/standings.json', json_encode(self::build_standings(), $flags));
        atomic_write($dir . '/bracket.json', json_encode(self::build_bracket(), $flags));
    }

    /** Incrémente la version, réécrit les snapshots. */
    public static function publish()
    {
        self::bump();
        self::write_all();
    }
}
