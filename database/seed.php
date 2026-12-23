<?php
/** Données initiales CASP. $mode : 'base' (contenus CASP réels) ou 'empty' (référentiels seulement). */
function casp_seed($mode = 'base')
{
    $ref = require ROOT . '/database/countries.php';
    $participants = ['dz', 'ao', 'za', 'bj', 'bw', 'bf', 'bi', 'cv', 'cm', 'km', 'ci', 'et', 'ga', 'gm', 'gh', 'gn', 'gw', 'gq', 'mu', 'ke', 'mg', 'mw', 'ml', 'mr', 'ma', 'mz', 'ne', 'ng', 'cf', 'cd', 'rw', 'sn', 'ss', 'td', 'tg', 'tn', 'zm', 'zw', 'cg'];
    foreach ($ref as $iso => $r) {
        DB::insert('countries', ['iso2' => $iso, 'name_fr' => $r[0], 'name_en' => $r[1], 'region' => $r[2], 'status' => in_array($iso, $participants, true) ? 'participant' : 'prospect', 'verification' => 'todo']);
    }
    foreach ([['Écriture', 'Writing'], ['Interprétation', 'Performance'], ['Impact', 'Impact'], ['Originalité', 'Originality']] as $i => $c) {
        DB::insert('criteria', ['name_fr' => $c[0], 'name_en' => $c[1], 'weight' => 1, 'max_value' => 10, 'position' => $i + 1]);
    }
    foreach (['snap', 'applause', 'fire', 'heart'] as $k) { DB::insert('reactions', ['kind' => $k, 'cnt' => 0]); }
    DB::exec("INSERT INTO live_state (id, status, max_sec, version) VALUES (1, 'idle', 180, 1)");
    $defaults = ['site_name' => "Coupe d'Afrique de Slam Poésie", 'contact_email' => 'info@casp-acsp.org', 'contact_phone' => '+237 674 617 225', 'contact_address' => 'Quartier Santa Barbara, Yaoundé, Cameroun',
        'stat_members' => '47', 'stat_entries' => '11000', 'ai_enabled' => '1', 'ai_model_fast' => 'claude-haiku-5-5', 'ai_model_quality' => 'claude-sonnet-5-5', 'ai_budget_day' => '400000', 'ai_budget_month' => '8000000',
        'chat_enabled' => '1', 'mod_ai' => '1', 'cursor_enabled' => '1', 'pseudo_cron' => '1', 'publish_details' => '0', 'mail_batch' => '60', 'live_flash_ai' => '0', 'maintenance' => '0',
        'social_facebook' => 'https://www.facebook.com/', 'social_youtube' => 'https://www.youtube.com/', 'theme_default' => 'dark', 'data_saver_default' => '0'];
    foreach ($defaults as $k => $v) { set_setting($k, $v); }
    if ($mode === 'empty') { return; }

    $e = [
        [2018, "N'Djaména", 'Tchad', 'onsite', 'Novembre 2018', 33, 6000, 'entrées cumulées sur 6 nuits', "33 pays, 20 candidats, 6 nuits de concerts et 53 artistes hors compétition. Première édition de la CASP, avec le soutien de l'Institut Français."],
        [2022, 'Addis-Abeba', 'Éthiopie', 'hybrid', 'Juil. (en ligne) + Fév. (présentiel) [dates à vérifier]', 37, 700, 'entrées à la finale', '37 pays en phase en ligne, 8 pays en présentiel. Format hybride (Covid-19).'],
        [2023, 'Bamako', 'Mali', 'hybrid', 'Juil. (en ligne) + Nov.-Déc. 2023', 31, 2000, 'entrées cumulées', '31 pays en ligne, 10 pays finalistes, 5 jours de festival. Ateliers sur les deepfakes et la désinformation avec Voice4Thought.'],
        [2025, 'Conakry', 'Guinée', 'onsite', 'Octobre 2025', 38, 3000, 'entrées cumulées', "38 pays, 100 % présentiel : retour à la formule originale. Co-organisation avec la Ligue Guinéenne de Slam (Commune de Ratoma)."],
    ];
    $champ = [2018 => ['sn', 'Al Faruq', 'Al Faruq'], 2022 => ['gn', 'El Hadj Oumar Baldé', null], 2023 => ['sn', 'William Slam', 'William Slam'], 2025 => ['cg', 'Johnson Jefferson Aristide', null]];
    foreach ($e as $x) {
        $eid = DB::insert('editions', ['year' => $x[0], 'city' => $x[1], 'host_country' => $x[2], 'format' => $x[3], 'dates_label' => $x[4], 'countries_count' => $x[5], 'attendance' => $x[6], 'attendance_basis' => $x[7], 'status' => 'finished', 'description_fr' => $x[8], 'title' => 'CASP ' . $x[0]]);
        $c = $champ[$x[0]];
        $cid = (int)DB::val('SELECT id FROM countries WHERE iso2=?', [$c[0]]);
        $candId = DB::insert('candidates', ['country_id' => $cid, 'full_name' => $c[1], 'stage_name' => $c[2], 'verification' => 'verified']);
        DB::insert('participations', ['edition_id' => $eid, 'country_id' => $cid, 'candidate_id' => $candId, 'result' => 'Champion', 'rank_final' => 1]);
    }

    $P = [['Voice4Thought (V4T)', 'historique', 'Partenaire depuis les premières éditions. Ateliers de formation et panels thématiques ; co-organise à Bamako 2023 les ateliers sur les deepfakes et la désinformation.'],
        ['Fondation des Alliances Françaises', 'culturel', "Soutien via son réseau mondial présent dans la quasi-totalité des pays membres : accès aux salles, communication locale, relais presse, financement ponctuel."],
        ['Fondation Orange', 'culturel', 'Soutient la CASP sur les axes communication et développement numérique. Présente à Bamako 2023.'],
        ['Institut Français', 'institution', "Partenaire institutionnel depuis la 1re édition à N'Djaména (2018) : réseaux nationaux, espaces, communication presse internationale."],
        ['Afro Slam', 'artistique', 'Partenaire artistique : développement du slam sur le continent et visibilité de la compétition.'],
        ['Ministères de la Culture', 'gouvernemental', 'Collaboration avec les ministères de la Culture des pays membres, les réseaux culturels locaux et la presse pour le rayonnement de chaque édition.']];
    foreach ($P as $i => $p) { DB::insert('partners', ['name' => $p[0], 'kind' => $p[1], 'description' => $p[2], 'position' => $i + 1]); }

    $pr = [
        ['slam-odd', 'culture', 'Slam & ODD', 'Slam & SDGs', "Ateliers de création poétique autour des Objectifs de développement durable, aboutissant à des performances publiques. Projets : Slam4Climate (Mauritanie) et Sah'Elle (Niger).", 'PNUD, UNESCO'],
        ['slam-education', 'culture', 'Slam & Éducation', 'Slam & Education', "Le slam comme outil pédagogique dans les établissements scolaires. Programme « De l'idée à la scène » au Tchad, avec concours scolaires nationaux.", 'UNICEF, UNESCO'],
        ['slam-cohesion', 'culture', 'Slam & Cohésion', 'Slam & Cohesion', 'Avec Voice4Thought : ateliers sur les deepfakes et la désinformation à Bamako (2023), pour l\'esprit critique et le vivre-ensemble.', 'UE, GIZ'],
        ['meeting-zones', 'culture', 'CASP Meeting Zones', 'CASP Meeting Zones', 'Rencontres régionales d\'ambassadeurs par zone géographique pour partager les expériences et renforcer les capacités de développement du slam.', ''],
        ['trame-odd', 'trame', 'Trame T1 — Slam & ODD', 'Template T1 — Slam & SDGs', 'Trame de dossier de financement. [À COMPLÉTER avec le contenu de la présentation].', 'PNUD, UNESCO'],
        ['trame-genre', 'trame', 'Trame T2 — Slam & Genre', 'Template T2 — Slam & Gender', 'Trame de dossier de financement, leadership féminin. [À COMPLÉTER].', 'ONU Femmes, AFD'],
        ['trame-education', 'trame', 'Trame T3 — Slam & Éducation', 'Template T3 — Slam & Education', 'Trame de dossier de financement, éducation. [À COMPLÉTER].', 'UNICEF, UNESCO'],
        ['trame-cohesion', 'trame', 'Trame T4 — Slam & Cohésion', 'Template T4 — Slam & Cohesion', 'Trame de dossier de financement, cohésion sociale. [À COMPLÉTER].', 'UE, GIZ'],
    ];
    foreach ($pr as $i => $p) { DB::insert('projects', ['slug' => $p[0], 'kind' => $p[1], 'title_fr' => $p[2], 'title_en' => $p[3], 'body_fr' => $p[4], 'donors' => $p[5], 'position' => $i + 1]); }

    foreach ([['Président(e)', 'À compléter'], ['Vice-Président(e)', 'À compléter'], ['Secrétaire Général(e)', 'À compléter'], ['Trésorier(ère)', 'À compléter'], ['Chargée de Communication', 'À compléter']] as $i => $m) {
        DB::insert('team', ['name' => $m[1], 'role' => $m[0], 'level' => 1, 'position' => $i + 1]);
    }
    $jobs = [['Coordinateur(trice) des Opérations', 'Poste à pourvoir (mi-temps) · Cameroun. Gestion quotidienne, coordination de l\'équipe, outils de gestion, logistique des éditions.'],
        ['Responsable Partenariats & Financement', 'Poste à pourvoir (mi-temps) · Togo. Prospection de bailleurs, montage de dossiers, suivi des conventions.'],
        ['Coordinateur(trice) Réseau Ambassadeurs', 'Poste à pourvoir (mi-temps). Contact des ambassadeurs, accompagnement des projets pilotes.'],
        ['Chargé(e) de Communication', 'Poste à pourvoir (mi-temps). Réseaux sociaux, site web, relations presse, newsletter, documentaire.']];
    foreach ($jobs as $i => $j) { DB::insert('jobs', ['title' => $j[0], 'description' => $j[1], 'status' => 'open']); DB::insert('team', ['name' => 'Poste à pourvoir', 'role' => $j[0], 'level' => 2, 'bio' => $j[1], 'position' => $i + 1]); }

    $pages = [
        ['about', 'Qui sommes-nous ?', 'Who we are', "<p>Née à Yaoundé (Cameroun) en 2016, la CASP est la première compétition continentale dédiée au slam poésie. Elle rassemble les champions nationaux de pays africains autour d'un événement culturel, artistique et citoyen. C'est un outil de sensibilisation aux ODD et un réseau vivant de forces vives du continent.</p><h3>Réseau panafricain</h3><p>Une plateforme continentale pour que les slameurs se rassemblent, collaborent et se soutiennent à travers les frontières. Chaque pays est représenté par un ambassadeur chargé d'organiser le championnat national.</p><h3>Slam & ODD</h3><p>Sensibiliser et engager les jeunes sur les Objectifs de développement durable à travers le slam (Slam4Climate en Mauritanie, Sah'Elle au Niger).</p><h3>Égalité de genre</h3><p>Promouvoir le leadership féminin et la place des femmes sur scène comme dans l'organisation.</p><h3>Culture et identité</h3><p>Valoriser les langues, les poétiques et les identités du continent.</p>", "<p>Born in Yaoundé (Cameroon) in 2016, CASP is the first continental slam poetry competition. It brings together national champions from African countries around a cultural, artistic and civic event.</p>"],
        ['format', 'La compétition', 'The competition', "<ol><li><strong>Championnats nationaux</strong> — chaque ambassadeur organise dans son pays un championnat pour sélectionner le candidat qui le représentera.</li><li><strong>Phase de poules</strong> — les pays qualifiés s'affrontent en groupes ; un jury international note selon le règlement intérieur de la CASP.</li><li><strong>Tours éliminatoires</strong> — 16es, 8es et quarts de finale désignent les meilleurs pour les demi-finales dans le pays hôte.</li><li><strong>Demi-finales et finale</strong> — en présentiel dans le pays hôte devant un large public ; la finale couronne le ou la Champion(ne) d'Afrique.</li><li><strong>Le festival</strong> — concerts, ateliers slam et graffiti, panels, conférences, expositions et foire culturelle ouverts à tous.</li></ol>", null],
        ['collaborations', 'Collaborations et événements', 'Collaborations and events', "<h3>Coupe du Monde de Slam</h3><p>Liens étroits avec la Coupe du Monde de Slam Poésie : les champions CASP y sont promus.</p><h3>MASA — Marché des Arts et du Spectacle Africains (Abidjan)</h3><p>Promouvoir le slam africain comme discipline artistique professionnelle et connecter ses artistes à l'international.</p><h3>Slameroun et N'Djam s'enflamme en Slam</h3><p>Festivals ancrés dans les pays fondateurs : Cameroun et Tchad.</p>", null],
        ['mentions-legales', 'Mentions légales', 'Legal notice', "<p><strong>Éditeur</strong> : Coupe d'Afrique de Slam Poésie (CASP), Quartier Santa Barbara, Yaoundé, Cameroun. Contact : info@casp-acsp.org.</p><p><strong>Directeur de la publication</strong> : [À COMPLÉTER].</p><p><strong>Statut juridique</strong> : [À COMPLÉTER].</p><p><strong>Hébergeur</strong> : [À COMPLÉTER].</p>", null],
        ['confidentialite', 'Politique de confidentialité', 'Privacy policy', "<p>La CASP collecte uniquement les données nécessaires : adresse e-mail et préférences (newsletter), messages de contact, candidatures. Aucune donnée n'est vendue. Les abonnés confirment leur inscription (double opt-in) et peuvent se désabonner en un clic. Pour exercer vos droits d'accès, de rectification ou de suppression : info@casp-acsp.org.</p><p><strong>Intelligence artificielle</strong> : certaines fonctions (assistant, traduction, modération) utilisent l'API d'Anthropic. Les textes de slameurs ne sont traités par l'IA qu'avec leur consentement explicite. Les contenus générés sont signalés.</p><p>[À COMPLÉTER par un juriste : responsable de traitement, durées de conservation, transferts.]</p>", null],
        ['cookies', 'Cookies et traceurs', 'Cookies', "<p>Aucun traceur publicitaire. Cookies strictement nécessaires : session, jeton de sécurité, identifiant d'appareil (limitation des votes et des abus), préférences (thème, langue, son). La mesure d'audience est agrégée et ne repose pas sur des identifiants personnels.</p>", null],
        ['conditions', "Conditions d'usage du chat", 'Chat terms', "<p>Le chat et les commentaires sont modérés. Sont interdits : propos haineux, harcèlement, menaces, spam, données personnelles d'autrui. Les messages peuvent être retirés ; les récidivistes bloqués.</p>", null],
    ];
    foreach ($pages as $p) { DB::insert('pages', ['slug' => $p[0], 'title_fr' => $p[1], 'title_en' => $p[2], 'body_fr' => $p[3], 'body_en' => $p[4]]); }

    DB::insert('news', ['lang' => 'fr', 'slug' => 'bienvenue-sur-la-plateforme-casp', 'title' => 'Bienvenue sur la plateforme de la CASP', 'excerpt' => 'Suivez la compétition en direct, découvrez les pays et les slameurs, restez informé·e.', 'category' => 'annonce', 'status' => 'published',
        'body' => "<p>La plateforme numérique de la Coupe d'Afrique de Slam Poésie est en ligne : classements, scores, actualités, direct vidéo et newsletter.</p><p>Installez l'application sur votre téléphone pour la retrouver hors connexion et recevoir les notifications du direct.</p>", 'published_at' => now(), 'created_at' => now()]);
}
