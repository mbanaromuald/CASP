<?php
function admin_flash()
{
    $f = $_SESSION['flash_admin'] ?? null;
    unset($_SESSION['flash_admin']);
    return $f;
}

function admin_notice($type, $msg) { $_SESSION['flash_admin'] = [$type, $msg]; }

/* ---------- Connexion ---------- */
function admin_login()
{
    if (Auth::user()) { redirect(aurl('/admin')); }
    $err = '';
    $needTotp = false;
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        Csrf::check();
        $r = Auth::attempt((string)input('email', ''), (string)input('password', ''), (string)input('totp', ''));
        if ($r === 'ok') { redirect(aurl(Auth::role() === 'jury' ? '/admin/jury' : (Auth::can('settings_basic') && setting('setup_done', '0') !== '1' ? '/admin/setup' : '/admin'))); }
        $needTotp = in_array($r, ['need_totp', 'bad_totp'], true);
        $err = ['bad' => 'Identifiants incorrects.', 'locked' => 'Trop de tentatives. Réessayez dans 10 minutes.', 'need_totp' => 'Saisissez le code de votre application d\'authentification.', 'bad_totp' => 'Code incorrect.'][$r] ?? 'Erreur.';
    }
    echo View::render('admin/login', ['err' => $err, 'needTotp' => $needTotp, 'email' => (string)input('email', '')], null);
}

function admin_logout()
{
    Csrf::check();
    Auth::logout();
    redirect(aurl('/admin/login'));
}

function admin_security_page()
{
    if (!Auth::user()) { redirect(aurl('/admin/login')); }
    $u = Auth::user();
    $new = $_SESSION['totp_new'] ?? null;
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        Csrf::check();
        $act = (string)input('act', '');
        if ($act === 'start') { $_SESSION['totp_new'] = TOTP::secret(); redirect(aurl('/admin/security')); }
        if ($act === 'enable' && $new) {
            if (TOTP::verify($new, (string)input('code', ''))) { DB::exec('UPDATE users SET totp_secret=? WHERE id=?', [$new, $u['id']]); unset($_SESSION['totp_new']); audit('2fa_enable', 'user', $u['id']); admin_notice('ok', 'Double authentification activée'); }
            else { admin_notice('err', 'Code incorrect, réessayez.'); }
            redirect(aurl('/admin/security'));
        }
        if ($act === 'disable') {
            if (password_verify((string)input('password', ''), $u['pass'])) { DB::exec('UPDATE users SET totp_secret=NULL WHERE id=?', [$u['id']]); audit('2fa_disable', 'user', $u['id']); admin_notice('ok', 'Double authentification désactivée'); }
            else { admin_notice('err', 'Mot de passe incorrect.'); }
            redirect(aurl('/admin/security'));
        }
        if ($act === 'password') {
            $p = (string)input('new', '');
            if (!password_verify((string)input('old', ''), $u['pass'])) { admin_notice('err', 'Mot de passe actuel incorrect.'); }
            elseif (mb_strlen($p) < 10) { admin_notice('err', 'Nouveau mot de passe : 10 caractères minimum.'); }
            else { DB::exec('UPDATE users SET pass=? WHERE id=?', [Auth::hash($p), $u['id']]); audit('password_change', 'user', $u['id']); admin_notice('ok', 'Mot de passe modifié'); }
            redirect(aurl('/admin/security'));
        }
    }
    View::admin('admin/security', ['u' => $u, 'new' => $new, 'uri' => $new ? TOTP::uri($new, $u['email']) : null], 'Sécurité du compte');
}

/* ---------- Tableau de bord ---------- */
function admin_dashboard()
{
    if (!Auth::user()) { redirect(aurl('/admin/login')); }
    if (Auth::role() === 'jury') { redirect(aurl('/admin/jury')); }
    $ed = Content::current_edition();
    $k = [
        'subs' => (int)DB::val('SELECT COUNT(*) FROM subscribers WHERE confirmed_at IS NOT NULL AND unsub_at IS NULL'),
        'pending_subs' => (int)DB::val('SELECT COUNT(*) FROM subscribers WHERE confirmed_at IS NULL'),
        'push' => (int)DB::val('SELECT COUNT(*) FROM push_subs'),
        'msgs' => (int)DB::val("SELECT COUNT(*) FROM contact_messages WHERE status='new'"),
        'apps' => (int)DB::val("SELECT COUNT(*) FROM applications WHERE status='new'"),
        'review' => (int)DB::val("SELECT COUNT(*) FROM chat_messages WHERE status='review'"),
        'issues' => (int)DB::val("SELECT COUNT(*) FROM data_issues WHERE status='open'"),
        'countries_todo' => (int)DB::val("SELECT COUNT(*) FROM countries WHERE deleted_at IS NULL AND status='participant' AND verification<>'verified'"),
        'countries' => (int)DB::val("SELECT COUNT(*) FROM countries WHERE deleted_at IS NULL AND status='participant'"),
        'queue' => (int)DB::val("SELECT COUNT(*) FROM jobs_queue WHERE status='queued'"),
        'votes' => (int)DB::val('SELECT COUNT(*) FROM votes'),
        'preds' => (int)DB::val('SELECT COUNT(*) FROM predictions'),
    ];
    $hits = array_reverse(Content::hit_counts());
    $setup = Auth::can('settings_basic') ? admin_setup_status() : null;
    View::admin('admin/dashboard', ['k' => $k, 'ed' => $ed, 'live' => Snapshot::state(), 'ai_day' => Ai::usage('day'), 'ai_month' => Ai::usage('month'), 'hits' => $hits, 'ai_on' => Ai::enabled(), 'cron_last' => setting('cron_last', ''), 'setup' => $setup, 'recent' => DB::all('SELECT a.*, u.name FROM audit_log a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 8')], 'Tableau de bord');
}

