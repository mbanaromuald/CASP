<?php
function wants_json()
{
    return strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
}

function form_reply($ok, $msg, $code = 400)
{
    if (wants_json()) { json_out(['ok' => $ok, 'message' => $msg], $ok ? 200 : $code); }
    $_SESSION['flash'] = $msg;
    $back = (string)input('back', '/');
    if ($back === '' || $back[0] !== '/' || substr($back, 0, 2) === '//') { $back = '/'; }
    redirect(base_path() . $back);
}

function api_public_post($name, $max = 20, $window = 600)
{
    Csrf::check();
    if (!empty($_POST['website']) || !empty(body_json()['website'])) { json_out(['ok' => true]); } // pot de miel
    RateLimit::guard($name, $max, $window);
}

/* ---------- Lecture : snapshots ---------- */
function api_snapshot($name, $builder)
{
    $file = PUB . '/cache/' . $name . '.json';
    if (!is_file($file)) {
        $data = call_user_func($builder);
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        @atomic_write($file, $json);
    } else {
        $json = file_get_contents($file);
    }
    $etag = '"' . md5($json) . '"';
    header('ETag: ' . $etag);
    header('Cache-Control: public, max-age=3, must-revalidate');
    header('Content-Type: application/json; charset=utf-8');
    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) { http_response_code(304); exit; }
    echo $json;
    exit;
}

function api_live() { api_snapshot('live', ['Snapshot', 'build_live']); }
function api_standings() { api_snapshot('standings', ['Snapshot', 'build_standings']); }
function api_bracket() { api_snapshot('bracket', ['Snapshot', 'build_bracket']); }

function api_schedule()
{
    $ed = Content::current_edition();
    json_out(['items' => $ed ? DB::all('SELECT id, title, kind, starts_at, ends_at, location, description FROM schedule_items WHERE edition_id=? ORDER BY starts_at', [$ed['id']]) : []], 200, ['Cache-Control: public, max-age=30']);
}

function api_countries()
{
    $region = (string)input('region', '');
    $sql = 'SELECT iso2, name_fr, name_en, region, status, ambassador, city FROM countries WHERE deleted_at IS NULL';
    $p = [];
    if ($region) { $sql .= ' AND region=?'; $p[] = $region; }
    json_out(['countries' => DB::all($sql . ' ORDER BY name_fr', $p)], 200, ['Cache-Control: public, max-age=120']);
}

function api_country($iso)
{
    $c = DB::one('SELECT iso2, name_fr, name_en, region, status, ambassador, amb_role, structure, city FROM countries WHERE iso2=? AND deleted_at IS NULL', [strtolower($iso)]);
    if (!$c) { json_err('not_found', 'Pays introuvable', 404); }
    $c['participations'] = DB::all('SELECT e.year, p.result, p.rank_final, ca.full_name, ca.stage_name FROM participations p JOIN editions e ON e.id=p.edition_id LEFT JOIN candidates ca ON ca.id=p.candidate_id JOIN countries k ON k.id=p.country_id WHERE k.iso2=? ORDER BY e.year DESC', [strtolower($iso)]);
    json_out($c);
}

function api_editions() { json_out(['editions' => DB::all('SELECT year, city, host_country, format, status, dates_label, countries_count, attendance FROM editions ORDER BY year DESC')], 200, ['Cache-Control: public, max-age=120']); }

function api_edition($year)
{
    $e = DB::one('SELECT * FROM editions WHERE year=?', [(int)$year]);
    if (!$e) { json_err('not_found', 'Édition introuvable', 404); }
    $e['participations'] = DB::all('SELECT p.rank_final, p.result, k.iso2, c.full_name, c.stage_name FROM participations p JOIN countries k ON k.id=p.country_id LEFT JOIN candidates c ON c.id=p.candidate_id WHERE p.edition_id=? ORDER BY p.rank_final, k.name_fr', [$e['id']]);
    json_out($e);
}

