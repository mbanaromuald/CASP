<?php
class Scoring
{
    public static function criteria()
    {
        return DB::all('SELECT * FROM criteria WHERE active=1 ORDER BY position, id');
    }

    public static function rule($round)
    {
        $d = ['drop_extremes' => true, 'min_jurors_for_drop' => 5, 'max_sec' => 180, 'grace_sec' => 10, 'penalty_per_10s' => 0.5];
        if ($round && !empty($round['rule_json'])) {
            $j = json_decode($round['rule_json'], true);
            if (is_array($j)) { $d = array_merge($d, $j); }
        }
        return $d;
    }

    /** Calcule le score d'une performance. Renvoie score, détail par juré, pénalité. */
    public static function compute($perfId)
    {
        $p = DB::one('SELECT * FROM performances WHERE id=?', [$perfId]);
        if (!$p) { return null; }
        $round = DB::one('SELECT * FROM rounds WHERE id=?', [$p['round_id']]);
        $rule = self::rule($round);
        $crit = self::criteria();
        $wsum = 0;
        foreach ($crit as $c) { $wsum += (float)$c['weight']; }
        if ($wsum <= 0) { $wsum = 1; }
        $rows = DB::all('SELECT juror_id, criterion_id, value FROM scores WHERE performance_id=?', [$perfId]);
        $by = [];
        foreach ($rows as $r) { $by[$r['juror_id']][$r['criterion_id']] = (float)$r['value']; }
        $jurors = [];
        foreach ($by as $jid => $vals) {
            $tot = 0;
            $complete = true;
            foreach ($crit as $c) {
                if (!isset($vals[$c['id']])) { $complete = false; break; }
                $tot += ($vals[$c['id']] / max(0.0001, (float)$c['max_value'])) * 10 * (float)$c['weight'];
            }
            if ($complete) { $jurors[$jid] = round($tot / $wsum, 3); }
        }
        $n = count($jurors);
        if ($n === 0) { return ['final' => null, 'avg' => null, 'penalty' => 0, 'jurors' => [], 'count' => 0, 'dropped' => []]; }
        $sorted = $jurors;
        asort($sorted);
        $keys = array_keys($sorted);
        $dropped = [];
        $use = $sorted;
        if (!empty($rule['drop_extremes']) && $n >= (int)$rule['min_jurors_for_drop']) {
            $dropped = [$keys[0], $keys[$n - 1]];
            unset($use[$keys[0]], $use[$keys[$n - 1]]);
        }
        $avg = round(array_sum($use) / count($use), 3);
        $penalty = 0;
        if (!empty($p['started_at']) && !empty($p['ended_at'])) {
            $dur = strtotime($p['ended_at'] . ' UTC') - strtotime($p['started_at'] . ' UTC');
            $over = $dur - (int)$rule['max_sec'] - (int)$rule['grace_sec'];
            if ($over > 0) { $penalty = ceil($over / 10) * (float)$rule['penalty_per_10s']; }
        }
        return ['final' => max(0, round($avg - $penalty, 3)), 'avg' => $avg, 'penalty' => $penalty, 'jurors' => $jurors, 'count' => $n, 'dropped' => $dropped];
    }

    /** Anomalies : juré dont la note s'écarte de plus de 2,5 points de la moyenne des autres. */
    public static function anomalies($perfId)
    {
        $c = self::compute($perfId);
        $out = [];
        if (!$c || $c['count'] < 3) { return $out; }
        foreach ($c['jurors'] as $jid => $v) {
            $others = $c['jurors'];
            unset($others[$jid]);
            $m = array_sum($others) / count($others);
            if (abs($v - $m) > 2.5) { $out[] = ['juror_id' => $jid, 'score' => $v, 'others_avg' => round($m, 2)]; }
        }
        return $out;
    }

