<?php
class Content
{
    public static function current_edition()
    {
        static $c = false;
        if ($c !== false) { return $c; }
        $e = DB::one("SELECT * FROM editions WHERE status='live' ORDER BY year DESC LIMIT 1");
        if (!$e) { $e = DB::one("SELECT * FROM editions WHERE status='upcoming' ORDER BY year ASC LIMIT 1"); }
        if (!$e) { $e = DB::one('SELECT * FROM editions ORDER BY year DESC LIMIT 1'); }
        $c = $e ?: null;
        return $c;
    }

    public static function country_name($row)
    {
        $l = $GLOBALS['LANG'] ?? 'fr';
        return ($l !== 'fr' && !empty($row['name_en'])) ? $row['name_en'] : $row['name_fr'];
    }

    public static function regions()
    {
        return ['ouest' => t('region.ouest'), 'centrale' => t('region.centrale'), 'est' => t('region.est'), 'nord' => t('region.nord'), 'australe' => t('region.australe')];
    }

    public static function stats()
    {
        return [
            'members' => (int)setting('stat_members', 47),
            'editions' => (int)DB::val("SELECT COUNT(*) FROM editions WHERE status='finished'"),
            'participants' => (int)DB::val("SELECT COUNT(*) FROM countries WHERE status='participant' AND deleted_at IS NULL"),
            'entries' => setting('stat_entries', '11000'),
        ];
    }

    /** Recherche plein texte simple (LIKE) sur les contenus publics. */
    public static function search($q, $limit = 8)
    {
        $q = trim($q);
        if (mb_strlen($q) < 2) { return []; }
        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
        $out = [];
        foreach (DB::all("SELECT iso2, name_fr, name_en, ambassador FROM countries WHERE deleted_at IS NULL AND (name_fr LIKE ? OR name_en LIKE ? OR ambassador LIKE ?) LIMIT $limit", [$like, $like, $like]) as $r) {
            $out[] = ['type' => 'country', 'title' => flag($r['iso2']) . ' ' . self::country_name($r), 'url' => url('/pays/' . $r['iso2']), 'text' => $r['ambassador'] ?: ''];
        }
        foreach (DB::all("SELECT c.id, c.full_name, c.stage_name, k.name_fr FROM candidates c JOIN countries k ON k.id=c.country_id WHERE c.deleted_at IS NULL AND (c.full_name LIKE ? OR c.stage_name LIKE ?) LIMIT $limit", [$like, $like]) as $r) {
            $out[] = ['type' => 'candidate', 'title' => $r['stage_name'] ?: $r['full_name'], 'url' => url('/slameurs/' . $r['id']), 'text' => $r['name_fr']];
        }
        foreach (DB::all("SELECT slug, title, excerpt FROM news WHERE status='published' AND lang=? AND (title LIKE ? OR body LIKE ?) ORDER BY published_at DESC LIMIT $limit", [$GLOBALS['LANG'] === 'fr' ? 'fr' : $GLOBALS['LANG'], $like, $like]) as $r) {
            $out[] = ['type' => 'news', 'title' => $r['title'], 'url' => url('/actualites/' . $r['slug']), 'text' => excerpt($r['excerpt'], 120)];
        }
        foreach (DB::all("SELECT year, city FROM editions WHERE city LIKE ? OR CAST(year AS CHAR) LIKE ? LIMIT 5", [$like, $like]) as $r) {
            $out[] = ['type' => 'edition', 'title' => 'CASP ' . $r['year'], 'url' => url('/editions/' . $r['year']), 'text' => $r['city']];
        }
        foreach (DB::all("SELECT slug, title_fr, title_en, body_fr FROM projects WHERE title_fr LIKE ? OR body_fr LIKE ? LIMIT 5", [$like, $like]) as $r) {
            $out[] = ['type' => 'project', 'title' => lf($r, 'title'), 'url' => url('/projets/' . $r['slug']), 'text' => excerpt($r['body_fr'], 120)];
        }
        return $out;
    }