function api_candidate($id)
{
    $c = DB::one('SELECT c.id, c.full_name, c.stage_name, c.bio, k.iso2 FROM candidates c JOIN countries k ON k.id=c.country_id WHERE c.id=? AND c.deleted_at IS NULL', [(int)$id]);
    if (!$c) { json_err('not_found', 'Slameur introuvable', 404); }
    json_out($c);
}

function api_performance($id)
{
    $p = DB::one("SELECT p.id, p.status, p.final_score, p.penalty, p.video_ref, r.label AS round, c.full_name, c.stage_name, k.iso2, p.text_consent, p.text_body, p.ai_summary FROM performances p JOIN rounds r ON r.id=p.round_id JOIN candidates c ON c.id=p.candidate_id JOIN countries k ON k.id=c.country_id WHERE p.id=?", [(int)$id]);
    if (!$p || $p['status'] !== 'published') { json_err('not_found', 'Performance introuvable', 404); }
    if (!$p['text_consent']) { unset($p['text_body'], $p['ai_summary']); }
    if (setting('publish_details', '0') === '1') {
        $c = Scoring::compute($id);
        $p['criteria'] = [];
        foreach (Scoring::criteria() as $cr) {
            $vals = DB::all('SELECT value FROM scores WHERE performance_id=? AND criterion_id=?', [$id, $cr['id']]);
            $p['criteria'][] = ['name' => lf($cr, 'name'), 'avg' => $vals ? round(array_sum(array_column($vals, 'value')) / count($vals), 2) : null, 'max' => (float)$cr['max_value']];
        }
    }
    json_out($p);
}

function api_news()
{
    $L = (string)input('lang', $GLOBALS['LANG']);
    $items = Content::news_list($L, min(30, (int)input('limit', 12)), max(0, (int)input('offset', 0)), input('cat') ?: null);
    json_out(['items' => array_map(function ($n) { return ['slug' => $n['slug'], 'title' => $n['title'], 'excerpt' => $n['excerpt'], 'category' => $n['category'], 'published_at' => $n['published_at'], 'cover' => $n['cover']]; }, $items)]);
}

function api_news_item($slug)
{
    $n = DB::one("SELECT slug, title, excerpt, body, category, published_at, lang, ai_generated FROM news WHERE slug=? AND status='published' ORDER BY lang=? DESC LIMIT 1", [$slug, $GLOBALS['LANG']]);
    if (!$n) { json_err('not_found', 'Article introuvable', 404); }
    json_out($n);
}

function api_search()
{
    $q = trim((string)input('q', ''));
    RateLimit::guard('search', 60, 60);
    json_out(['q' => $q, 'results' => Content::search($q, 6)]);
}

function api_health()
{
    $ok = true;
    try { DB::val('SELECT 1'); } catch (Throwable $e) { $ok = false; }
    json_out(['ok' => $ok, 'version' => CASP_VERSION, 'time' => gmdate('c')], $ok ? 200 : 503);
}