    public static function standings($roundId)
    {
        $rows = DB::all("SELECT p.id, p.grp, p.final_score, p.stage_order, p.status, c.id AS cid, c.full_name, c.stage_name, k.iso2, k.name_fr, k.name_en
            FROM performances p JOIN candidates c ON c.id=p.candidate_id JOIN countries k ON k.id=c.country_id
            WHERE p.round_id=? AND p.status='published' AND p.final_score IS NOT NULL
            ORDER BY p.final_score DESC, p.stage_order ASC", [$roundId]);
        return self::rank($rows);
    }

    public static function rank($rows)
    {
        $rank = 0; $i = 0; $prev = null;
        foreach ($rows as &$r) {
            $i++;
            if ($prev === null || abs((float)$r['final_score'] - $prev) > 0.0004) { $rank = $i; }
            $r['rank'] = $rank;
            $prev = (float)$r['final_score'];
        }
        return $rows;
    }

    public static function by_group($rows)
    {
        $g = [];
        foreach ($rows as $r) { $g[$r['grp'] ?: '—'][] = $r; }
        ksort($g);
        foreach ($g as $k => $list) { $g[$k] = self::rank($list); }
        return $g;
    }

    /** Classement général d'une édition : moyenne des scores publiés par candidat. */
    public static function general($editionId)
    {
        $rows = DB::all("SELECT c.id AS cid, c.full_name, c.stage_name, k.iso2, k.name_fr, k.name_en, AVG(p.final_score) AS final_score, COUNT(p.id) AS n
            FROM performances p JOIN rounds r ON r.id=p.round_id JOIN candidates c ON c.id=p.candidate_id JOIN countries k ON k.id=c.country_id
            WHERE r.edition_id=? AND p.status='published' AND p.final_score IS NOT NULL
            GROUP BY c.id, c.full_name, c.stage_name, k.iso2, k.name_fr, k.name_en
            ORDER BY final_score DESC", [$editionId]);
        foreach ($rows as &$r) { $r['final_score'] = round((float)$r['final_score'], 3); }
        unset($r);
        return self::rank($rows);
    }

    /** Publie le score d'une performance (calcul + verrouillage). */
    public static function publish($perfId, $userId = null)
    {
        $c = self::compute($perfId);
        if (!$c || $c['final'] === null) { return null; }
        DB::tx(function () use ($perfId, $c, $userId) {
            DB::exec('UPDATE scores SET locked=1 WHERE performance_id=?', [$perfId]);
            DB::exec("UPDATE performances SET final_score=?, penalty=?, status='published' WHERE id=?", [$c['final'], $c['penalty'], $perfId]);
            DB::insert('score_audit', ['performance_id' => $perfId, 'user_id' => $userId, 'note' => 'publication ' . $c['final'], 'created_at' => now()]);
        });
        return $c;
    }

    /** Qualifie les N premiers vers le tour suivant. */
    public static function advance($roundId, $userId = null)
    {
        $round = DB::one('SELECT * FROM rounds WHERE id=?', [$roundId]);
        if (!$round) { return 0; }
        $next = DB::one('SELECT * FROM rounds WHERE edition_id=? AND position>? ORDER BY position ASC LIMIT 1', [$round['edition_id'], $round['position']]);
        if (!$next) { return 0; }
        $n = (int)($round['qualify'] ?: 0);
        $rows = self::standings($roundId);
        if ($n <= 0) { $n = count($rows); }
        $rows = array_slice($rows, 0, $n);
        $order = (int)DB::val('SELECT COALESCE(MAX(stage_order),0) FROM performances WHERE round_id=?', [$next['id']]);
        $added = 0;
        foreach ($rows as $r) {
            if (DB::val('SELECT COUNT(*) FROM performances WHERE round_id=? AND candidate_id=?', [$next['id'], $r['cid']])) { continue; }
            DB::insert('performances', ['round_id' => $next['id'], 'candidate_id' => $r['cid'], 'stage_order' => ++$order, 'status' => 'upcoming']);
            $added++;
        }
        DB::exec("UPDATE rounds SET status='done' WHERE id=?", [$roundId]);
        DB::exec("UPDATE rounds SET status='open' WHERE id=?", [$next['id']]);
        audit('advance', 'round', $roundId, ['to' => $next['id'], 'added' => $added]);
        return $added;
    }

    /** Tirage au sort certifié : graine enregistrée, rejouable. */
    public static function draw($editionId, $roundId, $groups, $seed = null)
    {
        $seed = $seed ?: random_int(100000, 99999999);
        $cands = DB::all('SELECT candidate_id FROM participations WHERE edition_id=? AND candidate_id IS NOT NULL ORDER BY country_id', [$editionId]);
        $ids = array_map(function ($r) { return (int)$r['candidate_id']; }, $cands);
        mt_srand((int)$seed);
        for ($i = count($ids) - 1; $i > 0; $i--) { $j = mt_rand(0, $i); $t = $ids[$i]; $ids[$i] = $ids[$j]; $ids[$j] = $t; }
        $groups = max(1, (int)$groups);
        $letters = range('A', 'Z');
        DB::exec('DELETE FROM performances WHERE round_id=? AND status=?', [$roundId, 'upcoming']);
        $order = 0;
        foreach ($ids as $k => $cid) {
            if (DB::val('SELECT COUNT(*) FROM performances WHERE round_id=? AND candidate_id=?', [$roundId, $cid])) { continue; }
            DB::insert('performances', ['round_id' => $roundId, 'candidate_id' => $cid, 'grp' => $letters[$k % $groups], 'stage_order' => ++$order, 'status' => 'upcoming']);
        }
        audit('draw', 'round', $roundId, ['seed' => $seed, 'groups' => $groups, 'count' => count($ids)]);
        return ['seed' => $seed, 'count' => count($ids)];
    }
}
