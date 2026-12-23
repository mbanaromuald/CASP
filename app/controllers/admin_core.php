<?php
function admin_entities()
{
    static $E = null;
    if ($E !== null) { return $E; }
    $yn = ['0', '1'];
    $E = [
        'countries' => ['label' => 'Pays', 'perm' => 'network', 'own' => 'id', 'soft' => true, 'order' => 'name_fr', 'search' => ['name_fr', 'name_en', 'iso2', 'ambassador'],
            'cols' => ['iso2' => 'Code', 'name_fr' => 'Pays', 'region' => 'Région', 'status' => 'Statut', 'ambassador' => 'Ambassadeur', 'verification' => 'Vérif.'],
            'fields' => [['iso2', 'text', 'Code ISO (2 lettres)', ['req' => 1]], ['name_fr', 'text', 'Nom (FR)', ['req' => 1]], ['name_en', 'text', 'Nom (EN)'], ['region', 'select', 'Région', ['opts' => ['ouest', 'centrale', 'est', 'nord', 'australe']]],
                ['status', 'select', 'Statut', ['opts' => ['member', 'participant', 'observer', 'prospect']]], ['verification', 'select', 'Vérification', ['opts' => ['todo', 'review', 'verified']]],
                ['ambassador', 'text', 'Ambassadeur'], ['amb_role', 'text', 'Rôle / titre'], ['amb_bio', 'textarea', 'Bio de l\'ambassadeur'], ['amb_photo', 'image', 'Photo'], ['structure', 'text', 'Structure partenaire'],
                ['legal_status', 'text', 'Statut juridique'], ['city', 'text', 'Ville'], ['contact', 'text', 'Contact']]],
        'candidates' => ['label' => 'Slameurs', 'perm' => 'network', 'own' => 'country_id', 'soft' => true, 'order' => 'full_name', 'search' => ['full_name', 'stage_name'],
            'cols' => ['full_name' => 'Nom', 'stage_name' => 'Nom de scène', 'country_id' => 'Pays', 'verification' => 'Vérif.', 'ai_consent' => 'Consentement IA'],
            'fields' => [['country_id', 'country', 'Pays', ['req' => 1]], ['full_name', 'text', 'Nom complet', ['req' => 1]], ['stage_name', 'text', 'Nom de scène'], ['bio', 'textarea', 'Biographie'], ['photo', 'image', 'Photo'], ['video_url', 'text', 'Vidéo (URL YouTube)'],
                ['ai_consent', 'check', 'Consentement enregistré : texte publiable et analysable par l\'IA'], ['verification', 'select', 'Vérification', ['opts' => ['todo', 'review', 'verified']]]]],
        'editions' => ['label' => 'Éditions', 'perm' => 'competition', 'order' => 'year DESC', 'search' => ['city', 'host_country'], 'after' => 'snapshot',
            'cols' => ['year' => 'Année', 'city' => 'Ville', 'format' => 'Format', 'status' => 'Statut', 'attendance' => 'Entrées'],
            'fields' => [['year', 'number', 'Année', ['req' => 1]], ['title', 'text', 'Titre'], ['city', 'text', 'Ville', ['req' => 1]], ['host_country', 'text', 'Pays hôte'], ['format', 'select', 'Format', ['opts' => ['onsite', 'hybrid', 'online']]],
                ['status', 'select', 'Statut', ['opts' => ['draft', 'upcoming', 'live', 'finished']]], ['starts_at', 'datetime', 'Début (UTC)'], ['ends_at', 'datetime', 'Fin (UTC)'], ['dates_label', 'text', 'Dates (texte libre)'], ['countries_count', 'number', 'Nombre de pays'],
                ['attendance', 'number', 'Entrées'], ['attendance_basis', 'text', 'Base de mesure des entrées'], ['description_fr', 'textarea', 'Description (FR)'], ['description_en', 'textarea', 'Description (EN)']]],
        'participations' => ['label' => 'Participations et résultats', 'perm' => 'network', 'order' => 'edition_id DESC, rank_final', 'search' => ['result'],
            'cols' => ['edition_id' => 'Édition', 'country_id' => 'Pays', 'candidate_id' => 'Slameur', 'rank_final' => 'Rang', 'result' => 'Résultat'],
            'fields' => [['edition_id', 'edition', 'Édition', ['req' => 1]], ['country_id', 'country', 'Pays', ['req' => 1]], ['candidate_id', 'candidate', 'Slameur'], ['rank_final', 'number', 'Rang final'], ['result', 'text', 'Résultat']]],
        'rounds' => ['label' => 'Tours', 'perm' => 'competition_light', 'order' => 'edition_id DESC, position', 'after' => 'snapshot', 'search' => ['label'],
            'cols' => ['edition_id' => 'Édition', 'label' => 'Tour', 'kind' => 'Type', 'position' => 'Ordre', 'qualify' => 'Qualifiés', 'status' => 'Statut'],
            'fields' => [['edition_id', 'edition', 'Édition', ['req' => 1]], ['label', 'text', 'Libellé', ['req' => 1]], ['kind', 'select', 'Type', ['opts' => ['group', 'r16', 'r8', 'quarter', 'semi', 'final']]], ['position', 'number', 'Ordre'], ['qualify', 'number', 'Nombre de qualifiés'],
                ['status', 'select', 'Statut', ['opts' => ['planned', 'open', 'done']]], ['rule_json', 'textarea', 'Règles (JSON : max_sec, grace_sec, penalty_per_10s, drop_extremes, min_jurors_for_drop)']]],
        'criteria' => ['label' => 'Critères de notation', 'perm' => 'competition', 'order' => 'position', 'after' => 'snapshot',
            'cols' => ['name_fr' => 'Critère', 'weight' => 'Poids', 'max_value' => 'Max', 'position' => 'Ordre', 'active' => 'Actif'],
            'fields' => [['name_fr', 'text', 'Nom (FR)', ['req' => 1]], ['name_en', 'text', 'Nom (EN)'], ['weight', 'number', 'Poids', ['step' => '0.1']], ['max_value', 'number', 'Valeur maximale', ['step' => '0.5']], ['position', 'number', 'Ordre'], ['active', 'check', 'Actif']]],
        'jurors' => ['label' => 'Jurés', 'perm' => 'competition', 'order' => 'edition_id DESC, id', 'search' => ['name'],
            'cols' => ['name' => 'Nom', 'edition_id' => 'Édition', 'country_id' => 'Pays (conflit)', 'user_id' => 'Compte', 'active' => 'Actif'],
            'fields' => [['name', 'text', 'Nom', ['req' => 1]], ['edition_id', 'edition', 'Édition', ['req' => 1]], ['country_id', 'country', 'Pays du juré (pas de notation de son pays)'], ['user_id', 'user', 'Compte utilisateur'], ['active', 'check', 'Actif']]],
        'performances' => ['label' => 'Passages', 'perm' => 'competition_light', 'order' => 'round_id DESC, stage_order', 'after' => 'snapshot', 'search' => [],
            'cols' => ['round_id' => 'Tour', 'stage_order' => 'N°', 'candidate_id' => 'Slameur', 'grp' => 'Poule', 'status' => 'Statut', 'final_score' => 'Score'],
            'fields' => [['round_id', 'round', 'Tour', ['req' => 1]], ['candidate_id', 'candidate', 'Slameur', ['req' => 1]], ['grp', 'text', 'Poule'], ['stage_order', 'number', 'Ordre de passage'], ['scheduled_at', 'datetime', 'Heure prévue (UTC)'],
                ['video_ref', 'text', 'Vidéo (URL YouTube)'], ['text_body', 'textarea', 'Texte du poème (si consentement)'], ['text_consent', 'check', 'Consentement auteur : publication et analyse IA']]],
        'streams' => ['label' => 'Flux vidéo', 'perm' => 'live', 'order' => 'id DESC', 'after' => 'snapshot', 'search' => ['title'],
            'cols' => ['title' => 'Titre', 'provider' => 'Fournisseur', 'scene' => 'Scène', 'starts_at' => 'Début', 'active' => 'En direct'],
            'fields' => [['title', 'text', 'Titre', ['req' => 1]], ['provider', 'select', 'Fournisseur', ['opts' => ['youtube', 'facebook', 'hls']]], ['ref', 'text', 'Identifiant YouTube / URL du flux', ['req' => 1]], ['audio_ref', 'text', 'Flux audio seul (URL .mp3/.m3u8, optionnel)'],
                ['scene', 'text', 'Scène / salle'], ['starts_at', 'datetime', 'Début prévu (UTC)'], ['replay_ref', 'text', 'Replay (URL YouTube)'], ['edition_id', 'edition', 'Édition'], ['active', 'check', 'Diffusion active']]],
        'schedule_items' => ['label' => 'Programme', 'perm' => 'competition_light', 'order' => 'starts_at', 'search' => ['title', 'location'],
            'cols' => ['starts_at' => 'Début (UTC)', 'title' => 'Titre', 'kind' => 'Type', 'location' => 'Lieu'],
            'fields' => [['edition_id', 'edition', 'Édition', ['req' => 1]], ['title', 'text', 'Titre', ['req' => 1]], ['kind', 'select', 'Type', ['opts' => ['slam', 'concert', 'atelier', 'panel', 'expo', 'foire', 'autre']]], ['starts_at', 'datetime', 'Début (UTC)', ['req' => 1]], ['ends_at', 'datetime', 'Fin (UTC)'], ['location', 'text', 'Lieu'], ['description', 'textarea', 'Description']]],
        'news' => ['label' => 'Actualités', 'perm' => 'content', 'order' => 'id DESC', 'search' => ['title', 'category'], 'ai' => 'news',
            'cols' => ['title' => 'Titre', 'lang' => 'Langue', 'status' => 'Statut', 'published_at' => 'Publication', 'ai_generated' => 'IA'],
            'fields' => [['title', 'text', 'Titre', ['req' => 1]], ['slug', 'text', 'Adresse (slug, auto si vide)'], ['lang', 'select', 'Langue', ['opts' => ['fr', 'en', 'pt', 'ar']]], ['category', 'text', 'Catégorie'], ['status', 'select', 'Statut', ['opts' => ['draft', 'review', 'published']]],
                ['published_at', 'datetime', 'Publication (UTC, planifiable)'], ['excerpt', 'textarea', 'Chapô'], ['body', 'html', 'Contenu (HTML)'], ['cover', 'image', 'Image de une'], ['ai_generated', 'check', 'Contenu généré avec l\'IA (étiquette publique)']]],
        'pages' => ['label' => 'Pages et textes', 'perm' => 'content', 'order' => 'slug', 'search' => ['slug', 'title_fr'],
            'cols' => ['slug' => 'Adresse', 'title_fr' => 'Titre'],
            'fields' => [['slug', 'text', 'Adresse (slug)', ['req' => 1]], ['title_fr', 'text', 'Titre (FR)', ['req' => 1]], ['title_en', 'text', 'Titre (EN)'], ['body_fr', 'html', 'Contenu (FR)'], ['body_en', 'html', 'Contenu (EN)']]],
        'projects' => ['label' => 'Projets', 'perm' => 'content', 'order' => 'position', 'search' => ['title_fr'], 'cols' => ['title_fr' => 'Titre', 'kind' => 'Type', 'donors' => 'Bailleurs', 'status' => 'État'],
            'fields' => [['slug', 'text', 'Adresse (slug)', ['req' => 1]], ['kind', 'select', 'Type', ['opts' => ['culture', 'trame']]], ['title_fr', 'text', 'Titre (FR)', ['req' => 1]], ['title_en', 'text', 'Titre (EN)'], ['body_fr', 'textarea', 'Description (FR)'], ['body_en', 'textarea', 'Description (EN)'],
                ['donors', 'text', 'Bailleurs visés'], ['budget', 'text', 'Budget'], ['status', 'text', 'État du dossier'], ['position', 'number', 'Ordre']]],
        'partners' => ['label' => 'Partenaires', 'perm' => 'content', 'order' => 'position', 'search' => ['name'], 'cols' => ['name' => 'Nom', 'kind' => 'Type', 'url' => 'Site'],
            'fields' => [['name', 'text', 'Nom', ['req' => 1]], ['kind', 'text', 'Type'], ['url', 'text', 'Site web'], ['description', 'textarea', 'Description'], ['logo', 'image', 'Logo'], ['position', 'number', 'Ordre']]],
        'team' => ['label' => 'Équipe', 'perm' => 'team', 'order' => 'level, position', 'search' => ['name', 'role'], 'cols' => ['name' => 'Nom', 'role' => 'Fonction', 'level' => 'Niveau'],
            'fields' => [['name', 'text', 'Nom', ['req' => 1]], ['role', 'text', 'Fonction'], ['level', 'select', 'Niveau (1 bureau, 2 équipe)', ['opts' => ['1', '2']]], ['bio', 'textarea', 'Description'], ['photo', 'image', 'Photo'], ['position', 'number', 'Ordre']]],
        'jobs' => ['label' => 'Offres de poste', 'perm' => 'team', 'order' => 'id DESC', 'search' => ['title'], 'cols' => ['title' => 'Poste', 'status' => 'État'],
            'fields' => [['title', 'text', 'Intitulé', ['req' => 1]], ['description', 'textarea', 'Description'], ['status', 'select', 'État', ['opts' => ['open', 'closed']]]]],
        'campaigns' => ['label' => 'Campagnes newsletter', 'perm' => 'comms', 'order' => 'id DESC', 'search' => ['subject'], 'ai' => 'campaign',
            'cols' => ['subject' => 'Objet', 'lang' => 'Langue', 'status' => 'Statut', 'sent' => 'Envoyés', 'total' => 'Total', 'scheduled_at' => 'Planifiée'],
            'fields' => [['subject', 'text', 'Objet', ['req' => 1]], ['lang', 'select', 'Langue cible', ['opts' => ['all', 'fr', 'en', 'pt', 'ar']]], ['segment', 'text', 'Segment : code pays ISO (ex. sn), vide = tous'], ['scheduled_at', 'datetime', 'Envoi planifié (UTC, optionnel)'], ['body_html', 'html', 'Contenu (HTML)', ['req' => 1]]]],
        'users' => ['label' => 'Utilisateurs', 'perm' => 'users', 'order' => 'id', 'search' => ['email', 'name'], 'cols' => ['name' => 'Nom', 'email' => 'E-mail', 'role' => 'Rôle', 'active' => 'Actif', 'last_login' => 'Dernière connexion'],
            'fields' => [['name', 'text', 'Nom', ['req' => 1]], ['email', 'text', 'E-mail', ['req' => 1]], ['role', 'select', 'Rôle', ['opts' => ['superadmin', 'admin', 'com', 'regie', 'jury', 'ambassador', 'moderator']]], ['country_id', 'country', 'Pays (ambassadeur / jury)'],
                ['pass', 'password', 'Mot de passe (laisser vide pour ne pas changer)'], ['active', 'check', 'Compte actif']]],
        'media' => ['label' => 'Médiathèque', 'perm' => 'content', 'order' => 'id DESC', 'search' => ['title', 'album'], 'cols' => ['path' => 'Fichier', 'title' => 'Titre', 'album' => 'Album'],
            'fields' => [['path', 'image', 'Image', ['req' => 1]], ['title', 'text', 'Titre'], ['alt', 'text', 'Texte alternatif'], ['album', 'text', 'Album']]],
    ];
    return $E;
}

