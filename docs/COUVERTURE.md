# Couverture du cahier des charges

Légende : ✅ implémenté · 🟡 partiel (précisé) · ⛔ non inclus.
**Important : ce code a été écrit sans pouvoir exécuter PHP dans l'environnement de création.** Il a été vérifié par analyse statique
(équilibre syntaxique de 82 fichiers, routes ↔ fonctions, classes et méthodes appelées, clés de traduction) et le JavaScript par exécution navigateur
(curseur, animations, pastille de direct, thèmes). Lancez `php tools/selftest.php` puis la recette de l'étape C.12 du dossier avant tout usage réel.

## Vitrine (F-001 à F-016)
| ID | État | Remarque |
|---|---|---|
| F-001 Accueil | ✅ | héros gravé, compteurs animés, carte « en direct » |
| F-002 Qui sommes-nous | ✅ | page éditable |
| F-003 Éditions | ✅ | liste + fiche détaillée, classements par tour |
| F-004 Palmarès | ✅ | |
| F-005 Annuaire des pays | 🟡 | filtres région/participants et grille de drapeaux ; **pas de carte SVG interactive** |
| F-006 Fiche pays | ✅ | |
| F-007 Fiche slameur | ✅ | texte et lecture IA affichés si consentement |
| F-008 Format | ✅ | |
| F-009/F-010 Projets, trames | ✅ | contenu des trames T1–T4 à compléter (diapositives manquantes) |
| F-011 Collaborations | ✅ | |
| F-012 Partenaires | ✅ | |
| F-013 Équipe | ✅ | |
| F-014 Offres de postes | ✅ | candidature avec pièce jointe, suivi dans Messages |
| F-015 Contact | ✅ | |
| F-016 Pages légales | 🟡 | structure et textes de base ; **à faire valider par un juriste** |

## Données (F-020 à F-027)
| F-020 Import/export Excel | ✅ | |
| F-021 Référentiel pays | ✅ | 54 pays ISO ; liste des 47 membres non fournie → statut « à confirmer » |
| F-022 Statut de vérification | ✅ | détecté depuis les couleurs de cellule à l'import |
| F-023–F-025 Ambassadeurs, participations, résultats | ✅ | |
| F-026 Qualité des données | 🟡 | contrôles automatiques + analyse IA ; relances à rédiger/envoyer manuellement |
| F-027 Espace ambassadeur | ✅ | rôle limité à son pays |

## Compétition et direct (F-030 à F-051)
| F-030–F-032 Édition, phases, tirage, ordre de passage | ✅ | tirage reproductible (graine) |
| F-033–F-035 Critères, saisie jury, calcul | ✅ | notes extrêmes, pénalité, départage par ordre de passage |
| F-036 Chrono | ✅ | chrono serveur partagé (régie, jury, public), dépassement signalé et pénalisé |
| F-037 Double validation, révélation différée | ✅ | jury → régie → public, suspense configurable |
| F-038 Jury international | 🟡 | conflit d'intérêt géré ; **pas d'anonymisation** |
| F-039 Prix du public | ✅ | 1 vote par appareil |
| F-040–F-043 Direct, classements, bracket, fiche performance | ✅ | |
| F-044 Streaming | ✅ | YouTube, Facebook, HLS (hls.js chargé depuis jsDelivr), audio seul, cinéma, replays |
| F-045 Économie de données | ✅ | manuel + détection Save-Data/2G |
| F-046 Notifications push | 🟡 | sans charge utile (le service worker lit le dernier message) ; filtrage par type d'événement, pas par pays |
| F-047 Chat, réactions | ✅ | modération locale + IA |
| F-048 Pronostics | ✅ | |
| F-049 Écran géant | 🟡 | bouton plein écran public ; non piloté par la régie |
| F-050 Programme + ICS + favoris | ✅ | |
| F-051 Hybride en ligne | 🟡 | format géré ; pas de dépôt de vidéos par les candidats |

## Contenu, communauté, administration (F-060 à F-088)
| F-060 Actualités | ✅ | planification, multilingue |
| F-061 Newsletter | ✅ | double opt-in, campagnes, file, ouvertures et clics, désinscription 1 clic ; **segment par pays non proposé dans le formulaire public** |
| F-062 Médiathèque | 🟡 | images et replays ; pas de podcasts |
| F-063/F-064 Accréditations, candidatures | ✅ | |
| F-065 Partage | 🟡 | Web Share + balises OpenGraph ; **pas d'image de partage dynamique** |
| F-066 Recherche | 🟡 | LIKE sans tolérance aux fautes |
| F-067 Multilingue | 🟡 | FR et EN complets ; PT et AR : navigation et chaînes clés (repli FR) ; miroir RTL de base |
| F-068 Thème clair/sombre | ✅ | |
| F-069 Fil social | ⛔ | liens seulement |
| F-070 Dons | ⛔ | V2 |
| F-080 Rôles | ✅ | 7 rôles |
| F-081 Tableau de bord | ✅ | |
| F-082 Contenus éditables | ✅ | pages, projets, partenaires, équipe, chiffres clés |
| F-083 Audit | ✅ | |
| F-084 Projets et budget | 🟡 | champs budget/état par projet ; pas de suivi par axe |
| F-085 Recrutements | ✅ | statuts dans Messages |
| F-086 Sauvegarde / restauration | ✅ | ZIP (base + médias + config), rotation 7/4, restauration depuis l'admin |
| F-087 Mises à jour | ⛔ | remplacement manuel des fichiers (la base n'a pas de migrations numérotées) |
| F-088 Paramètres | ✅ | |

## IA (F-IA-01 à F-IA-14) — API Anthropic via le serveur
| F-IA-01 Assistant | ✅ | sources citées, quotas, cache ; **sans streaming** (réponse complète) |
| F-IA-02 Traduction | ✅ | texte libre et articles (brouillon « à relire ») |
| F-IA-03 Sous-titres | 🟡 | fonction serveur (SRT → langue) sans écran dédié ; transcription audio = service externe |
| F-IA-04 Flash live | ✅ | optionnel (réglage) |
| F-IA-05 Newsletter | ✅ | |
| F-IA-06 Actualités | ✅ | |
| F-IA-07 Lecture de texte | ✅ | consentement obligatoire |
| F-IA-08 Modération | ✅ | |
| F-IA-09 Aide au jury | ✅ | détection statistique + résumé ; aucune note proposée |
| F-IA-10 Recommandations | 🟡 | fonction serveur sans interface publique |
| F-IA-11 Atelier d'écriture | 🟡 | essai en administration ; pas d'espace public/mineurs |
| F-IA-12/13 Dossiers bailleurs, rapports | 🟡 | texte HTML à copier ; pas d'export Word/PDF |
| F-IA-14 Qualité des données | ✅ | |

## Transverse
- PWA : manifeste, icônes (dont maskable), service worker (cache de la coquille, hors-ligne, réseau d'abord pour les scores), installation, notifications ✅
- Curseur plume et encre (traînée à trame de gravure, éclaboussures, sons synthétisés, désactivable) ✅
- Animations : **JavaScript natif + Web Animations** (GSAP non embarqué : à ajouter au besoin) 🟡
- Sécurité : CSRF, argon2id, 2FA TOTP, limitation de débit, CSP avec nonce, secrets chiffrés, audit, pot de miel ✅
- Installateur monofichier (code + base + super-administrateur) et Configuration guidée dans l'administration (IA, newsletter/SMTP, push, cron, identité) ✅ · Cron (worker, snapshots, nettoyage, sauvegarde, résumé) ✅ · Autodiagnostic ✅