/* ---------- Régie, jury ---------- */
function admin_regie()
{
    Auth::require_perm('live');
    $ed = Content::current_edition();
    $rounds = $ed ? DB::all('SELECT * FROM rounds WHERE edition_id=? ORDER BY position', [$ed['id']]) : [];
    $perfs = [];
    foreach ($rounds as $r) {
        $perfs[$r['id']] = DB::all("SELECT p.id, p.stage_order, p.status, p.grp, p.final_score, c.stage_name, c.full_name, k.iso2, k.name_fr FROM performances p JOIN candidates c ON c.id=p.candidate_id JOIN countries k ON k.id=c.country_id WHERE p.round_id=? ORDER BY p.stage_order", [$r['id']]);
    }
    View::admin('admin/regie', ['ed' => $ed, 'rounds' => $rounds, 'perfs' => $perfs, 'streams' => DB::all('SELECT * FROM streams ORDER BY id DESC LIMIT 10'), 'chatReview' => DB::all("SELECT * FROM chat_messages WHERE status='review' ORDER BY id DESC LIMIT 20")], 'Régie du direct');
}

function admin_jury()
{
    Auth::require_perm('score');
    View::admin('admin/jury', [], 'Console jury');
}

/* ---------- Compétition ---------- */
function admin_competition()
{
    Auth::require_perm('competition_light');
    $eid = (int)input('edition', 0);
    $ed = $eid ? DB::one('SELECT * FROM editions WHERE id=?', [$eid]) : Content::current_edition();
    $rounds = $ed ? DB::all('SELECT * FROM rounds WHERE edition_id=? ORDER BY position', [$ed['id']]) : [];
    foreach ($rounds as &$r) {
        $r['n'] = (int)DB::val('SELECT COUNT(*) FROM performances WHERE round_id=?', [$r['id']]);
        $r['pub'] = (int)DB::val("SELECT COUNT(*) FROM performances WHERE round_id=? AND status='published'", [$r['id']]);
    }
    unset($r);
    $audit = $ed ? DB::all("SELECT a.*, p.round_id FROM score_audit a JOIN performances p ON p.id=a.performance_id JOIN rounds r ON r.id=p.round_id WHERE r.edition_id=? ORDER BY a.id DESC LIMIT 15", [$ed['id']]) : [];
    $votes = $ed ? DB::all('SELECT c.full_name, c.stage_name, COUNT(*) AS n FROM votes v JOIN candidates c ON c.id=v.candidate_id WHERE v.edition_id=? GROUP BY c.id, c.full_name, c.stage_name ORDER BY n DESC LIMIT 10', [$ed['id']]) : [];
    View::admin('admin/competition', ['ed' => $ed, 'editions' => DB::all('SELECT id, year FROM editions ORDER BY year DESC'), 'rounds' => $rounds, 'audit' => $audit, 'votes' => $votes, 'jurors' => $ed ? DB::all('SELECT * FROM jurors WHERE edition_id=?', [$ed['id']]) : []], 'Compétition');
}

function admin_competition_action($action)
{
    Auth::require_perm('competition_light');
    Csrf::check();
    $eid = (int)input('edition_id', 0);
    $rid = (int)input('round_id', 0);
    switch ($action) {
        case 'default_rounds':
            Auth::require_perm('competition');
            if (DB::val('SELECT COUNT(*) FROM rounds WHERE edition_id=?', [$eid])) { admin_notice('err', 'Cette édition a déjà des tours.'); break; }
            foreach ([['group', 'Phase de poules', 16], ['r16', '16es de finale', 16], ['r8', '8es de finale', 8], ['quarter', 'Quarts de finale', 4], ['semi', 'Demi-finales', 2], ['final', 'Finale', 1]] as $i => $x) {
                DB::insert('rounds', ['edition_id' => $eid, 'kind' => $x[0], 'label' => $x[1], 'position' => $i + 1, 'qualify' => $x[2], 'status' => $i === 0 ? 'open' : 'planned']);
            }
            admin_notice('ok', 'Tours créés (à adapter : nombre de qualifiés, règles).');
            break;
        case 'draw':
            $r = Scoring::draw($eid, $rid, (int)input('groups', 4), (int)input('seed', 0) ?: null);
            admin_notice('ok', 'Tirage effectué : ' . $r['count'] . ' candidats, graine ' . $r['seed'] . ' (à noter pour rejouer le tirage).');
            break;
        case 'advance':
            $n = Scoring::advance($rid, Auth::id());
            admin_notice('ok', $n . ' candidat(s) qualifié(s) pour le tour suivant.');
            break;
        case 'order':
            foreach ((array)($_POST['order'] ?? []) as $pid => $o) { DB::exec('UPDATE performances SET stage_order=? WHERE id=?', [(int)$o, (int)$pid]); }
            admin_notice('ok', 'Ordre de passage enregistré.');
            break;
        case 'finalize':
            Auth::require_perm('competition');
            $final = DB::one("SELECT id FROM rounds WHERE edition_id=? AND kind='final' ORDER BY position DESC LIMIT 1", [$eid]);
            if (!$final) { admin_notice('err', 'Aucune finale définie.'); break; }
            $std = Scoring::standings($final['id']);
            if (!$std) { admin_notice('err', 'Aucun score de finale publié.'); break; }
            foreach ($std as $x) {
                $cand = DB::one('SELECT country_id FROM candidates WHERE id=?', [$x['cid']]);
                $ex = DB::one('SELECT id FROM participations WHERE edition_id=? AND country_id=?', [$eid, $cand['country_id']]);
                $data = ['candidate_id' => $x['cid'], 'rank_final' => $x['rank'], 'result' => $x['rank'] == 1 ? 'Champion' : 'Finaliste'];
                if ($ex) { DB::update('participations', $data, $ex['id']); } else { $data += ['edition_id' => $eid, 'country_id' => $cand['country_id']]; DB::insert('participations', $data); }
            }
            DB::exec("UPDATE editions SET status='finished' WHERE id=?", [$eid]);
            Snapshot::publish();
            admin_notice('ok', 'Résultats finaux enregistrés au palmarès ; édition clôturée.');
            break;
        case 'predictions':
            $final = DB::one("SELECT id FROM rounds WHERE edition_id=? AND kind='final' ORDER BY position DESC LIMIT 1", [$eid]);
            $std = $final ? Scoring::standings($final['id']) : [];
            if (count($std) < 3) { admin_notice('err', 'Il faut au moins 3 résultats de finale.'); break; }
            $top = [(int)$std[0]['cid'], (int)$std[1]['cid'], (int)$std[2]['cid']];
            foreach (DB::all('SELECT id, picks FROM predictions WHERE edition_id=?', [$eid]) as $p) {
                $pk = json_decode($p['picks'], true) ?: [];
                $pts = 0;
                foreach ($pk as $i => $c) { if ((int)$c === ($top[$i] ?? -1)) { $pts += 3; } elseif (in_array((int)$c, $top, true)) { $pts += 1; } }
                DB::exec('UPDATE predictions SET points=? WHERE id=?', [$pts, $p['id']]);
            }
            admin_notice('ok', 'Points des pronostics calculés.');
            break;
        case 'snapshots':
            Snapshot::publish();
            admin_notice('ok', 'Snapshots du direct régénérés.');
            break;
    }
    audit('competition_' . $action, 'edition', $eid);
    redirect(aurl('/admin/competition?edition=' . $eid));
}