function admin_lookup($type)
{
    static $c = [];
    if (isset($c[$type])) { return $c[$type]; }
    $m = [];
    switch ($type) {
        case 'country': foreach (DB::all('SELECT id, name_fr FROM countries WHERE deleted_at IS NULL ORDER BY name_fr') as $r) { $m[$r['id']] = $r['name_fr']; } break;
        case 'edition': foreach (DB::all('SELECT id, year FROM editions ORDER BY year DESC') as $r) { $m[$r['id']] = 'CASP ' . $r['year']; } break;
        case 'candidate': foreach (DB::all('SELECT c.id, c.stage_name, c.full_name, k.iso2 FROM candidates c JOIN countries k ON k.id=c.country_id WHERE c.deleted_at IS NULL ORDER BY c.full_name') as $r) { $m[$r['id']] = ($r['stage_name'] ?: $r['full_name']) . ' (' . strtoupper($r['iso2']) . ')'; } break;
        case 'round': foreach (DB::all('SELECT r.id, r.label, e.year FROM rounds r JOIN editions e ON e.id=r.edition_id ORDER BY e.year DESC, r.position') as $r) { $m[$r['id']] = $r['year'] . ' — ' . $r['label']; } break;
        case 'user': foreach (DB::all('SELECT id, name FROM users ORDER BY name') as $r) { $m[$r['id']] = $r['name']; } break;
    }
    return $c[$type] = $m;
}