    /** Passages de connaissance pour l'assistant (RAG simple, sans service tiers). */
    public static function knowledge($question, $max = 6)
    {
        $words = array_filter(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($question)), function ($w) { return mb_strlen($w) >= 4; });
        $words = array_slice(array_unique($words), 0, 8);
        $pool = [];
        $add = function ($title, $url, $text) use (&$pool) { if (trim($text) !== '') { $pool[] = ['title' => $title, 'url' => $url, 'text' => trim(strip_tags($text))]; } };
        foreach (DB::all('SELECT slug, title_fr, body_fr FROM pages') as $r) { $add($r['title_fr'], url('/legal/' . $r['slug']), $r['body_fr']); }
        foreach (DB::all('SELECT slug, title_fr, body_fr, donors FROM projects') as $r) { $add($r['title_fr'], url('/projets/' . $r['slug']), $r['body_fr'] . ' ' . $r['donors']); }
        foreach (DB::all('SELECT year, city, host_country, format, description_fr, attendance, countries_count FROM editions') as $r) {
            $add('CASP ' . $r['year'] . ' — ' . $r['city'], url('/editions/' . $r['year']), 'Édition ' . $r['year'] . ' à ' . $r['city'] . ' (' . $r['host_country'] . '), format ' . $r['format'] . '. ' . $r['description_fr'] . ' Entrées : ' . $r['attendance'] . '. Pays : ' . $r['countries_count']);
        }
        foreach (DB::all('SELECT iso2, name_fr, ambassador, amb_role, structure, city FROM countries WHERE deleted_at IS NULL') as $r) {
            $add($r['name_fr'], url('/pays/' . $r['iso2']), $r['name_fr'] . ' — ambassadeur : ' . $r['ambassador'] . ' ' . $r['amb_role'] . ' ; structure : ' . $r['structure'] . ' ; ville : ' . $r['city']);
        }
        foreach (DB::all("SELECT slug, title, body FROM news WHERE status='published' ORDER BY published_at DESC LIMIT 30") as $r) { $add($r['title'], url('/actualites/' . $r['slug']), $r['body']); }
        foreach (DB::all('SELECT title, starts_at, location, description FROM schedule_items ORDER BY starts_at LIMIT 60') as $r) { $add('Programme : ' . $r['title'], url('/programme'), $r['title'] . ' le ' . $r['starts_at'] . ' UTC, ' . $r['location'] . '. ' . $r['description']); }
        foreach (DB::all('SELECT name, role FROM team') as $r) { $add('Équipe', url('/equipe'), $r['name'] . ' — ' . $r['role']); }
        $faq = setting('faq_text');
        if ($faq) { $add('FAQ', url('/'), $faq); }
        $scored = [];
        foreach ($pool as $p) {
            $hay = mb_strtolower($p['title'] . ' ' . $p['text']);
            $s = 0;
            foreach ($words as $w) { $s += substr_count($hay, $w); if (mb_strpos(mb_strtolower($p['title']), $w) !== false) { $s += 3; } }
            if ($s > 0) { $p['score'] = $s; $scored[] = $p; }
        }
        usort($scored, function ($a, $b) { return $b['score'] <=> $a['score']; });
        $res = array_slice($scored, 0, $max);
        foreach ($res as &$r) { $r['text'] = mb_substr($r['text'], 0, 700); }
        return $res;
    }

    public static function news_list($lang, $limit = 12, $offset = 0, $category = null)
    {
        $sql = "SELECT * FROM news WHERE status='published' AND lang=? AND (published_at IS NULL OR published_at <= ?)";
        $p = [$lang, now()];
        if ($category) { $sql .= ' AND category=?'; $p[] = $category; }
        $sql .= ' ORDER BY published_at DESC, id DESC LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset;
        return DB::all($sql, $p);
    }

    public static function hit_counts()
    {
        return DB::all('SELECT d, SUM(hits) AS h FROM page_hits GROUP BY d ORDER BY d DESC LIMIT 14');
    }
}