/* ---------- IA ---------- */
function admin_translate_news($n, $target)
{
    $root = $n['translation_of'] ?: $n['id'];
    if (DB::val('SELECT COUNT(*) FROM news WHERE lang=? AND (id=? OR translation_of=?)', [$target, $root, $root])) { return null; }
    $title = Ai::feature('translate', ['text' => $n['title'], 'target' => $target]);
    $body = Ai::feature('translate', ['text' => (string)$n['body'], 'target' => $target]);
    $exc = $n['excerpt'] ? Ai::feature('translate', ['text' => $n['excerpt'], 'target' => $target]) : ['ok' => true, 'text' => ''];
    if (!$title['ok'] || !$body['ok']) { return null; }
    return DB::insert('news', ['lang' => $target, 'slug' => $n['slug'], 'title' => mb_substr($title['text'], 0, 250), 'excerpt' => $exc['text'], 'body' => sanitize_html($body['text']), 'cover' => $n['cover'], 'category' => $n['category'],
        'status' => 'review', 'translation_of' => $root, 'ai_generated' => 1, 'created_at' => now()]);
}

function admin_ai()
{
    Auth::require_perm('ai');
    $usage = ['day' => Ai::usage('day'), 'month' => Ai::usage('month')];
    $by = DB::all('SELECT feature, COUNT(*) AS n, SUM(tokens_in) AS ti, SUM(tokens_out) AS to_, SUM(cache_hit) AS hits, SUM(CASE WHEN ok=0 THEN 1 ELSE 0 END) AS errs FROM ai_requests WHERE created_at >= ? GROUP BY feature ORDER BY n DESC', [gmdate('Y-m-01 00:00:00')]);
    View::admin('admin/ai', ['features' => Ai::$features, 'usage' => $usage, 'by' => $by, 'enabled' => Ai::enabled(), 'news' => DB::all("SELECT id, title, lang FROM news ORDER BY id DESC LIMIT 40"), 'projects' => DB::all('SELECT slug, title_fr FROM projects ORDER BY position'), 'editions' => DB::all('SELECT id, year FROM editions ORDER BY year DESC'),
        'feedback' => DB::all('SELECT * FROM ai_feedback ORDER BY id DESC LIMIT 10'), 'issues' => DB::all("SELECT * FROM data_issues WHERE status='open' ORDER BY id DESC LIMIT 30")], 'Atelier IA');
}

