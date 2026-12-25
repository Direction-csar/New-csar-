# Protocole de recette sur appareils Android physiques — CSAR Stock v2.1.0+4

**Prérequis** : 1 ou 2 appareils Android ≥ 7.0 (API 24), accès Wi-Fi au réseau de recette,
APK signés `public/downloads/csar-magasinier.apk` (SHA-256 `3ebbc19c…ce9591`) et
`csar-inspecteur.apk` (SHA-256 `7350412b…f95895e`), serveur de recette joignable.

## Étape 0 — Installation (10 min)
| # | Action | Résultat attendu | Pass/Fail |
|---|--------|------------------|-----------|
| 0.1 | Transférer les 2 APK sur les appareils (adb ou USB) | Fichiers copiés | |
| 0.2 | Installer `csar-magasinier.apk` | Installation sans erreur de signature | |
| 0.3 | Installer `csar-inspecteur.apk` | Idem — certificat CN=CSAR, OU=DSI | |
| 0.4 | Vérifier version affichée | 2.1.0+4 sur les deux | |
| 0.5 | `adb shell dumpsys package sn.csar.csar_magasinier \| grep versionCode` | versionCode=4, minSdk 24 | |

## Étape 1 — Connexion et authentification (10 min)
| # | Action | Résultat attendu | Pass/Fail |
|---|--------|------------------|-----------|
| 1.1 | Login magasinier démo sur appareil 1 | Accès dashboard, magasin Dakar | |
| 1.2 | Login inspecteur démo sur appareil 2 | Accès dashboard inspecteur | |
| 1.3 | Login avec mauvais mot de passe | Refus 422, message clair, pas de crash | |
| 1.4 | Login DG/DTL sur l'APK | Refus 403 systématique | |
| 1.5 | Couper le Wi-Fi, relancer l'app | Mode hors-ligne gracieux, pas de crash | |

## Étape 2 — Saisie terrain magasinier (20 min)
| # | Action | Résultat attendu | Pass/Fail |
|---|--------|------------------|-----------|
| 2.1 | Saisir entrée Riz 50kg × 3 | Référence générée, confirmation | |
| 2.2 | Saisir sortie > stock disponible | Refus « stock insuffisant » | |
| 2.3 | Saisir un transfert vers Thiès | Numéro de transfert T-… | |
| 2.4 | Saisir un inventaire compté ≠ théorique | Écart enregistré | |
| 2.5 | Mode avion : saisir 2 mouvements hors-ligne | File d'attente locale | |
| 2.6 | Réactiver réseau → synchroniser | 2 mouvements synchronisés, pas de doublon au re-sync (idempotence client_ref) | |

## Étape 3 — Notifications mobiles temps réel (15 min)
| # | Action | Résultat attendu | Pass/Fail |
|---|--------|------------------|-----------|
| 3.1 | Magasinier crée un mouvement → attendre ≤ 60 s sur appareil inspecteur | Badge cloche +1 | |
| 3.2 | Ouvrir la cloche inspecteur | Notification « Mouvement exécuté à contrôler » | |
| 3.3 | Taper la notification | Navigation vers l'opération/le détail correct | |
| 3.4 | Inspecteur vérifie le mouvement | Confirmation + badge magasinier +1 en ≤ 60 s | |
| 3.5 | Marquer une notification lue | Badge décrémente | |
| 3.6 | Tout marquer lu | Badge → 0 | |
| 3.7 | Fermer l'app (kill) puis rouvrir | Notifications persistées (cache) | |
| 3.8 | Mode avion → ouvrir l'écran notifications | Cache affiché + bandeau hors-ligne | |

## Étape 4 — Vérification inspecteur et cycle complet (15 min)
| # | Action | Résultat attendu | Pass/Fail |
|---|--------|------------------|-----------|
| 4.1 | File d'attente inspecteur contient les saisies 2.x | Liste correcte | |
| 4.2 | Vérifier une entrée | Statut « vérifié », intégrée au stock | |
| 4.3 | Rejeter une sortie avec motif | Statut « rejetée », magasinier notifié « correction requise » | |
| 4.4 | Confirmer réception du transfert (magasinier Thiès) | Réception enregistrée | |
| 4.5 | Vérifier qu'un inspecteur ne voit que ses magasins affectés | Périmètre respecté | |

## Étape 5 — Robustesse (10 min)
| # | Action | Résultat attendu | Pass/Fail |
|---|--------|------------------|-----------|
| 5.1 | Rotation écran pendant saisie | Pas de perte de données | |
| 5.2 | Réseau intermittent (coupures 3×) | Reprise sans crash ni doublon | |
| 5.3 | Session expirée → action réseau | Redirection login propre | |
| 5.4 | Vider cache app → relogin | Resynchronisation complète | |

**Critère de sortie** : 0 FAIL sur les étapes 1-4. Tout FAIL est bloquant pour la distribution terrain.
