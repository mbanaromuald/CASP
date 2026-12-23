<?php
class Importer
{
    public static function norm($s)
    {
        $s = mb_strtolower(trim((string)$s));
        $s = strtr($s, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'ä' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n', 'í' => 'i', 'ó' => 'o', 'á' => 'a', 'ú' => 'u']);
        return preg_replace('/[^a-z0-9]+/', '', $s);
    }

    private static $map = null;

    public static function country_map()
    {
        if (self::$map === null) {
            self::$map = [];
            $ref = require ROOT . '/database/countries.php';
            foreach ($ref as $iso => $r) { self::$map[self::norm($r[0])] = $iso; self::$map[self::norm($r[1])] = $iso; }
            $alias = ['capvert' => 'cv', 'guineeconakry' => 'gn', 'guineebissau' => 'gw', 'guineeeq' => 'gq', 'ilemaurice' => 'mu', 'rca' => 'cf', 'rdc' => 'cd', 'centrafrique' => 'cf',
                'congobrazzaville' => 'cg', 'republiqueducongo' => 'cg', 'congokinshasa' => 'cd', 'nigeria' => 'ng', 'cotedivoire' => 'ci', 'liberia' => 'lr', 'comores' => 'km', 'maurice' => 'mu'];
            foreach ($alias as $k => $v) { self::$map[$k] = $v; }
        }
        return self::$map;
    }

    /** Renvoie l'id du pays (créé si besoin) ou null. */
    public static function resolve_country($name, &$report)
    {
        $m = self::country_map();
        $iso = $m[self::norm($name)] ?? null;
        if (!$iso) { $report['warnings'][] = 'Pays non reconnu : « ' . $name . ' » (ignoré)'; return null; }
        $row = DB::one('SELECT id FROM countries WHERE iso2=?', [$iso]);
        if ($row) { return (int)$row['id']; }
        $ref = require ROOT . '/database/countries.php';
        $r = $ref[$iso];
        $id = DB::insert('countries', ['iso2' => $iso, 'name_fr' => $r[0], 'name_en' => $r[1], 'region' => $r[2], 'status' => 'participant', 'verification' => 'todo']);
        $report['countries']++;
        return $id;
    }

    private static function is_blue($rgb)
    {
        if (!$rgb || strlen($rgb) !== 6) { return false; }
        $r = hexdec(substr($rgb, 0, 2)); $g = hexdec(substr($rgb, 2, 2)); $b = hexdec(substr($rgb, 4, 2));
        return $b > $r + 15 && $b >= $g;
    }

    private static function clean($v)
    {
        $v = trim((string)$v);
        return ($v === '' || $v === '—' || $v === '-') ? null : $v;
    }

    private static function result_text($v)
    {
        $v = self::clean($v);
        if ($v === null) { return null; }
        $v = trim(preg_replace('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', '', $v));
        return $v === '' ? null : $v;
    }

    private static function edition_id($year)
    {
        $id = DB::val('SELECT id FROM editions WHERE year=?', [$year]);
        if ($id) { return (int)$id; }
        return DB::insert('editions', ['year' => (int)$year, 'city' => 'À compléter', 'status' => 'finished', 'format' => 'onsite']);
    }

    private static function candidate_id($countryId, $full, $stage, $verified)
    {
        $id = DB::val('SELECT id FROM candidates WHERE country_id=? AND full_name=? AND deleted_at IS NULL', [$countryId, $full]);
        if ($id) { if ($stage) { DB::exec('UPDATE candidates SET stage_name=COALESCE(stage_name, ?) WHERE id=?', [$stage, $id]); } return [(int)$id, false]; }
        return [DB::insert('candidates', ['country_id' => $countryId, 'full_name' => $full, 'stage_name' => $stage, 'verification' => $verified ? 'verified' : 'todo']), true];
    }

    public static function import_xlsx($path)
    {
        $wb = Xlsx::read($path);
        $rep = ['countries' => 0, 'ambassadors' => 0, 'candidates' => 0, 'participations' => 0, 'results' => 0, 'warnings' => [], 'ignored' => 0];
        $base = $wb['Base de données'] ?? null;
        if (!$base) { foreach ($wb as $n => $rows) { foreach ($rows as $r) { if (isset($r[0]['v']) && $r[0]['v'] === 'Code') { $base = $rows; break 2; } } } }
        if (!$base) { $rep['warnings'][] = 'Feuille « Base de données » introuvable'; return $rep; }
        $headerRow = null; $yearCols = [];
        foreach ($base as $rn => $cells) {
            foreach ($cells as $ci => $c) { if (preg_match('/CASP\s*(\d{4})/', (string)$c['v'], $m)) { $yearCols[(int)$m[1]] = $ci; } }
            if (isset($cells[0]['v']) && $cells[0]['v'] === 'Code') { $headerRow = $rn; break; }
        }
        if ($headerRow === null) { $rep['warnings'][] = 'En-tête « Code » introuvable'; return $rep; }
        $skipNext = false;
        $seen = [];
        foreach ($base as $rn => $cells) {
            if ($rn <= $headerRow) { continue; }
            $v = function ($i) use ($cells) { return isset($cells[$i]) ? self::clean($cells[$i]['v']) : null; };
            $code = $v(0);
            if ($code === null) { continue; }
            if (mb_substr($code, 0, 1) === '↓') { $skipNext = true; continue; }
            if ($skipNext) { $skipNext = false; $rep['ignored']++; $rep['warnings'][] = 'Ligne d\'exemple ignorée (' . $v(1) . ', ligne ' . $rn . ')'; continue; }
            $name = $v(1);
            if (!$name) { continue; }
            $cid = self::resolve_country($name, $rep);
            if (!$cid) { continue; }
            if (isset($seen[$cid])) { $rep['warnings'][] = 'Doublon de pays dans le fichier : ' . $name . ' (ligne ' . $rn . ')'; }
            $seen[$cid] = true;
            $filled = []; $blue = 0;
            foreach ($cells as $ci => $c) { if (self::clean($c['v']) !== null) { $filled[] = $c; if (self::is_blue($c['fill'])) { $blue++; } } }
            $ver = (count($filled) > 1 && $blue >= count($filled) - 1) ? 'verified' : 'todo';
            $upd = ['verification' => $ver];
            foreach ([2 => 'ambassador', 3 => 'amb_role', 4 => 'structure', 5 => 'legal_status', 6 => 'city', 7 => 'contact'] as $ci => $col) { if ($v($ci) !== null) { $upd[$col] = $v($ci); } }
            DB::update('countries', $upd, $cid);
            if ($v(2)) { $rep['ambassadors']++; }
            foreach ($yearCols as $year => $col) {
                $full = $v($col); $stage = $v($col + 1); $res = self::result_text($cells[$col + 2]['v'] ?? null);
                if ($full === null) { continue; }
                if (preg_match('/^candidat\s|\(nom (complet|de sc[eè]ne)\)/iu', $full)) { $rep['ignored']++; continue; }
                if ($stage !== null && preg_match('/\(nom (complet|de sc[eè]ne)\)|^nom de sc[eè]ne$/iu', $stage)) { $stage = null; }
                $eid = self::edition_id($year);
                list($candId, $created) = self::candidate_id($cid, $full, $stage, $ver === 'verified');
                if ($created) { $rep['candidates']++; }
                $ex = DB::one('SELECT id FROM participations WHERE edition_id=? AND country_id=?', [$eid, $cid]);
                if ($ex) { DB::exec('UPDATE participations SET candidate_id=?, result=COALESCE(?, result) WHERE id=?', [$candId, $res, $ex['id']]); }
                else { DB::insert('participations', ['edition_id' => $eid, 'country_id' => $cid, 'candidate_id' => $candId, 'result' => $res]); }
                $rep['participations']++;
            }
        }
        // Feuille des résultats
        $resSheet = $wb['Résultats par édition'] ?? null;
        if ($resSheet) {
            $year = null;
            foreach ($resSheet as $rn => $cells) {
                $a = isset($cells[0]) ? trim((string)$cells[0]['v']) : '';
                if (preg_match('/^CASP\s*(\d{4})/', $a, $m)) { $year = (int)$m[1]; continue; }
                if (!$year || !is_numeric($a)) { continue; }
                $country = isset($cells[1]) ? self::clean($cells[1]['v']) : null;
                $full = isset($cells[2]) ? self::clean($cells[2]['v']) : null;
                if (!$country || !$full) { continue; }
                $cid = self::resolve_country($country, $rep);
                if (!$cid) { continue; }
                $stage = isset($cells[3]) ? self::clean($cells[3]['v']) : null;
                $res = self::result_text($cells[4]['v'] ?? null);
                $eid = self::edition_id($year);
                list($candId) = self::candidate_id($cid, $full, $stage === $full ? null : $stage, false);
                $rank = (int)round((float)$a);
                $ex = DB::one('SELECT id FROM participations WHERE edition_id=? AND country_id=?', [$eid, $cid]);
                if ($ex) { DB::exec('UPDATE participations SET candidate_id=?, result=?, rank_final=? WHERE id=?', [$candId, $res, $rank, $ex['id']]); }
                else { DB::insert('participations', ['edition_id' => $eid, 'country_id' => $cid, 'candidate_id' => $candId, 'result' => $res, 'rank_final' => $rank]); }
                $rep['results']++;
            }
        }
        self::detect_issues();
        audit('import', 'xlsx', null, $rep);
        return $rep;
    }

    /** Contrôles de qualité : renseigne data_issues (F-026). */
    public static function detect_issues()
    {
        DB::exec("DELETE FROM data_issues WHERE status='open'");
        foreach (DB::all("SELECT id, name_fr, ambassador, structure, city, contact, status FROM countries WHERE deleted_at IS NULL AND status IN ('participant','member')") as $c) {
            $miss = [];
            foreach (['ambassador' => 'ambassadeur', 'structure' => 'structure partenaire', 'city' => 'ville', 'contact' => 'contact'] as $k => $lab) { if (empty($c[$k])) { $miss[] = $lab; } }
            if ($miss) { DB::insert('data_issues', ['entity' => 'country', 'entity_id' => $c['id'], 'issue' => $c['name_fr'] . ' : manque ' . implode(', ', $miss), 'created_at' => now()]); }
        }
        foreach (DB::all("SELECT e.year, COUNT(p.id) AS n FROM editions e LEFT JOIN participations p ON p.edition_id=e.id AND p.rank_final IS NOT NULL GROUP BY e.year") as $e) {
            if ((int)$e['n'] < 3) { DB::insert('data_issues', ['entity' => 'edition', 'entity_id' => (int)$e['year'], 'issue' => 'CASP ' . $e['year'] . ' : classement complet non renseigné (' . $e['n'] . ' rang(s))', 'created_at' => now()]); }
        }
        foreach (DB::all("SELECT c.iso2, c.name_fr FROM countries c WHERE c.deleted_at IS NULL AND c.status='participant' AND NOT EXISTS (SELECT 1 FROM participations p WHERE p.country_id=c.id)") as $c) {
            DB::insert('data_issues', ['entity' => 'country', 'issue' => $c['name_fr'] . ' : aucune participation enregistrée', 'created_at' => now()]);
        }
    }

    public static function export_xlsx($path)
    {
        $countries = [['Code', 'Pays', 'Région', 'Statut', 'Ambassadeur', 'Rôle', 'Structure', 'Statut juridique', 'Ville', 'Contact', 'Vérification']];
        foreach (DB::all('SELECT * FROM countries WHERE deleted_at IS NULL ORDER BY name_fr') as $c) { $countries[] = [$c['iso2'], $c['name_fr'], $c['region'], $c['status'], $c['ambassador'], $c['amb_role'], $c['structure'], $c['legal_status'], $c['city'], $c['contact'], $c['verification']]; }
        $parts = [['Édition', 'Pays', 'Candidat', 'Nom de scène', 'Résultat', 'Rang']];
        foreach (DB::all('SELECT e.year, k.name_fr, c.full_name, c.stage_name, p.result, p.rank_final FROM participations p JOIN editions e ON e.id=p.edition_id JOIN countries k ON k.id=p.country_id LEFT JOIN candidates c ON c.id=p.candidate_id ORDER BY e.year, k.name_fr') as $r) { $parts[] = [(int)$r['year'], $r['name_fr'], $r['full_name'], $r['stage_name'], $r['result'], $r['rank_final']]; }
        $ed = [['Année', 'Ville', 'Pays hôte', 'Format', 'Statut', 'Entrées', 'Base de mesure']];
        foreach (DB::all('SELECT * FROM editions ORDER BY year') as $r) { $ed[] = [(int)$r['year'], $r['city'], $r['host_country'], $r['format'], $r['status'], (int)$r['attendance'], $r['attendance_basis']]; }
        return Xlsx::write($path, ['Pays' => $countries, 'Participations' => $parts, 'Éditions' => $ed]);
    }
}