function admin_ai_run()
{
    Auth::require_perm('ai');
    Csrf::check();
    RateLimit::guard('airun', 40, 600);
    $b = body_json();
    $f = (string)($b['feature'] ?? '');
    if (!isset(Ai::$features[$f])) { json_err('invalid', 'Fonction IA inconnue', 422); }
    if (!Ai::enabled($f)) { json_err('disabled', 'L\'IA est désactivée ou la clé Anthropic est absente (Réglages → Intelligence artificielle).', 503); }
    $in = ['text' => (string)($b['text'] ?? ''), 'target' => (string)($b['target'] ?? 'en'), 'segment' => (string)($b['segment'] ?? ''), 'project' => (string)($b['project'] ?? ''), 'donor' => (string)($b['donor'] ?? '')];
    // enrichissements de contexte
    if ($f === 'report') {
        $e = DB::one('SELECT * FROM editions WHERE id=?', [(int)($b['edition_id'] ?? 0)]);
        if (!$e) { json_err('invalid', 'Édition inconnue', 422); }
        $ctx = ['edition' => $e, 'participations' => DB::all('SELECT k.name_fr, c.full_name, p.result, p.rank_final FROM participations p JOIN countries k ON k.id=p.country_id LEFT JOIN candidates c ON c.id=p.candidate_id WHERE p.edition_id=?', [$e['id']]),
            'visites_7j' => (int)DB::val('SELECT COALESCE(SUM(hits),0) FROM page_hits'), 'abonnes' => (int)DB::val('SELECT COUNT(*) FROM subscribers WHERE confirmed_at IS NOT NULL'), 'notes' => $in['text']];
        $in['text'] = json_encode($ctx, JSON_UNESCAPED_UNICODE);
    } elseif ($f === 'grant') {
        $p = DB::one('SELECT * FROM projects WHERE slug=?', [$in['project']]);
        $ctx = ['projet' => $p, 'reseau' => Content::stats(), 'editions' => DB::all('SELECT year, city, format, attendance, countries_count FROM editions ORDER BY year'), 'notes' => $in['text']];
        $in['text'] = json_encode($ctx, JSON_UNESCAPED_UNICODE);
    } elseif ($f === 'data_quality') {
        $rows = [];
        foreach (DB::all('SELECT iso2, name_fr, ambassador, structure, city, contact, status FROM countries WHERE deleted_at IS NULL ORDER BY name_fr') as $r) { $rows[] = implode(' | ', array_map('strval', $r)); }
        foreach (DB::all('SELECT c.full_name, c.stage_name, k.iso2 FROM candidates c JOIN countries k ON k.id=c.country_id WHERE c.deleted_at IS NULL ORDER BY k.iso2') as $r) { $rows[] = 'candidat | ' . implode(' | ', array_map('strval', $r)); }
        $in['text'] = implode("\n", $rows);
    } elseif ($f === 'text_analysis' && !empty($b['performance_id'])) {
        $p = DB::one('SELECT * FROM performances WHERE id=?', [(int)$b['performance_id']]);
        if (!$p || !$p['text_consent'] || !$p['text_body']) { json_err('consent', 'Aucun texte avec consentement de l\'auteur pour cette performance.', 403); }
        $in['text'] = $p['text_body'];
    } elseif ($f === 'jury_help' && !empty($b['performance_id'])) {
        $in['text'] = json_encode(Scoring::anomalies((int)$b['performance_id']), JSON_UNESCAPED_UNICODE);
    } elseif ($f === 'translate' && !empty($b['news_id'])) {
        $n = DB::one('SELECT * FROM news WHERE id=?', [(int)$b['news_id']]);
        if (!$n) { json_err('invalid', 'Article inconnu', 422); }
        $nid = admin_translate_news($n, $in['target']);
        if (!$nid) { json_err('exists', 'Traduction impossible (déjà existante ou erreur IA).', 409); }
        audit('ai_translate', 'news', $nid);
        json_out(['ok' => true, 'saved' => 'Traduction enregistrée en brouillon à relire', 'url' => aurl('/admin/e/news/' . $nid)]);
    }
    if (trim($in['text']) === '') { json_err('invalid', 'Texte ou notes requis', 422); }
    $r = Ai::feature($f, $in, 'fr');
    if (!$r['ok']) { json_err('ai', $r['error'] === 'budget' ? 'Budget IA atteint (voir Réglages).' : 'L\'API Anthropic a répondu par une erreur : ' . ($r['detail'] ?? ''), 502); }
    $out = ['ok' => true, 'text' => $r['text'], 'json' => Ai::extract_json($r['text'])];
    $save = (string)($b['save'] ?? '');
    if ($save === 'news' && $out['json'] && !empty($out['json']['title'])) {
        $j = $out['json'];
        $slug = slugify($j['title']);
        $n = 1; $base = $slug;
        while (DB::val('SELECT COUNT(*) FROM news WHERE slug=? AND lang=?', [$slug, $in['target']])) { $slug = $base . '-' . (++$n); }
        $id = DB::insert('news', ['lang' => $in['target'], 'slug' => $slug, 'title' => mb_substr($j['title'], 0, 250), 'excerpt' => $j['excerpt'] ?? '', 'body' => sanitize_html($j['html'] ?? ''), 'category' => isset($j['tags'][0]) ? $j['tags'][0] : null, 'status' => 'draft', 'ai_generated' => 1, 'created_at' => now()]);
        $out['saved'] = 'Brouillon créé'; $out['url'] = aurl('/admin/e/news/' . $id);
    }
    if ($save === 'campaign' && $out['json'] && !empty($out['json']['html'])) {
        $j = $out['json'];
        $id = DB::insert('campaigns', ['subject' => mb_substr($j['subject'] ?? 'Newsletter CASP', 0, 250), 'body_html' => sanitize_html($j['html']), 'lang' => $in['target'] ?: 'all', 'segment' => $in['segment'] ?: null, 'status' => 'draft', 'created_at' => now()]);
        $out['saved'] = 'Campagne créée en brouillon'; $out['url'] = aurl('/admin/e/campaigns/' . $id);
    }
    if ($save === 'analysis' && $out['json'] && !empty($b['performance_id'])) { DB::exec('UPDATE performances SET ai_summary=? WHERE id=?', [json_encode($out['json'], JSON_UNESCAPED_UNICODE), (int)$b['performance_id']]); $out['saved'] = 'Lecture assistée enregistrée sur la fiche'; }
    if ($save === 'issues' && $out['json'] && !empty($out['json']['issues'])) {
        foreach (array_slice($out['json']['issues'], 0, 40) as $i) { DB::insert('data_issues', ['entity' => (string)($i['entity'] ?? 'country'), 'issue' => mb_substr(($i['ref'] ?? '') . ' : ' . ($i['issue'] ?? '') . ' → ' . ($i['suggestion'] ?? ''), 0, 250), 'created_at' => now()]); }
        $out['saved'] = count($out['json']['issues']) . ' anomalie(s) ajoutée(s)';
    }
    audit('ai_' . $f, 'ai', null);
    json_out($out);
}

/* ---------- Newsletter, modération, candidatures ---------- */
function admin_newsletter()
{
    Auth::require_perm('comms');
    $subs = DB::all('SELECT * FROM subscribers ORDER BY id DESC LIMIT 200');
    $st = ['confirmed' => (int)DB::val('SELECT COUNT(*) FROM subscribers WHERE confirmed_at IS NOT NULL AND unsub_at IS NULL'), 'pending' => (int)DB::val('SELECT COUNT(*) FROM subscribers WHERE confirmed_at IS NULL'), 'unsub' => (int)DB::val('SELECT COUNT(*) FROM subscribers WHERE unsub_at IS NOT NULL')];
    $by = DB::all("SELECT lang, COUNT(*) AS n FROM subscribers WHERE confirmed_at IS NOT NULL AND unsub_at IS NULL GROUP BY lang");
    View::admin('admin/newsletter', ['subs' => $subs, 'st' => $st, 'by' => $by, 'camps' => DB::all('SELECT * FROM campaigns ORDER BY id DESC LIMIT 20'), 'smtp' => Mailer::configured()], 'Newsletter');
}

