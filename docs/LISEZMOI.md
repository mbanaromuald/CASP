# CASP — Plateforme numérique (v1.0.0)

Application PWA de la Coupe d'Afrique de Slam Poésie : direct, scores, classements, actualités, newsletter,
streaming, annuaire des pays, assistant IA (API Anthropic). PHP 8.1+, MySQL/MariaDB (ou SQLite), sans Composer ni Node.js.

## Installation en un seul fichier
1. Hébergement : PHP 8.1+ (8.2 conseillé), extensions `curl mbstring openssl sodium zip simplexml pdo_mysql`, une base MySQL + utilisateur (ou choisir SQLite), SSL actif.
2. Envoyer **install.php** dans le dossier du site (FTP en mode binaire ou gestionnaire de fichiers) et l'ouvrir dans le navigateur.
3. Remplir le formulaire unique : code d'installation, base de données, compte super-administrateur → **Installer**.
4. Se connecter à `/admin/login` : l'**assistant de configuration** (Admin → Configuration guidée) permet de saisir, quand vous voulez et testé en un clic :
   la clé API Anthropic, la newsletter (expéditeur, SMTP, pied de page), les notifications, les tâches planifiées et l'identité du site.

L'installateur ne demande rien d'autre : le code source et la base de données sont installés, le reste se règle dans l'administration.
`install.php` se supprime tout seul ; `storage/install.lock` empêche toute réinstallation accidentelle.

## Installation avec Docker (reproductible)
```
./docker/init-env.sh votre@email.org && docker compose up -d --build && docker compose logs web
```
Puis http://localhost:8080/admin/login. Détails, HTTPS automatique, boîte mail de test et dépannage : `docs/DOCKER.md`.

## Vérifier le code avant de déployer (recommandé)
```
php tools/selftest.php
```
Le script crée une base SQLite temporaire et teste : schéma et données, import de `tools/sample/CASP_Database.xlsx`, tirage au sort,
calcul des scores (notes extrêmes, pénalités), qualification, snapshots, TOTP (vecteur RFC 6238), chiffrement des secrets, assainissement HTML,
limitation de débit, clés VAPID, modération, recherche, sauvegarde.

## Essai local sans hébergeur
```
php -S localhost:8080 -t public
```
Avec les sources non empaquetées, construire l'installateur : `python3 tools/build_installer.py` (produit `install.php`), le copier dans un dossier vide et lancer `php -S localhost:8080` dans ce dossier ; choisir SQLite dans le formulaire.

## Rôles
`superadmin`, `admin`, `com` (communication), `regie`, `jury`, `ambassador` (limité à son pays), `moderator`.
Les jurés se connectent sur `/admin/login` et arrivent sur la console de notation (tablette).

## Déroulé d'une compétition
1. Éditions → créer l'édition (statut `live`) ; Critères de notation ; Jurés (comptes `jury`, pays du juré pour le conflit d'intérêt).
2. Compétition → « Créer les tours standards » ; Pays/Participations → slameurs inscrits ; **Tirage** ; Flux vidéo → ajouter YouTube.
3. Régie → **Lancer** un passage (chrono + notification) → le jury note → **Fin du passage** → **Publier le score** (suspense, snapshot, push, flash).
4. Compétition → **Qualifier les N premiers** après chaque tour ; à la fin **Clôturer et publier le palmarès**.

## Fichiers importants
- `public/index.php` point d'entrée · `tools/installer_template.php` + `tools/build_installer.py` : construction de l'installateur monofichier · `public/sw.js` service worker
- `app/lib` noyau (DB, Auth, Scoring, Snapshot, Ai, Mailer, Push, Xlsx, Importer) · `app/controllers` pages, API, admin · `app/views` gabarits
- `app/cli` worker.php, cron.php, backup.php · `database/schema.sql`, `seed.php`, `countries.php`
- `docs/COUVERTURE.md` : état de chaque fonctionnalité du cahier des charges
