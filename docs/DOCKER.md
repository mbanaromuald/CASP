# CASP avec Docker

Reproductible à l'identique sur n'importe quelle machine (Windows, macOS, Linux) : aucune installation de PHP, d'Apache ni de MySQL.
Prérequis : Docker Desktop (ou Docker Engine + plugin Compose v2).

## Démarrage en 3 commandes
```
./docker/init-env.sh votre@email.org     # crée .env avec des mots de passe aléatoires (Windows : copier .env.example en .env et l'éditer)
docker compose up -d --build            # construit l'image, démarre base de données, site et tâches planifiées
docker compose logs web                 # affiche l'identifiant et le mot de passe administrateur générés
```
Ouvrez **http://localhost:8080** (site) et **http://localhost:8080/admin/login** (administration).
Au premier démarrage, le conteneur `web` installe automatiquement la base de données (contenus CASP inclus) et le compte super-administrateur.
Ensuite, dans **Admin → Configuration guidée** : clé API Anthropic, newsletter (SMTP), notifications, identité du site.

## Ce qui tourne
| Service | Rôle |
|---|---|
| `db` | MariaDB 11, données dans le volume `db_data` |
| `web` | PHP 8.3 + Apache, installation automatique au premier démarrage |
| `worker` | tâches planifiées : envois de newsletter par lots, notifications, snapshots, sauvegarde nocturne (03:00 UTC), nettoyage, résumé hebdomadaire |
| `mailpit` *(profil dev)* | boîte mail de test : http://localhost:8025 |
| `caddy` *(profil prod)* | HTTPS automatique Let's Encrypt |

Volumes persistants : `db_data` (base), `casp_config` (config.php et **clé de chiffrement**), `casp_storage` (sauvegardes, journaux, verrou d'installation), `casp_uploads` (médias), `casp_cache` (snapshots du direct).
> `casp_config` contient la clé qui chiffre la clé API et le mot de passe SMTP : sauvegardez-le avec la base.

## Variables (.env)
`DB_NAME`, `DB_USER`, `DB_PASS`, `DB_ROOT_PASS`, `ADMIN_EMAIL`, `ADMIN_NAME`, `ADMIN_PASSWORD` (vide = généré), `HTTP_PORT`, `HTTP_BIND`, `DOMAIN`, `CASP_SEED` (`base` ou `empty`).

## Commandes utiles
```
docker compose ps                                              # état des services
docker compose logs -f web worker                              # journaux
docker compose run --rm --no-deps --user www-data -e CASP_ROLE=none web php tools/selftest.php   # autotests du moteur
docker compose exec -u www-data web php app/cli/backup.php     # sauvegarde immédiate (dans le volume casp_storage)
docker compose exec web ls storage/backups                     # lister les sauvegardes
docker compose cp web:/var/www/casp/storage/backups ./backups  # les récupérer sur votre machine
docker compose up -d --build                                   # mettre à jour après modification du code
docker compose down                                            # arrêter (données conservées)
docker compose down -v                                         # TOUT supprimer, données comprises
```

## Essayer l'envoi de newsletters sans risque
```
docker compose --profile dev up -d
```
Dans Admin → Configuration guidée → Newsletter : serveur `mailpit`, port `1025`, sécurité « Aucune ». Les e-mails apparaissent sur http://localhost:8025.

## Faire tester un client distant depuis votre machine
**Méthode recommandée : tunnel HTTPS temporaire** (aucune configuration réseau, fonctionne derrière une box ou un pare-feu).
```
docker compose up -d --build                 # l'application tourne déjà en local
docker compose --profile share up -d         # ajoute le tunnel
docker compose logs tunnel | grep trycloudflare.com
```
Envoyez au client l'adresse `https://xxxx.trycloudflare.com` affichée. Le HTTPS est indispensable pour tester l'installation PWA, le hors-ligne et les notifications push. Arrêt du partage : `docker compose stop tunnel`. L'adresse change à chaque démarrage du tunnel.
Alternatives : `ngrok http 8080`, ou Tailscale (accès privé réservé aux appareils invités).

**Sur le réseau local seulement** (même Wi-Fi) : `HTTP_BIND=0.0.0.0` dans `.env`, `docker compose up -d`, puis `http://IP-de-votre-machine:8080`. En HTTP simple (hors localhost), le service worker, l'installation PWA et les notifications ne fonctionnent pas.

**Avant de partager** : mot de passe administrateur long (généré par `init-env.sh`), double authentification activée, plafonds IA bas (Configuration guidée), ne pas y mettre de données réelles. Toute personne ayant l'adresse peut voir le site public ; l'administration reste protégée par la connexion. Pour repartir de zéro après les tests : `docker compose down -v`.

**Pour un test durable** (plusieurs jours, adresse stable) : un petit VPS avec le profil `prod` ci-dessous.

## Mise en production avec HTTPS
1. Un serveur avec Docker, un nom de domaine pointant vers lui (ports 80 et 443 ouverts).
2. Dans `.env` : `DOMAIN=votre-domaine.org`.
3. `docker compose --profile prod up -d --build`. Caddy obtient et renouvelle le certificat automatiquement.
4. Le port 8080 reste lié à localhost : seul Caddy est exposé.

## Dépannage
- **Le site ne répond pas** : `docker compose logs web` ; la base met parfois 20 à 30 s à être prête au premier démarrage.
- **« la base contient déjà des données CASP mais la configuration est absente »** : le volume `casp_config` a été supprimé alors que `db_data` existe. Restaurez le volume, ou `CASP_FORCE_REINSTALL=1` pour réinitialiser (données perdues).
- **Réinitialiser le mot de passe administrateur** : `docker compose exec -u www-data web php -r 'define("ROOT","/var/www/casp");define("PUB",ROOT."/public");require ROOT."/app/bootstrap.php";DB::exec("UPDATE users SET pass=? WHERE role=?",[Auth::hash("NouveauMotDePasse!"),"superadmin"]);'`
- **Port 8080 déjà utilisé** : changer `HTTP_PORT` dans `.env`.