function admin_newsletter_action($action, $id = 0)
{
    Auth::require_perm('comms');
    Csrf::check();
    $id = (int)$id;
    if ($action === 'send') {
        $n = Tasks::start_campaign($id);
        admin_notice('ok', $n . ' destinataire(s) en file d\'envoi. Les envois partent par lots via la tâche cron.');
        if (setting('pseudo_cron', '1') === '1') { Tasks::process_campaigns(); }
    } elseif ($action === 'schedule') {
        DB::exec("UPDATE campaigns SET status='scheduled' WHERE id=? AND scheduled_at IS NOT NULL", [$id]);
        admin_notice('ok', 'Campagne planifiée.');
    } elseif ($action === 'test') {
        $c = DB::one('SELECT * FROM campaigns WHERE id=?', [$id]);
        list($ok, $err) = Mailer::send(Auth::user()['email'], '[TEST] ' . $c['subject'], Mailer::wrap($c['body_html'], site_url() . '/newsletter/unsub/test'));
        admin_notice($ok ? 'ok' : 'err', $ok ? 'Message de test envoyé à ' . Auth::user()['email'] : 'Échec : ' . $err);
    } elseif ($action === 'delete_sub') {
        DB::exec('DELETE FROM subscribers WHERE id=?', [$id]);
        admin_notice('ok', 'Abonné supprimé.');
    }
    audit('newsletter_' . $action, 'campaign', $id);
    redirect(aurl('/admin/newsletter'));
}

function admin_subscribers_csv()
{
    Auth::require_perm('comms');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="abonnes-casp.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['email', 'langue', 'préférences', 'confirmé le', 'désinscrit le']);
    foreach (DB::all('SELECT * FROM subscribers ORDER BY id') as $s) { fputcsv($o, [$s['email'], $s['lang'], $s['prefs'], $s['confirmed_at'], $s['unsub_at']]); }
    exit;
}

function admin_inbox()
{
    Auth::require_perm('moderate_light');
    View::admin('admin/inbox', [
        'chat' => Auth::can('moderate') ? DB::all("SELECT * FROM chat_messages WHERE status IN ('review','hidden') ORDER BY id DESC LIMIT 50") : [],
        'msgs' => DB::all('SELECT * FROM contact_messages ORDER BY id DESC LIMIT 60'),
        'apps' => DB::all('SELECT a.*, j.title AS job FROM applications a LEFT JOIN jobs j ON j.id=a.job_id ORDER BY a.id DESC LIMIT 60'),
    ], 'Messages et candidatures');
}

function admin_inbox_action($kind, $id, $action)
{
    Auth::require_perm('moderate_light');
    Csrf::check();
    $id = (int)$id;
    if ($kind === 'chat' && Auth::can('moderate')) {
        if ($action === 'approve') { DB::exec("UPDATE chat_messages SET status='ok' WHERE id=?", [$id]); }
        else { DB::exec("UPDATE chat_messages SET status='hidden' WHERE id=?", [$id]); }
    } elseif ($kind === 'msg') { DB::exec('UPDATE contact_messages SET status=? WHERE id=?', [$action === 'done' ? 'done' : 'new', $id]); }
    elseif ($kind === 'app') { DB::exec('UPDATE applications SET status=? WHERE id=?', [in_array($action, ['new', 'seen', 'accepted', 'rejected'], true) ? $action : 'seen', $id]); }
    audit('inbox_' . $kind . '_' . $action, $kind, $id);
    if (wants_json()) { json_out(['ok' => true]); }
    redirect(aurl('/admin/inbox'));
}

function admin_app_file($id)
{
    Auth::require_perm('moderate_light');
    $a = DB::one('SELECT file FROM applications WHERE id=?', [(int)$id]);
    $f = $a && $a['file'] ? ROOT . '/storage/docs/' . basename($a['file']) : null;
    if (!$f || !is_file($f)) { Router::not_found(); }
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($f) . '"');
    readfile($f);
    exit;
}