function admin_ent($name)
{
    $E = admin_entities();
    if (!isset($E[$name])) { Router::not_found(); }
    $e = $E[$name];
    $e['name'] = $name;
    if (Auth::role() === 'ambassador' && !empty($e['own'])) { Auth::require_perm('own_country'); }
    else { Auth::require_perm($e['perm']); }
    return $e;
}

function admin_own_where($e)
{ // restriction ambassadeur : uniquement son pays
    if (Auth::role() !== 'ambassador') { return ['', []]; }
    $cid = (int)(Auth::user()['country_id'] ?? 0);
    return [' AND ' . $e['own'] . ' = ?', [$cid]];
}

function admin_entity_list($name)
{
    $e = admin_ent($name);
    $q = trim((string)input('q', ''));
    $page = max(1, (int)input('page', 1));
    $per = 25;
    $where = ' WHERE 1=1';
    $p = [];
    if (!empty($e['soft'])) { $where .= ' AND deleted_at IS NULL'; }
    if ($q !== '' && !empty($e['search'])) {
        $parts = [];
        foreach ($e['search'] as $c) { $parts[] = $c . ' LIKE ?'; $p[] = '%' . $q . '%'; }
        $where .= ' AND (' . implode(' OR ', $parts) . ')';
    }
    list($ow, $op) = admin_own_where($e);
    $where .= $ow; $p = array_merge($p, $op);
    $total = (int)DB::val('SELECT COUNT(*) FROM ' . $name . $where, $p);
    $rows = DB::all('SELECT * FROM ' . $name . $where . ' ORDER BY ' . $e['order'] . ' LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), $p);
    View::admin('admin/entity_list', ['e' => $e, 'rows' => $rows, 'q' => $q, 'page' => $page, 'pages' => max(1, (int)ceil($total / $per)), 'total' => $total], $e['label']);
}

function admin_entity_form($name, $id = null)
{
    $e = admin_ent($name);
    $row = [];
    if ($id) {
        list($ow, $op) = admin_own_where($e);
        $row = DB::one('SELECT * FROM ' . $name . ' WHERE id=?' . $ow, array_merge([(int)$id], $op));
        if (!$row) { Router::not_found(); }
    } elseif (Auth::role() === 'ambassador') { http_response_code(403); exit('Création non autorisée pour ce rôle'); }
    View::admin('admin/entity_form', ['e' => $e, 'row' => $row], ($id ? 'Modifier' : 'Nouveau') . ' — ' . $e['label']);
}

function admin_entity_save($name)
{
    $e = admin_ent($name);
    Csrf::check();
    $id = (int)input('id', 0);
    $old = [];
    if ($id) {
        list($ow, $op) = admin_own_where($e);
        $old = DB::one('SELECT * FROM ' . $name . ' WHERE id=?' . $ow, array_merge([$id], $op));
        if (!$old) { Router::not_found(); }
    }
    $data = [];
    $errors = [];
    foreach ($e['fields'] as $f) {
        list($col, $type, $label) = $f;
        $opts = $f[3] ?? [];
        if (Auth::role() === 'ambassador' && in_array($col, ['status', 'region', 'verification', 'iso2', 'name_fr', 'name_en'], true)) { continue; }
        $v = $_POST[$col] ?? null;
        switch ($type) {
            case 'check': $data[$col] = !empty($v) ? 1 : 0; break;
            case 'number': $data[$col] = ($v === null || $v === '') ? null : (strpos((string)$v, '.') !== false ? (float)$v : (int)$v); break;
            case 'datetime':
                $v = trim((string)$v);
                $ts = $v !== '' ? strtotime(str_replace('T', ' ', $v) . ' UTC') : false;
                $data[$col] = $ts ? gmdate('Y-m-d H:i:s', $ts) : null;
                break;
            case 'html': $data[$col] = sanitize_html((string)$v); break;
            case 'image':
                $up = upload_image('f_' . $col);
                if ($up) { $data[$col] = $up; } elseif ($id) { $data[$col] = $old[$col]; } else { $data[$col] = null; }
                break;
            case 'password':
                if ($v !== null && $v !== '') {
                    if (mb_strlen($v) < 10) { $errors[] = 'Mot de passe : 10 caractères minimum'; } else { $data['pass'] = Auth::hash($v); }
                }
                break;
            case 'country': case 'edition': case 'candidate': case 'round': case 'user': $data[$col] = ($v === null || $v === '') ? null : (int)$v; break;
            default: $data[$col] = ($v === null || trim((string)$v) === '') ? null : trim((string)$v);
        }
        if (!empty($opts['req']) && ($data[$col] ?? null) === null && $type !== 'password' && $type !== 'image') { $errors[] = $label . ' est obligatoire'; }
        if ($type === 'image' && !empty($opts['req']) && empty($data[$col])) { $errors[] = $label . ' est obligatoire'; }
    }
    if ($name === 'users' && !$id && empty($data['pass'])) { $errors[] = 'Mot de passe obligatoire pour un nouvel utilisateur'; }
    if ($name === 'users' && isset($data['email'])) { $data['email'] = mb_strtolower($data['email']); if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) { $errors[] = 'E-mail invalide'; } }
    if ($name === 'countries' && isset($data['iso2'])) { $data['iso2'] = strtolower($data['iso2']); }
    if ($name === 'news') {
        if (empty($data['slug'])) { $data['slug'] = slugify($data['title']); } else { $data['slug'] = slugify($data['slug']); }
        if ($data['status'] === 'published' && empty($data['published_at'])) { $data['published_at'] = now(); }
        if (!$id) { $data['created_at'] = now(); }
    }
    if ($name === 'rounds' && !empty($data['rule_json']) && json_decode($data['rule_json'], true) === null) { $errors[] = 'Règles : JSON invalide'; }
    if ($name === 'users' && $id === Auth::id() && isset($data['role']) && $data['role'] !== 'superadmin' && Auth::role() === 'superadmin') { $errors[] = 'Vous ne pouvez pas retirer votre propre rôle de super-administrateur'; }
    if ($name === 'campaigns' && !$id) { $data['created_at'] = now(); }
    if ($errors) {
        $_SESSION['flash_admin'] = ['err', implode(' · ', $errors)];
        redirect(aurl('/admin/e/' . $name . ($id ? '/' . $id : '/new')));
    }
    try {
        if ($id) { DB::update($name, $data, $id); } else { $id = DB::insert($name, $data); }
    } catch (PDOException $ex) {
        log_error('admin save ' . $name . ': ' . $ex->getMessage());
        $_SESSION['flash_admin'] = ['err', 'Enregistrement impossible (valeur en doublon ou invalide).'];
        redirect(aurl('/admin/e/' . $name . ($id ? '/' . $id : '/new')));
    }
    if ($name === 'streams' && !empty($data['active'])) { DB::exec('UPDATE streams SET active=0 WHERE id<>?', [$id]); }
    if (($e['after'] ?? '') === 'snapshot') { try { Snapshot::publish(); } catch (Throwable $t) { log_error('snapshot: ' . $t->getMessage()); } }
    audit($old ? 'update' : 'create', $name, $id);
    $_SESSION['flash_admin'] = ['ok', 'Enregistré'];
    redirect(aurl('/admin/e/' . $name));
}

function admin_entity_delete($name, $id)
{
    $e = admin_ent($name);
    Csrf::check();
    if ($name === 'users' && (int)$id === Auth::id()) { $_SESSION['flash_admin'] = ['err', 'Vous ne pouvez pas supprimer votre propre compte']; redirect(aurl('/admin/e/users')); }
    list($ow, $op) = admin_own_where($e);
    if (Auth::role() === 'ambassador') { http_response_code(403); exit('Suppression non autorisée'); }
    if (!empty($e['soft'])) { DB::exec('UPDATE ' . $name . ' SET deleted_at=? WHERE id=?', [now(), (int)$id]); }
    else { DB::exec('DELETE FROM ' . $name . ' WHERE id=?', [(int)$id]); }
    if (($e['after'] ?? '') === 'snapshot') { Snapshot::publish(); }
    audit('delete', $name, $id);
    $_SESSION['flash_admin'] = ['ok', 'Supprimé'];
    redirect(aurl('/admin/e/' . $name));
}
