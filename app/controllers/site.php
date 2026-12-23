<?php
function site_maintenance_guard()
{
    if (setting('maintenance', '0') === '1' && !Auth::user()) {
        http_response_code(503);
        header('Retry-After: 600');
        View::page('site/message', ['title' => t('maint.title'), 'text' => t('maint.text')], t('maint.title'));
        exit;
    }
}

function site_champions($limit = 50)
{
    return DB::all("SELECT e.year, e.city, c.id AS cid, c.full_name, c.stage_name, k.iso2, k.name_fr, k.name_en
        FROM participations p JOIN editions e ON e.id=p.edition_id JOIN candidates c ON c.id=p.candidate_id JOIN countries k ON k.id=p.country_id
        WHERE p.rank_final=1 ORDER BY e.year DESC LIMIT " . (int)$limit);
}

function site_home()
{
    $L = $GLOBALS['LANG'];
    View::$bodyClass = 'home';
    View::page('site/home', [
        'stats' => Content::stats(),
        'champions' => site_champions(4),
        'news' => Content::news_list($L, 3),
        'editions' => DB::all('SELECT * FROM editions ORDER BY year DESC'),
        'flags' => DB::all("SELECT iso2, name_fr, name_en FROM countries WHERE status='participant' AND deleted_at IS NULL ORDER BY name_fr"),
        'partners' => DB::all('SELECT name FROM partners ORDER BY position LIMIT 8'),
    ], '', t('site.desc'));
}

function site_page($slug, $tplTitleKey = null, $extra = '')
{
    $p = DB::one('SELECT * FROM pages WHERE slug=?', [$slug]);
    if (!$p) { Router::not_found(); }
    $title = lf($p, 'title');
    $body = lf($p, 'body');
    View::page('site/page', ['title' => $title, 'body' => $body, 'extra' => $extra], $title, excerpt($body, 150));
}

function site_about() { site_page('about'); }

function site_format()
{
    $phases = View::partial('site/_phases');
    site_page('format', null, $phases);
}

function site_collab() { site_page('collaborations'); }
function site_legal($slug) { site_page($slug); }

function site_editions()
{
    $rows = DB::all('SELECT * FROM editions ORDER BY year DESC');
    foreach ($rows as &$r) {
        $w = DB::one("SELECT c.full_name, c.stage_name, k.name_fr, k.name_en FROM participations p JOIN candidates c ON c.id=p.candidate_id JOIN countries k ON k.id=p.country_id WHERE p.edition_id=? AND p.rank_final=1", [$r['id']]);
        $r['champion'] = $w ? ($w['stage_name'] ?: $w['full_name']) : null;
        $r['champion_country'] = $w ? Content::country_name($w) : '';
    }
    View::page('site/editions', ['editions' => $rows], t('nav.editions'));
}

function site_edition($year)
{
    $e = DB::one('SELECT * FROM editions WHERE year=?', [(int)$year]);
    if (!$e) { Router::not_found(); }
    $parts = DB::all("SELECT p.rank_final, p.result, k.iso2, k.name_fr, k.name_en, c.id AS cid, c.full_name, c.stage_name FROM participations p JOIN countries k ON k.id=p.country_id LEFT JOIN candidates c ON c.id=p.candidate_id WHERE p.edition_id=? ORDER BY CASE WHEN p.rank_final IS NULL THEN 1 ELSE 0 END, p.rank_final, k.name_fr", [$e['id']]);
    $rounds = [];
    foreach (DB::all('SELECT * FROM rounds WHERE edition_id=? ORDER BY position', [$e['id']]) as $r) {
        $rows = Scoring::standings($r['id']);
        if ($rows) { $r['groups'] = Scoring::by_group($rows); $rounds[] = $r; }
    }
    $sched = DB::all('SELECT * FROM schedule_items WHERE edition_id=? ORDER BY starts_at', [$e['id']]);
    View::page('site/edition', ['e' => $e, 'parts' => $parts, 'rounds' => $rounds, 'schedule' => $sched], 'CASP ' . $e['year'], lf($e, 'description'));
}

function site_palmares()
{
    View::page('site/palmares', ['rows' => site_champions()], t('nav.hall'));
}

function site_countries()
{
    $region = (string)input('region', '');
    $status = (string)input('status', '');
    $sql = 'SELECT * FROM countries WHERE deleted_at IS NULL';
    $p = [];
    if (isset(Content::regions()[$region])) { $sql .= ' AND region=?'; $p[] = $region; } else { $region = ''; }
    if ($status === 'participant') { $sql .= " AND status='participant'"; } else { $status = ''; }
    $sql .= ' ORDER BY name_fr';
    View::page('site/countries', ['countries' => DB::all($sql, $p), 'region' => $region, 'regions' => Content::regions(), 'status' => $status], t('nav.countries'));
}

function site_country($iso)
{
    $c = DB::one('SELECT * FROM countries WHERE iso2=? AND deleted_at IS NULL', [strtolower($iso)]);
    if (!$c) { Router::not_found(); }
    $parts = DB::all('SELECT e.year, p.result, ca.id AS cid, ca.full_name, ca.stage_name FROM participations p JOIN editions e ON e.id=p.edition_id LEFT JOIN candidates ca ON ca.id=p.candidate_id WHERE p.country_id=? ORDER BY e.year DESC', [$c['id']]);
    View::page('site/country', ['c' => $c, 'parts' => $parts, 'regions' => Content::regions()], Content::country_name($c), $c['ambassador'] ? t('country.amb') . ' : ' . $c['ambassador'] : '');
}

function site_candidate($id)
{
    $c = DB::one('SELECT c.*, k.iso2, k.name_fr, k.name_en FROM candidates c JOIN countries k ON k.id=c.country_id WHERE c.id=? AND c.deleted_at IS NULL', [(int)$id]);
    if (!$c) { Router::not_found(); }
    $parts = DB::all('SELECT e.year, p.result FROM participations p JOIN editions e ON e.id=p.edition_id WHERE p.candidate_id=? ORDER BY e.year DESC', [$c['id']]);
    $perfs = DB::all("SELECT e.year, r.label, p.final_score, p.text_body, p.text_consent, p.ai_summary FROM performances p JOIN rounds r ON r.id=p.round_id JOIN editions e ON e.id=r.edition_id WHERE p.candidate_id=? AND p.status='published' ORDER BY e.year DESC, r.position", [$c['id']]);
    View::page('site/candidate', ['c' => $c, 'parts' => $parts, 'perfs' => $perfs], $c['stage_name'] ?: $c['full_name'], excerpt($c['bio'], 150));
}

function site_projects()
{
    View::page('site/projects', ['projects' => DB::all("SELECT * FROM projects WHERE kind='culture' ORDER BY position")], t('nav.projects'));
}

function site_project($slug)
{
    $p = DB::one('SELECT * FROM projects WHERE slug=?', [$slug]);
    if (!$p) { Router::not_found(); }
    $body = '<p>' . nl2br(e(lf($p, 'body'))) . '</p>' . ($p['donors'] ? '<p><strong>' . e(t('proj.donors')) . '</strong> : ' . e($p['donors']) . '</p>' : '');
    View::page('site/page', ['title' => lf($p, 'title'), 'body' => $body], lf($p, 'title'));
}

function site_partners()
{
    View::page('site/partners', ['partners' => DB::all('SELECT * FROM partners ORDER BY position')], t('nav.partners'));
}

function site_team()
{
    $team = [];
    foreach (DB::all('SELECT * FROM team ORDER BY level, position') as $m) { $team[(int)$m['level']][] = $m; }
    View::page('site/team', ['team' => $team, 'ambassadors' => (int)DB::val("SELECT COUNT(*) FROM countries WHERE ambassador IS NOT NULL AND ambassador <> ''")], t('nav.team'));
}

function site_join() { View::page('site/join', ['jobs' => DB::all("SELECT * FROM jobs WHERE status='open'")], t('nav.join')); }
function site_apply() { View::page('site/apply', [], t('nav.apply')); }
function site_contact() { View::page('site/contact', ['topic' => (string)input('topic', 'general')], t('nav.contact')); }

function site_news()
{
    $L = $GLOBALS['LANG'];
    $page = max(1, (int)input('page', 1));
    $cat = (string)input('cat', '');
    $per = 9;
    $items = Content::news_list($L, $per + 1, ($page - 1) * $per, $cat ?: null);
    $more = count($items) > $per;
    $items = array_slice($items, 0, $per);
    $cats = array_column(DB::all("SELECT DISTINCT category FROM news WHERE status='published' AND lang=? AND category IS NOT NULL AND category <> ''", [$L]), 'category');
    View::page('site/news', ['items' => $items, 'page' => $page, 'more' => $more, 'cat' => $cat, 'cats' => $cats], t('nav.news'));
}

function site_news_item($slug)
{
    $L = $GLOBALS['LANG'];
    $n = DB::one("SELECT * FROM news WHERE slug=? AND lang=? AND status='published'", [$slug, $L]);
    if (!$n && $L !== 'fr') { $n = DB::one("SELECT * FROM news WHERE slug=? AND status='published' ORDER BY lang='fr' DESC LIMIT 1", [$slug]); }
    if (!$n) { Router::not_found(); }
    $root = $n['translation_of'] ?: $n['id'];
    $alts = DB::all("SELECT slug, lang FROM news WHERE status='published' AND id<>? AND (id=? OR translation_of=?)", [$n['id'], $root, $root]);
    if ($n['cover']) { View::$og = site_url() . '/' . $n['cover']; }
    View::page('site/news_item', ['n' => $n, 'alts' => $alts], $n['title'], excerpt($n['excerpt'] ?: $n['body'], 150));
}

function site_live()
{
    $ed = Content::current_edition();
    $stream = DB::one('SELECT * FROM streams WHERE active=1 ORDER BY id DESC LIMIT 1');
    $next = DB::one("SELECT starts_at FROM streams WHERE starts_at > ? ORDER BY starts_at LIMIT 1", [now()]);
    $vote = [];
    if ($ed && setting('public_vote', '0') === '1') {
        $vote = DB::all('SELECT c.id AS cid, c.full_name, c.stage_name, k.iso2 FROM participations p JOIN candidates c ON c.id=p.candidate_id JOIN countries k ON k.id=p.country_id WHERE p.edition_id=? ORDER BY k.name_fr', [$ed['id']]);
    }
    View::$bodyClass = 'live';
    View::page('site/live', ['edition' => $ed, 'stream' => $stream, 'nextStream' => $next, 'vote' => $vote], t('nav.live'));
}

function site_standings()
{
    View::page('site/standings', ['std' => Snapshot::build_standings()], t('nav.standings'));
}

function site_bracket() { View::page('site/bracket', ['br' => Snapshot::build_bracket()], t('nav.bracket')); }

function site_schedule()
{
    $ed = Content::current_edition();
    $items = $ed ? DB::all('SELECT * FROM schedule_items WHERE edition_id=? ORDER BY starts_at', [$ed['id']]) : [];
    View::page('site/schedule', ['edition' => $ed, 'items' => $items], t('nav.schedule'));
}

function site_schedule_ics()
{
    $ed = Content::current_edition();
    $items = $ed ? DB::all('SELECT * FROM schedule_items WHERE edition_id=? ORDER BY starts_at', [$ed['id']]) : [];
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="casp-programme.ics"');
    $esc = function ($s) { return str_replace(["\\", ';', ',', "\n"], ["\\\\", '\;', '\,', '\n'], (string)$s); };
    echo "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//CASP//Programme//FR\r\nCALSCALE:GREGORIAN\r\n";
    foreach ($items as $s) {
        $st = gmdate('Ymd\THis\Z', strtotime($s['starts_at'] . ' UTC'));
        $en = gmdate('Ymd\THis\Z', strtotime(($s['ends_at'] ?: $s['starts_at']) . ' UTC') + ($s['ends_at'] ? 0 : 5400));
        echo "BEGIN:VEVENT\r\nUID:casp-" . (int)$s['id'] . '@' . ($_SERVER['HTTP_HOST'] ?? 'casp') . "\r\nDTSTAMP:" . gmdate('Ymd\THis\Z') . "\r\nDTSTART:$st\r\nDTEND:$en\r\nSUMMARY:" . $esc($s['title']) . "\r\nLOCATION:" . $esc($s['location']) . "\r\nDESCRIPTION:" . $esc($s['description']) . "\r\nEND:VEVENT\r\n";
    }
    echo "END:VCALENDAR\r\n";
    exit;
}

function site_search()
{
    $q = trim((string)input('q', ''));
    View::page('site/search', ['q' => $q, 'res' => $q !== '' ? Content::search($q, 12) : []], t('search.open'));
}

function site_predict()
{
    $ed = Content::current_edition();
    $cands = [];
    $open = false;
    $board = [];
    if ($ed) {
        $cands = DB::all('SELECT c.id AS cid, c.full_name, c.stage_name, k.iso2 FROM participations p JOIN candidates c ON c.id=p.candidate_id JOIN countries k ON k.id=p.country_id WHERE p.edition_id=? ORDER BY k.name_fr', [$ed['id']]);
        $open = in_array($ed['status'], ['upcoming', 'live'], true) && count($cands) >= 3 && setting('predict_open', '1') === '1';
        $board = DB::all('SELECT nick, points FROM predictions WHERE edition_id=? ORDER BY points DESC, id ASC LIMIT 20', [$ed['id']]);
    }
    View::page('site/predict', ['cands' => $cands, 'open' => $open, 'board' => $board], t('nav.predict'));
}

function site_media()
{
    View::page('site/media', ['items' => DB::all("SELECT * FROM media WHERE kind='image' ORDER BY id DESC LIMIT 60"), 'streams' => DB::all("SELECT title, replay_ref FROM streams WHERE replay_ref IS NOT NULL AND replay_ref <> '' ORDER BY id DESC LIMIT 12")], t('nav.media'));
}

function site_newsletter_confirm($token)
{
    $s = DB::one('SELECT * FROM subscribers WHERE token=?', [$token]);
    if ($s && !$s['confirmed_at']) { DB::exec('UPDATE subscribers SET confirmed_at=?, unsub_at=NULL WHERE id=?', [now(), $s['id']]); }
    View::page('site/message', ['title' => $s ? t('nl.confirmed') : t('nl.invalid'), 'text' => $s ? t('nl.confirmed_text') : t('nl.invalid_text')], t('nav.news'));
}

function site_newsletter_unsub($token)
{
    $s = DB::one('SELECT * FROM subscribers WHERE token=?', [$token]);
    if ($s) { DB::exec('UPDATE subscribers SET unsub_at=? WHERE id=?', [now(), $s['id']]); }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') { json_out(['ok' => true]); }
    View::page('site/message', ['title' => t('nl.unsub'), 'text' => t('nl.unsub_text')], t('nl.unsub'));
}

function site_offline() { echo View::render('site/offline', [], null); exit; }

function site_manifest()
{
    header('Content-Type: application/manifest+json; charset=utf-8');
    $b = base_path();
    echo json_encode([
        'name' => "Coupe d'Afrique de Slam Poésie", 'short_name' => 'CASP', 'description' => t('site.desc'), 'lang' => 'fr', 'dir' => 'auto',
        'start_url' => ($b ?: '') . '/?source=pwa', 'scope' => ($b ?: '') . '/', 'display' => 'standalone', 'orientation' => 'any', 'background_color' => '#0d0d0d', 'theme_color' => '#0d0d0d', 'categories' => ['entertainment', 'news'],
        'icons' => [
            ['src' => $b . '/assets/img/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => $b . '/assets/img/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => $b . '/assets/img/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ],
        'shortcuts' => [
            ['name' => t('nav.live'), 'url' => ($b ?: '') . '/direct'], ['name' => t('nav.standings'), 'url' => ($b ?: '') . '/classements'], ['name' => t('nav.news'), 'url' => ($b ?: '') . '/actualites'],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function site_sitemap()
{
    header('Content-Type: application/xml; charset=utf-8');
    $u = site_url();
    $urls = ['/', '/direct', '/classements', '/actualites', '/editions', '/pays', '/palmares', '/format', '/projets', '/partenaires', '/equipe', '/programme', '/contact', '/a-propos'];
    foreach (DB::all('SELECT year FROM editions') as $e) { $urls[] = '/editions/' . $e['year']; }
    foreach (DB::all('SELECT iso2 FROM countries WHERE deleted_at IS NULL') as $c) { $urls[] = '/pays/' . $c['iso2']; }
    foreach (DB::all("SELECT slug FROM news WHERE status='published' AND lang='fr'") as $n) { $urls[] = '/actualites/' . $n['slug']; }
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($urls as $p) { echo '<url><loc>' . htmlspecialchars($u . ($p === '/' ? '' : $p)) . '</loc></url>'; }
    echo '</urlset>';
    exit;
}