/* ---------- Réglages ---------- */
function admin_settings_groups()
{
    return [
        'Identité et contact' => [['site_name', 'text', 'Nom du site'], ['contact_email', 'text', 'E-mail de contact'], ['contact_phone', 'text', 'Téléphone'], ['contact_address', 'text', 'Adresse'], ['social_facebook', 'text', 'Lien Facebook'], ['social_youtube', 'text', 'Lien YouTube'], ['stat_members', 'text', 'Pays membres (chiffre clé)'], ['stat_entries', 'text', 'Entrées cumulées (chiffre clé)']],
        'Apparence et expérience' => [['cursor_enabled', 'check', 'Curseur plume et encre (traînée, sons)'], ['theme_default', 'select', 'Thème par défaut', ['dark', 'light']], ['maintenance', 'check', 'Mode maintenance (visiteurs bloqués)']],
        'Direct et compétition' => [['chat_open', 'check', 'Chat du direct ouvert'], ['public_vote', 'check', 'Prix du public ouvert'], ['predict_open', 'check', 'Pronostics ouverts'], ['publish_details', 'check', 'Publier la moyenne par critère'], ['reveal_delay_ms', 'text', 'Suspense avant révélation du score (ms)'], ['live_flash_ai', 'check', 'Flash de direct rédigé par l\'IA'], ['mod_words', 'textarea', 'Mots interdits dans le chat (séparés par des virgules)']],
        'Intelligence artificielle (API Anthropic)' => [['ai_enabled', 'check', 'IA activée'], ['ai_key', 'secret', 'Clé API Anthropic'], ['ai_model_fast', 'text', 'Modèle rapide (assistant, modération, flash)'], ['ai_model_quality', 'text', 'Modèle de qualité (rédaction, traduction)'], ['ai_budget_day', 'text', 'Plafond quotidien (jetons entrée + sortie, 0 = illimité)'], ['ai_budget_month', 'text', 'Plafond mensuel (jetons)'], ['ai_chat_hour', 'text', 'Messages de l\'assistant par visiteur et par heure'], ['mod_ai', 'check', 'Modération assistée par l\'IA'], ['faq_text', 'textarea', 'Connaissances supplémentaires pour l\'assistant (FAQ)']],
        'Assistant du site (chatbot) — API' => [['chat_enabled', 'check', 'Afficher l\'assistant sur le site (sans API joignable, il répond à partir des pages du site)'], ['ai_chat_provider', 'select', 'API utilisée par l\'assistant (repli automatique sur la clé Anthropic si présente)', Ai::provider_labels()], ['ai_chat_key', 'secret', 'Clé de cette API (inutile pour Anthropic, déjà saisie plus haut, et pour Ollama)'], ['ai_chat_model', 'text', 'Modèle (vide = modèle par défaut du fournisseur)'], ['ai_chat_base', 'text', 'URL de base de l\'API (Ollama distant ou API personnalisée ; vide = valeur par défaut)']],
        'E-mail' => [['mail_from', 'text', 'Adresse d\'expédition'], ['mail_from_name', 'text', 'Nom d\'expédition'], ['smtp_host', 'text', 'Serveur SMTP (vide = fonction mail() du serveur)'], ['smtp_port', 'text', 'Port'], ['smtp_secure', 'select', 'Sécurité', ['tls', 'ssl', 'none']], ['smtp_user', 'text', 'Identifiant SMTP'], ['smtp_pass', 'secret', 'Mot de passe SMTP'], ['mail_batch', 'text', 'Débit : e-mails par exécution du cron (chaque minute)']],
        'Système' => [['pseudo_cron', 'check', 'Pseudo-cron déclenché par les visites (si pas de vrai cron)']],
    ];
}

function admin_settings()
{
    Auth::require_perm('settings_basic');
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        Csrf::check();
        foreach (admin_settings_groups() as $g => $fields) {
            foreach ($fields as $f) {
                $k = $f[0];
                if ($f[1] === 'check') { set_setting($k, !empty($_POST[$k]) ? '1' : '0'); }
                elseif ($f[1] === 'secret') {
                    $v = trim((string)($_POST[$k] ?? ''));
                    if ($v !== '') { set_setting($k . '_enc', Secrets::enc($v)); }
                } elseif (isset($_POST[$k])) { set_setting($k, trim((string)$_POST[$k])); }
            }
        }
        if (!empty($_POST['gen_vapid'])) { Push::generate_keys(); }
        if (!setting('cron_key')) { set_setting('cron_key', bin2hex(random_bytes(16))); }
        audit('settings', 'settings', null);
        admin_notice('ok', 'Réglages enregistrés');
        redirect(aurl('/admin/settings'));
    }
    if (!setting('cron_key')) { set_setting('cron_key', bin2hex(random_bytes(16))); }
    View::admin('admin/settings', ['groups' => admin_settings_groups(), 'hasKey' => Ai::key() !== '', 'hasSmtp' => (bool)setting('smtp_pass_enc'), 'vapid' => Push::public_key()], 'Réglages');
}

function admin_test($what)
{
    Auth::require_perm('settings_basic');
    Csrf::check();
    if ($what === 'ai') {
        $r = Ai::test();
        json_out(['ok' => $r['ok'], 'message' => $r['ok'] ? 'Connexion à l\'API Anthropic réussie (réponse : ' . mb_substr($r['text'], 0, 40) . ')' : 'Échec : ' . ($r['error'] === 'disabled' ? 'IA désactivée ou clé absente' : ($r['detail'] ?? $r['error']))]);
    }
    if ($what === 'chat') {
        $r = Ai::test_chat();
        $name = Ai::PROVIDERS[$r['provider']][0];
        json_out(['ok' => $r['ok'], 'message' => $r['ok'] ? 'Assistant : connexion réussie à ' . $name . ' (réponse : ' . mb_substr($r['text'], 0, 40) . ')' : 'Assistant : échec avec ' . $name . ' — ' . ($r['error'] === 'disabled' ? 'IA désactivée, clé, modèle ou URL manquants' : ($r['detail'] ?? $r['error'])) . '. Le site répondra à partir de ses pages.']);
    }
    if ($what === 'mail') {
        list($ok, $err) = Mailer::send(Auth::user()['email'], 'Test e-mail CASP', Mailer::wrap('<p>Ce message confirme que l\'envoi d\'e-mails fonctionne.</p>'));
        json_out(['ok' => $ok, 'message' => $ok ? 'E-mail de test envoyé à ' . Auth::user()['email'] : 'Échec : ' . $err]);
    }
    if ($what === 'push') {
        Push::queue('news', 'CASP', 'Notification de test', '/');
        $n = Tasks::process_queue();
        json_out(['ok' => true, 'message' => 'Notification de test envoyée à ' . (int)DB::val('SELECT COUNT(*) FROM push_subs') . ' appareil(s).']);
    }
    json_err('not_found', 'Test inconnu', 404);
}

/* ---------- Import, export, sauvegardes, système ---------- */
function admin_data()
{
    Auth::require_perm('network');
    $rep = $_SESSION['import_report'] ?? null;
    unset($_SESSION['import_report']);
    View::admin('admin/data', ['report' => $rep, 'issues' => DB::all("SELECT * FROM data_issues WHERE status='open' ORDER BY id DESC LIMIT 80"), 'backups' => Auth::can('settings_basic') ? array_map(function ($f) { return ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)]; }, array_reverse(glob(ROOT . '/storage/backups/casp-*.zip') ?: [])) : []], 'Données, import et sauvegardes');
}