/* ---------- Formulaires publics ---------- */
function api_newsletter_subscribe()
{
    api_public_post('nl', 6, 3600);
    $email = mb_strtolower(trim((string)input('email', '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) { form_reply(false, t('nl.bad_email'), 422); }
    $lang = in_array(input('lang'), supported_langs(), true) ? input('lang') : $GLOBALS['LANG'];
    $prefs = json_encode(['country' => preg_replace('/[^a-z]/', '', strtolower((string)input('country', ''))), 'topics' => (array)input('topics', [])], JSON_UNESCAPED_UNICODE);
    $s = DB::one('SELECT * FROM subscribers WHERE email=?', [$email]);
    $token = $s ? $s['token'] : bin2hex(random_bytes(20));
    if (!$s) { DB::insert('subscribers', ['email' => $email, 'lang' => $lang, 'prefs' => $prefs, 'token' => $token, 'consent_ip_hash' => ip_hash(), 'created_at' => now()]); }
    elseif ($s['confirmed_at'] && !$s['unsub_at']) { form_reply(true, t('nl.sent')); }
    else { DB::exec('UPDATE subscribers SET lang=?, prefs=?, unsub_at=NULL WHERE id=?', [$lang, $prefs, $s['id']]); }
    $link = site_url() . '/newsletter/confirm/' . $token;
    $html = Mailer::wrap('<h2>' . e(t('nl.mail_title')) . '</h2><p>' . e(t('nl.mail_text')) . '</p><p><a href="' . e($link) . '" style="display:inline-block;background:#0d0d0d;color:#fff;padding:12px 22px;text-decoration:none">' . e(t('nl.mail_btn')) . '</a></p>');
    list($ok, $err) = Mailer::send($email, t('nl.mail_subject'), $html);
    if (!$ok) { log_error('newsletter confirm mail: ' . $err); }
    form_reply(true, t('nl.sent'));
}

function api_contact()
{
    api_public_post('contact', 5, 3600);
    $name = trim((string)input('name', '')); $email = trim((string)input('email', '')); $msg = trim((string)input('message', ''));
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($msg) < 5) { form_reply(false, t('form.invalid'), 422); }
    $topic = in_array(input('topic'), ['general', 'partnership', 'press', 'candidate', 'volunteer', 'other'], true) ? input('topic') : 'general';
    DB::insert('contact_messages', ['topic' => $topic, 'name' => mb_substr($name, 0, 160), 'email' => $email, 'message' => mb_substr($msg, 0, 4000), 'created_at' => now()]);
    list($ok) = Mailer::send(setting('contact_email', 'info@casp-acsp.org'), '[CASP] ' . $topic . ' — ' . $name, '<p>' . nl2br(e($msg)) . '</p><p>' . e($name) . ' &lt;' . e($email) . '&gt;</p>', ['reply_to' => $email]);
    form_reply(true, t('contact.sent'));
}

function api_apply()
{
    api_public_post('apply', 5, 3600);
    $kind = in_array(input('kind'), ['job', 'volunteer', 'press', 'candidate'], true) ? input('kind') : 'job';
    $name = trim((string)input('name', '')); $email = trim((string)input('email', ''));
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { form_reply(false, t('form.invalid'), 422); }
    $file = upload_doc('file');
    DB::insert('applications', ['job_id' => $kind === 'job' ? (int)input('job_id', 0) : null, 'kind' => $kind, 'name' => mb_substr($name, 0, 160), 'email' => $email, 'country' => mb_substr((string)input('country', ''), 0, 80), 'message' => mb_substr((string)input('message', ''), 0, 4000), 'file' => $file, 'created_at' => now()]);
    form_reply(true, t('apply.sent'));
}

/* ---------- Push ---------- */
function api_push_subscribe()
{
    Csrf::check();
    RateLimit::guard('push', 20, 3600);
    $j = body_json();
    $ep = (string)($j['endpoint'] ?? '');
    if (!preg_match('#^https://#', $ep) || strlen($ep) > 500) { json_err('bad_request', 'Abonnement invalide', 422); }
    $types = array_values(array_intersect((array)($j['types'] ?? []), ['turn', 'result', 'final', 'news']));
    $h = hash('sha256', $ep);
    $data = ['endpoint' => $ep, 'country' => preg_replace('/[^a-z]/', '', strtolower((string)($j['country'] ?? ''))) ?: null, 'types' => $types ? implode(',', $types) : null, 'lang' => $GLOBALS['LANG']];
    if (DB::val('SELECT COUNT(*) FROM push_subs WHERE endpoint_hash=?', [$h])) { DB::update('push_subs', $data, $h, 'endpoint_hash'); }
    else { $data['endpoint_hash'] = $h; $data['created_at'] = now(); DB::insert('push_subs', $data); }
    json_out(['ok' => true]);
}

function api_push_unsubscribe()
{
    Csrf::check();
    $ep = (string)(body_json()['endpoint'] ?? '');
    DB::exec('DELETE FROM push_subs WHERE endpoint_hash=?', [hash('sha256', $ep)]);
    json_out(['ok' => true]);
}

function api_push_latest()
{
    $j = json_decode((string)setting('push_last', '{}'), true) ?: [];
    json_out(['title' => $j['title'] ?? 'CASP', 'body' => $j['body'] ?? '', 'url' => base_path() . ($j['url'] ?? '/direct')], 200, ['Cache-Control: no-store']);
}

/* ---------- Direct : chat, réactions, votes, pronostics ---------- */
function api_chat_get()
{
    $after = (int)input('after', 0);
    $rows = DB::all("SELECT id, nick, body, created_at FROM chat_messages WHERE status='ok' AND id>? ORDER BY id DESC LIMIT 40", [$after]);
    $reac = [];
    foreach (DB::all('SELECT kind, cnt FROM reactions') as $x) { $reac[$x['kind']] = (int)$x['cnt']; }
    json_out(['messages' => array_reverse($rows), 'reactions' => $reac], 200, ['Cache-Control: no-store']);
}

function api_chat_post()
{
    api_public_post('chat', 8, 60);
    if (setting('chat_open', '1') !== '1') { json_err('closed', t('chat.closed'), 423); }
    $nick = trim(preg_replace('/\s+/', ' ', strip_tags((string)input('nick', ''))));
    $body = trim(preg_replace('/\s+/', ' ', strip_tags((string)input('body', ''))));
    if ($nick === '') { $nick = 'Anonyme'; }
    if (mb_strlen($body) < 1 || mb_strlen($body) > 280) { json_err('invalid', t('form.invalid'), 422); }
    $m = Ai::moderate($body . ' ' . $nick);
    if ($m['verdict'] === 'block') { json_err('blocked', t('chat.blocked'), 422); }
    $status = $m['verdict'] === 'review' ? 'review' : 'ok';
    $id = DB::insert('chat_messages', ['nick' => mb_substr($nick, 0, 30), 'body' => $body, 'status' => $status, 'ai_flag' => $m['reason'] ?: null, 'ip_hash' => ip_hash(), 'created_at' => now()]);
    json_out(['ok' => true, 'id' => $id, 'pending' => $status === 'review']);
}

function api_react()
{
    Csrf::check();
    RateLimit::guard('react', 60, 30);
    $k = (string)input('kind', '');
    if (!in_array($k, ['snap', 'applause', 'fire', 'heart'], true)) { json_err('invalid', 'Réaction inconnue', 422); }
    DB::exec('UPDATE reactions SET cnt = cnt + 1 WHERE kind=?', [$k]);
    json_out(['ok' => true]);
}

function api_vote()
{
    Csrf::check();
    RateLimit::guard('vote', 10, 600);
    $ed = Content::current_edition();
    if (!$ed || setting('public_vote', '0') !== '1') { json_err('closed', t('vote.closed'), 423); }
    $cid = (int)input('candidate_id', 0);
    if (!DB::val('SELECT COUNT(*) FROM participations WHERE edition_id=? AND candidate_id=?', [$ed['id'], $cid])) { json_err('invalid', t('form.invalid'), 422); }
    $dev = device_hash();
    if (DB::val('SELECT COUNT(*) FROM votes WHERE edition_id=? AND device_hash=?', [$ed['id'], $dev])) { json_err('dup', t('vote.already'), 409); }
    DB::insert('votes', ['edition_id' => $ed['id'], 'candidate_id' => $cid, 'device_hash' => $dev, 'created_at' => now()]);
    json_out(['ok' => true, 'message' => t('vote.thanks')]);
}

function api_predict()
{
    api_public_post('predict', 5, 3600);
    $ed = Content::current_edition();
    if (!$ed || !in_array($ed['status'], ['upcoming', 'live'], true)) { form_reply(false, t('predict.closed'), 423); }
    $picks = [(int)input('pick1'), (int)input('pick2'), (int)input('pick3')];
    if (count(array_unique($picks)) < 3 || in_array(0, $picks, true)) { form_reply(false, t('form.invalid'), 422); }
    $nick = mb_substr(trim(strip_tags((string)input('nick', ''))), 0, 30);
    if ($nick === '') { form_reply(false, t('form.invalid'), 422); }
    $dev = device_hash();
    if (DB::val('SELECT COUNT(*) FROM predictions WHERE edition_id=? AND device_hash=?', [$ed['id'], $dev])) { form_reply(false, t('predict.already'), 409); }
    DB::insert('predictions', ['edition_id' => $ed['id'], 'nick' => $nick, 'device_hash' => $dev, 'picks' => json_encode($picks), 'created_at' => now()]);
    form_reply(true, t('predict.saved'));
}

/* ---------- Assistant IA public ---------- */
function api_ai_chat()
{
    Csrf::check();
    RateLimit::guard('aichat', (int)setting('ai_chat_hour', 20), 3600);
    if (!Ai::chat_on()) { json_err('disabled', t('bot.error'), 503); }
    $j = body_json();
    $q = trim((string)($j['q'] ?? ''));
    if ($q === '' || mb_strlen($q) > 600) { json_err('invalid', t('form.invalid'), 422); }
    $mod = Ai::moderate($q);
    if ($mod['verdict'] === 'block') { json_err('blocked', t('chat.blocked'), 422); }
    $r = Ai::chat($q, $j['history'] ?? [], $GLOBALS['LANG']);
    if (!$r['ok']) { json_err($r['error'] ?? 'ai', t('bot.error'), 503); }
    json_out(['ok' => true, 'text' => $r['text'], 'sources' => $r['sources'] ?? [], 'local' => !empty($r['local'])]);
}

function api_ai_feedback()
{
    Csrf::check();
    RateLimit::guard('aifb', 10, 3600);
    DB::insert('ai_feedback', ['feature' => mb_substr((string)input('feature', 'chat'), 0, 40), 'note' => mb_substr((string)input('note', ''), 0, 400), 'created_at' => now()]);
    json_out(['ok' => true]);
}

/* ---------- Jury ---------- */
function jury_juror()
{
    $u = Auth::user();
    $ed = Content::current_edition();
    if (!$u || !$ed) { return null; }
    $j = DB::one('SELECT * FROM jurors WHERE user_id=? AND edition_id=? AND active=1', [$u['id'], $ed['id']]);
    if (!$j && in_array($u['role'], ['jury', 'superadmin', 'admin'], true)) {
        $id = DB::insert('jurors', ['user_id' => $u['id'], 'edition_id' => $ed['id'], 'name' => $u['name'], 'country_id' => $u['country_id']]);
        $j = DB::one('SELECT * FROM jurors WHERE id=?', [$id]);
    }
    return $j;
}

function api_jury_state()
{
    Auth::require_perm('score');
    $j = jury_juror();
    $s = Snapshot::state();
    $out = ['server_ms' => (int)(microtime(true) * 1000), 'performance' => null, 'criteria' => [], 'my' => new stdClass(), 'conflict' => false, 'locked' => false, 'status' => $s['status']];
    foreach (Scoring::criteria() as $c) { $out['criteria'][] = ['id' => (int)$c['id'], 'name' => lf($c, 'name'), 'max' => (float)$c['max_value'], 'weight' => (float)$c['weight']]; }
    if (!empty($s['performance_id']) && $j) {
        $p = DB::one("SELECT p.id, p.status, c.full_name, c.stage_name, k.id AS kid, k.iso2, k.name_fr FROM performances p JOIN candidates c ON c.id=p.candidate_id JOIN countries k ON k.id=c.country_id WHERE p.id=?", [$s['performance_id']]);
        if ($p) {
            $out['performance'] = ['id' => (int)$p['id'], 'candidate' => $p['stage_name'] ?: $p['full_name'], 'country' => strtolower($p['iso2']), 'country_name' => $p['name_fr'], 'status' => $p['status'], 'started_at_ms' => $s['timer_start'] ? (int)$s['timer_start'] : null, 'max_sec' => (int)$s['max_sec']];
            $out['conflict'] = $j['country_id'] && (int)$j['country_id'] === (int)$p['kid'];
            $out['locked'] = $p['status'] === 'published';
            $my = [];
            foreach (DB::all('SELECT criterion_id, value FROM scores WHERE performance_id=? AND juror_id=?', [$p['id'], $j['id']]) as $r) { $my[$r['criterion_id']] = (float)$r['value']; }
            if ($my) { $out['my'] = $my; }
        }
    }
    json_out($out, 200, ['Cache-Control: no-store']);
}

function api_jury_scores()
{
    Auth::require_perm('score');
    Csrf::check();
    RateLimit::guard('jury', 120, 60);
    $j = jury_juror();
    if (!$j) { json_err('no_juror', 'Aucun profil de juré pour cette édition', 403); }
    $b = body_json();
    $pid = (int)($b['performance_id'] ?? 0);
    $key = preg_replace('/[^a-zA-Z0-9\-]/', '', (string)($b['key'] ?? ''));
    $p = DB::one("SELECT p.*, c.country_id FROM performances p JOIN candidates c ON c.id=p.candidate_id WHERE p.id=?", [$pid]);
    if (!$p) { json_err('not_found', 'Performance inconnue', 404); }
    if ($p['status'] === 'published') { json_err('locked', 'Scores verrouillés après publication', 423); }
    if ($p['status'] === 'upcoming') { json_err('not_started', 'La performance n\'a pas commencé', 409); }
    if ($j['country_id'] && (int)$j['country_id'] === (int)$p['country_id']) { json_err('conflict', 'Vous ne pouvez pas noter un candidat de votre pays', 403); }
    if ($key !== '' && DB::val('SELECT COUNT(*) FROM scores WHERE performance_id=? AND juror_id=? AND request_key=?', [$pid, $j['id'], $key])) { json_out(['ok' => true, 'duplicate' => true]); }
    $crit = [];
    foreach (Scoring::criteria() as $c) { $crit[(int)$c['id']] = $c; }
    $vals = (array)($b['scores'] ?? []);
    $n = 0;
    DB::tx(function () use ($vals, $crit, $pid, $j, $key, &$n) {
        foreach ($vals as $cid => $v) {
            $cid = (int)$cid;
            if (!isset($crit[$cid]) || !is_numeric($v)) { continue; }
            $v = round(max(0, min((float)$crit[$cid]['max_value'], (float)$v)), 2);
            $old = DB::one('SELECT id, value FROM scores WHERE performance_id=? AND juror_id=? AND criterion_id=?', [$pid, $j['id'], $cid]);
            if ($old) {
                if ((float)$old['value'] !== $v) { DB::insert('score_audit', ['performance_id' => $pid, 'juror_id' => $j['id'], 'criterion_id' => $cid, 'old_value' => $old['value'], 'new_value' => $v, 'user_id' => Auth::id(), 'created_at' => now()]); }
                DB::exec('UPDATE scores SET value=?, request_key=?, updated_at=? WHERE id=?', [$v, $key ?: null, now(), $old['id']]);
            } else {
                DB::insert('scores', ['performance_id' => $pid, 'juror_id' => $j['id'], 'criterion_id' => $cid, 'value' => $v, 'request_key' => $key ?: null, 'updated_at' => now()]);
            }
            $n++;
        }
    });
    json_out(['ok' => true, 'saved' => $n]);
}

/* ---------- Régie ---------- */
function ctl_ticker_add($line)
{
    $s = Snapshot::state();
    $t = json_decode((string)$s['ticker'], true);
    if (!is_array($t)) { $t = []; }
    array_unshift($t, $line);
    DB::exec('UPDATE live_state SET ticker=? WHERE id=1', [json_encode(array_slice($t, 0, 10), JSON_UNESCAPED_UNICODE)]);
}

function api_control($action)
{
    Auth::require_perm('live');
    Csrf::check();
    $b = body_json();
    $s = Snapshot::state();
    $pid = (int)($b['performance_id'] ?? 0);
    switch ($action) {
        case 'next':
            $cur = (int)($s['performance_id'] ? DB::val('SELECT stage_order FROM performances WHERE id=?', [$s['performance_id']]) : 0);
            $rid = (int)($b['round_id'] ?? ($s['performance_id'] ? DB::val('SELECT round_id FROM performances WHERE id=?', [$s['performance_id']]) : 0));
            if (!$rid) { $ed = Content::current_edition(); $rid = $ed ? (int)DB::val("SELECT id FROM rounds WHERE edition_id=? AND status IN ('open','planned') ORDER BY position LIMIT 1", [$ed['id']]) : 0; }
            $n = DB::one("SELECT id FROM performances WHERE round_id=? AND status='upcoming' AND stage_order>=? ORDER BY stage_order LIMIT 1", [$rid, $cur ?: 0]);
            json_out(['ok' => true, 'performance_id' => $n ? (int)$n['id'] : null]);
        case 'start':
            $p = DB::one('SELECT p.*, r.rule_json, r.edition_id FROM performances p JOIN rounds r ON r.id=p.round_id WHERE p.id=?', [$pid]);
            if (!$p) { json_err('not_found', 'Performance inconnue', 404); }
            $rule = Scoring::rule($p);
            $ms = (int)(microtime(true) * 1000);
            DB::exec("UPDATE performances SET status='on_stage', started_at=?, ended_at=NULL WHERE id=?", [now(), $pid]);
            DB::exec("UPDATE live_state SET performance_id=?, status='onstage', timer_start=?, max_sec=?, reveal_at=NULL WHERE id=1", [$pid, $ms, (int)$rule['max_sec']]);
            DB::exec("UPDATE rounds SET status='open' WHERE id=? AND status='planned'", [$p['round_id']]);
            Snapshot::publish();
            $row = DB::one('SELECT c.stage_name, c.full_name, k.name_fr FROM candidates c JOIN countries k ON k.id=c.country_id WHERE c.id=?', [$p['candidate_id']]);
            Push::queue('turn', 'CASP en direct', ($row['stage_name'] ?: $row['full_name']) . ' (' . $row['name_fr'] . ') est sur scène', '/direct');
            audit('live_start', 'performance', $pid);
            json_out(['ok' => true]);
        case 'stop':
            if ($s['performance_id']) {
                DB::exec("UPDATE performances SET status='scoring', ended_at=? WHERE id=? AND status='on_stage'", [now(), $s['performance_id']]);
                DB::exec("UPDATE live_state SET status='scoring' WHERE id=1");
                Snapshot::publish();
            }
            json_out(['ok' => true]);
        case 'publish':
            $pid = $pid ?: (int)$s['performance_id'];
            $res = Scoring::publish($pid, Auth::id());
            if (!$res) { json_err('no_scores', 'Aucune note complète pour cette performance', 409); }
            $delay = (int)setting('reveal_delay_ms', 4000);
            DB::exec("UPDATE live_state SET last_published=?, performance_id=NULL, status='idle', timer_start=NULL, reveal_at=? WHERE id=1", [$pid, $delay > 0 ? (int)(microtime(true) * 1000) + $delay : null]);
            $row = DB::one("SELECT p.final_score, r.label, c.stage_name, c.full_name, k.name_fr FROM performances p JOIN rounds r ON r.id=p.round_id JOIN candidates c ON c.id=p.candidate_id JOIN countries k ON k.id=c.country_id WHERE p.id=?", [$pid]);
            $who = $row['stage_name'] ?: $row['full_name'];
            $line = $who . ' (' . $row['name_fr'] . ') : ' . number_format((float)$row['final_score'], 2, ',', '') . ' — ' . $row['label'];
            if (setting('live_flash_ai', '0') === '1' && Ai::enabled('flash')) {
                $std = Scoring::standings((int)DB::val('SELECT round_id FROM performances WHERE id=?', [$pid]));
                $rank = 0; foreach ($std as $x) { if ((int)$x['id'] === $pid) { $rank = $x['rank']; } }
                $f = Ai::feature('flash', ['text' => "Candidat : $who ({$row['name_fr']}). Score : {$row['final_score']}. Rang provisoire : $rank sur " . count($std) . ". Tour : {$row['label']}."]);
                if ($f['ok'] && $f['text'] !== '') { $line = mb_substr($f['text'], 0, 200); }
            }
            ctl_ticker_add($line);
            Snapshot::publish();
            Push::queue('result', 'Résultat', $line, '/direct');
            audit('live_publish', 'performance', $pid, ['score' => $res['final']]);
            json_out(['ok' => true, 'score' => $res['final'], 'anomalies' => Scoring::anomalies($pid)]);
        case 'reopen':
            if (!Auth::can('competition') && !Auth::can('*')) { json_err('forbidden', 'Droits insuffisants', 403); }
            DB::exec("UPDATE performances SET status='scoring', final_score=NULL WHERE id=?", [$pid]);
            DB::exec('UPDATE scores SET locked=0 WHERE performance_id=?', [$pid]);
            DB::insert('score_audit', ['performance_id' => $pid, 'user_id' => Auth::id(), 'note' => 'réouverture', 'created_at' => now()]);
            Snapshot::publish();
            audit('score_reopen', 'performance', $pid);
            json_out(['ok' => true]);
        case 'ticker':
            $line = mb_substr(trim((string)($b['text'] ?? '')), 0, 200);
            if ($line === '') { json_err('invalid', 'Message vide', 422); }
            ctl_ticker_add($line);
            Snapshot::publish();
            json_out(['ok' => true]);
        case 'ticker_clear':
            DB::exec('UPDATE live_state SET ticker=NULL WHERE id=1');
            Snapshot::publish();
            json_out(['ok' => true]);
        case 'stream':
            $sid = (int)($b['stream_id'] ?? 0);
            if (!empty($b['active'])) { DB::exec('UPDATE streams SET active=0'); }
            DB::exec('UPDATE streams SET active=? WHERE id=?', [!empty($b['active']) ? 1 : 0, $sid]);
            Snapshot::publish();
            json_out(['ok' => true]);
        case 'reset':
            DB::exec("UPDATE live_state SET performance_id=NULL, status='idle', timer_start=NULL, reveal_at=NULL WHERE id=1");
            Snapshot::publish();
            json_out(['ok' => true]);
        case 'state':
            $d = Snapshot::build_live();
            $d['scores'] = [];
            if ($s['performance_id']) {
                $d['scores'] = Scoring::compute((int)$s['performance_id']);
                $d['anomalies'] = Scoring::anomalies((int)$s['performance_id']);
                $d['jurors_total'] = (int)DB::val('SELECT COUNT(*) FROM jurors WHERE active=1');
            }
            json_out($d, 200, ['Cache-Control: no-store']);
        default:
            json_err('not_found', 'Action inconnue', 404);
    }
}

function api_cron_tick()
{
    $key = (string)input('key', '');
    $real = setting('cron_key', '');
    if ($real === '' || !hash_equals($real, $key)) { json_err('forbidden', 'Clé invalide', 403); }
    require_once ROOT . '/app/cli/tasks.php';
    $r = Tasks::worker();
    json_out(['ok' => true, 'ran' => $r]);
}