function admin_data_action($action)
{
    Csrf::check();
    switch ($action) {
        case 'import':
            Auth::require_perm('network');
            if (empty($_FILES['xlsx']) || $_FILES['xlsx']['error'] !== UPLOAD_ERR_OK || !preg_match('/\.xlsx$/i', $_FILES['xlsx']['name'])) { admin_notice('err', 'Déposez un fichier .xlsx.'); break; }
            try { $_SESSION['import_report'] = Importer::import_xlsx($_FILES['xlsx']['tmp_name']); admin_notice('ok', 'Import terminé : voir le rapport.'); }
            catch (Throwable $e) { log_error('import: ' . $e->getMessage()); admin_notice('err', 'Import impossible : ' . $e->getMessage()); }
            break;
        case 'detect':
            Auth::require_perm('network');
            Importer::detect_issues();
            admin_notice('ok', 'Contrôle de qualité effectué.');
            break;
        case 'backup':
            Auth::require_perm('settings_basic');
            $f = Backup::create();
            admin_notice($f ? 'ok' : 'err', $f ? 'Sauvegarde créée : ' . basename($f) : 'Sauvegarde impossible (extension zip ou droits sur storage/backups).');
            break;
        case 'restore':
            Auth::require_perm('users');
            $name = basename((string)input('name', ''));
            $path = ROOT . '/storage/backups/' . $name;
            if (!preg_match('/^casp-[\d-]+\.zip$/', $name) || !is_file($path)) { admin_notice('err', 'Sauvegarde introuvable.'); break; }
            $e = Backup::restore($path);
            admin_notice($e ? 'err' : 'ok', $e ?: 'Sauvegarde restaurée. Reconnectez-vous si nécessaire.');
            break;
        case 'delete_backup':
            Auth::require_perm('settings_basic');
            $name = basename((string)input('name', ''));
            if (preg_match('/^casp-[\d-]+\.zip$/', $name)) { @unlink(ROOT . '/storage/backups/' . $name); }
            admin_notice('ok', 'Sauvegarde supprimée.');
            break;
        case 'issue':
            Auth::require_perm('network');
            DB::exec("UPDATE data_issues SET status='closed' WHERE id=?", [(int)input('id', 0)]);
            break;
    }
    audit('data_' . $action, 'data', null);
    redirect(aurl('/admin/data'));
}

function admin_export_xlsx()
{
    Auth::require_perm('network');
    $tmp = tempnam(sys_get_temp_dir(), 'casp');
    if (!Importer::export_xlsx($tmp)) { exit('Export impossible (extension zip)'); }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="casp-donnees-' . gmdate('Y-m-d') . '.xlsx"');
    readfile($tmp);
    @unlink($tmp);
    exit;
}

function admin_backup_download($name)
{
    Auth::require_perm('settings_basic');
    $name = basename($name);
    $p = ROOT . '/storage/backups/' . $name;
    if (!preg_match('/^casp-[\d-]+\.zip$/', $name) || !is_file($p)) { Router::not_found(); }
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . filesize($p));
    readfile($p);
    exit;
}

function admin_diagnostics()
{
    $chk = [];
    $add = function ($label, $ok, $detail = '', $level = 'err') use (&$chk) { $chk[] = ['label' => $label, 'ok' => (bool)$ok, 'detail' => $detail, 'level' => $level]; };
    $add('PHP ≥ 8.1', version_compare(PHP_VERSION, '8.1.0', '>='), PHP_VERSION);
    foreach (['pdo_mysql' => 'warn', 'curl' => 'err', 'mbstring' => 'err', 'openssl' => 'err', 'sodium' => 'err', 'fileinfo' => 'warn', 'zip' => 'err', 'gd' => 'warn', 'intl' => 'warn', 'simplexml' => 'err'] as $ext => $lvl) {
        if ($ext === 'pdo_mysql' && DB::driver() === 'sqlite') { continue; }
        $add('Extension ' . $ext, extension_loaded($ext), '', $lvl);
    }
    foreach ([ROOT . '/storage', ROOT . '/storage/logs', ROOT . '/storage/backups', PUB . '/cache', PUB . '/uploads', ROOT . '/config'] as $d) { $add('Écriture : ' . str_replace(ROOT, '', $d), is_dir($d) && is_writable($d), $d); }
    $add('Base de données', (bool)DB::val('SELECT 1'), DB::driver());
    $add('Snapshots du direct', is_file(PUB . '/cache/live.json'), is_file(PUB . '/cache/live.json') ? gmdate('H:i:s', filemtime(PUB . '/cache/live.json')) . ' UTC' : 'absent');
    $add('Courbe elliptique P-256 (Web Push)', (bool)@openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]), '');
    $add('Clés VAPID', Push::public_key() !== '', '', 'warn');
    $add('Clé Anthropic', Ai::key() !== '', '', 'warn');
    $add('E-mail configuré', Mailer::configured(), '', 'warn');
    $cl = setting('cron_last', '');
    $add('Tâche cron active (dernière < 5 min)', $cl && strtotime($cl . ' UTC') > time() - 300, $cl ?: 'jamais', 'warn');
    $add('HTTPS', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'), '', 'warn');
    $add('install.php supprimé', !is_file(PUB . '/install.php'), 'À supprimer après installation', 'warn');
    $add('Dossier config/ non lisible par le web', true, 'À tester : ouvrir /config/config.php doit renvoyer 403/404', 'warn');
    return $chk;
}

function admin_system()
{
    Auth::require_perm('settings_basic');
    $log = ROOT . '/storage/logs/app.log';
    $tail = is_file($log) ? implode("\n", array_slice(file($log, FILE_IGNORE_NEW_LINES) ?: [], -40)) : '';
    View::admin('admin/system', ['chk' => admin_diagnostics(), 'tail' => $tail, 'info' => ['version' => CASP_VERSION, 'php' => PHP_VERSION, 'db' => DB::driver(), 'disk' => @disk_free_space(ROOT) ? human_bytes(disk_free_space(ROOT)) : '?', 'cron_last' => setting('cron_last', 'jamais'), 'queue' => (int)DB::val("SELECT COUNT(*) FROM jobs_queue WHERE status='queued'"), 'cron_key' => setting('cron_key', '')]], 'Système');
}

function admin_system_action($a)
{
    Auth::require_perm('settings_basic');
    Csrf::check();
    if ($a === 'snapshots') { Snapshot::publish(); admin_notice('ok', 'Snapshots régénérés.'); }
    if ($a === 'worker') { $r = Tasks::worker(); admin_notice('ok', 'Worker exécuté : ' . json_encode($r)); }
    if ($a === 'housekeeping') { Tasks::housekeeping(); admin_notice('ok', 'Nettoyage effectué.'); }
    redirect(aurl('/admin/system'));
}

function admin_audit()
{
    Auth::require_perm('audit');
    $page = max(1, (int)input('page', 1));
    $rows = DB::all('SELECT a.*, u.name FROM audit_log a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 50 OFFSET ' . (($page - 1) * 50));
    View::admin('admin/audit', ['rows' => $rows, 'page' => $page, 'more' => count($rows) === 50], 'Journal d\'audit');
}

/* ---------- Suivi des campagnes (public) ---------- */
function nl_open($cid)
{
    DB::exec('UPDATE campaigns SET opens = opens + 1 WHERE id=?', [(int)$cid]);
    header('Content-Type: image/gif');
    header('Cache-Control: no-store');
    echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
    exit;
}

function nl_click($cid)
{
    $u = (string)input('u', '');
    $s = (string)input('s', '');
    $expect = substr(hash_hmac('sha256', (int)$cid . $u, cfg('app_key', 'k')), 0, 16);
    $url = base64_decode(strtr($u, '-_', '+/'));
    if (!hash_equals($expect, $s) || !preg_match('#^https?://#', $url)) { Router::not_found(); }
    DB::exec('UPDATE campaigns SET clicks = clicks + 1 WHERE id=?', [(int)$cid]);
    redirect($url);
}


/* ---------- Configuration guidée (clé IA, newsletter, push, cron, identité) ---------- */
function admin_setup_status()
{
    $cl = setting('cron_last', '');
    return [
        ['ai', 'Intelligence artificielle (clé API Anthropic)', Ai::key() !== ''],
        ['mail', 'Newsletter et e-mails (expéditeur, SMTP)', (bool)setting('smtp_host') && (bool)setting('mail_from')],
        ['push', 'Notifications push', Push::public_key() !== ''],
        ['cron', 'Tâches planifiées', ($cl && strtotime($cl . ' UTC') > time() - 600) || setting('pseudo_cron', '1') === '1'],
        ['identity', 'Identité et contacts du site', (bool)setting('contact_email') && (bool)setting('site_name')],
    ];
}

function admin_setup()
{
    Auth::require_perm('settings_basic');
    if (!setting('cron_key')) { set_setting('cron_key', bin2hex(random_bytes(16))); }
    if (Push::public_key() === '' && function_exists('openssl_pkey_new')) { try { Push::generate_keys(); } catch (Throwable $e) { log_error('vapid: ' . $e->getMessage()); } }
    View::admin('admin/setup', ['status' => admin_setup_status(), 'hasKey' => Ai::key() !== '', 'hasSmtp' => (bool)setting('smtp_pass_enc'), 'vapid' => Push::public_key(), 'cron_key' => setting('cron_key'), 'cron_last' => setting('cron_last', ''),
        'php' => (PHP_BINARY && strpos(PHP_BINARY, 'php') !== false) ? PHP_BINARY : '/usr/local/bin/php', 'done' => setting('setup_done', '0') === '1'], 'Configuration guidée');
}

function admin_setup_save($section)
{
    Auth::require_perm('settings_basic');
    Csrf::check();
    $text = [
        'ai' => ['ai_model_fast', 'ai_model_quality', 'ai_budget_day', 'ai_budget_month', 'ai_chat_hour'],
        'mail' => ['mail_from_name', 'mail_from', 'mail_reply_to', 'smtp_host', 'smtp_port', 'smtp_secure', 'smtp_user', 'mail_batch', 'newsletter_footer'],
        'identity' => ['site_name', 'contact_email', 'contact_phone', 'contact_address', 'social_facebook', 'social_youtube', 'stat_members', 'stat_entries'],
    ];
    $checks = ['ai' => ['ai_enabled', 'mod_ai'], 'cron' => ['pseudo_cron']];
    $msg = 'Enregistré';
    if (!isset($text[$section]) && !isset($checks[$section]) && !in_array($section, ['push', 'done'], true)) { json_err('not_found', 'Section inconnue', 404); }
    foreach ($text[$section] ?? [] as $k) { if (isset($_POST[$k])) { set_setting($k, trim((string)$_POST[$k])); } }
    foreach ($checks[$section] ?? [] as $k) { set_setting($k, !empty($_POST[$k]) ? '1' : '0'); }
    if ($section === 'ai') {
        $v = trim((string)($_POST['ai_key'] ?? ''));
        if (!empty($_POST['ai_key_clear'])) { set_setting('ai_key_enc', ''); $msg = 'Clé supprimée'; }
        elseif ($v !== '') { set_setting('ai_key_enc', Secrets::enc($v)); }
    }
    if ($section === 'mail') {
        $v = (string)($_POST['smtp_pass'] ?? '');
        if ($v !== '') { set_setting('smtp_pass_enc', Secrets::enc($v)); }
    }
    if ($section === 'push') { $msg = Push::generate_keys() ? 'Clés de notification générées' : 'Génération impossible (extension openssl / courbe P-256)'; }
    if ($section === 'done') { set_setting('setup_done', '1'); $msg = 'Configuration terminée'; }
    audit('setup_' . $section, 'settings', null);
    if (wants_json()) { json_out(['ok' => true, 'message' => $msg]); }
    admin_notice('ok', $msg);
    redirect(aurl($section === 'done' ? '/admin' : '/admin/setup'));
}
