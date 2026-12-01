# Dossier de déploiement — Phase 8 (Stock / APK)

> **STATUT : PRÉPARATION UNIQUEMENT — AUCUNE EXÉCUTION AUTORISÉE**
> Branche : `feature/magasin-inspection-system` @ `3e4452d`
> Dépôt : `github.com/Direction-csar/New-csar-`
> Cible : serveur de production `www.csar.sn`

---

## 0. Vérifications préalables de compatibilité

### 0.1 Code et environnement

| Contrôle | Attendu | Commande (serveur, avant déploiement) |
|---|---|---|
| PHP | ≥ 8.2 (Laravel 12 l'exige) | `php -v` |
| Extensions PHP | `pdo_mysql`, `mbstring`, `openssl`, `gd`, `zip`, `bcmath`, `ctype`, `fileinfo`, `json`, `tokenizer`, `xml`, `curl` | `php -m` |
| Composer | ≥ 2.x | `composer --version` |
| Node/npm | **Non requis** — assets compilés dans `public/build` | vérifier `public/build/manifest.json` dans le commit |
| Espace disque | ≥ 2 Go libres | `df -h` |

### 0.2 Base de données

| Contrôle | Attendu |
|---|---|
| Moteur | MySQL ≥ 5.7 / MariaDB ≥ 10.3 (prod) — **pas SQLite** |
| Encodage | `utf8mb4` / `utf8mb4_unicode_ci` |
| Sauvegarde | dump complet **avant** toute migration (§1) |
| Migrations en attente | `php artisan migrate:status` — au minimum `2026_11_26_140646_create_stock_report_exports_table` |

### 0.3 Git sur le serveur

```bash
git ls-remote https://github.com/Direction-csar/New-csar-.git feature/magasin-inspection-system
# Attendu : 3e4452da39131df042a2a4c556eed319944f4204
```

Si le serveur déploie par upload (cPanel/FTP) : exporter l'archive de la branche (GitHub → Code → Download ZIP) — **jamais** le dossier de travail local (contient `.env`, `vendor/` local, `_captures/`).

### 0.4 Points de vigilance connus

- `.env` de production **n'est pas versionné** — il reste en place ; ne pas l'écraser.
- `storage/` et `bootstrap/cache` doivent rester accessibles en écriture.
- APK release déjà produits — aucun rebuild nécessaire (l'API prod `https://www.csar.sn` est le défaut).
- **Aucune nouvelle dépendance** dans les 4 commits (Maatwebsite/Excel écarté, PhpSpreadsheet déjà présent) → `composer install --no-dev` suffit, pas de `composer update`.

---

## 1. Sauvegarde préalable (OBLIGATOIRE)

### 1.1 Dump MySQL

```bash
mysqldump -u <DB_USERNAME> -p <DB_DATABASE> \
  --single-transaction --routines --triggers \
  > ~/backups/csar_pre_deploiement_$(date +%Y%m%d_%H%M%S).sql

grep -c "CREATE TABLE" ~/backups/csar_pre_deploiement_*.sql   # vérifier le dump
ls -lh ~/backups/
```

### 1.2 Archive des fichiers

```bash
cd /chemin/vers/csar.sn
tar -czf ~/backups/csar_files_$(date +%Y%m%d_%H%M%S).tar.gz \
  --exclude='node_modules' --exclude='.git' .
```

### 1.3 Fichier .env

```bash
cp .env ~/backups/.env.backup_$(date +%Y%m%d_%H%M%S)
```

> Conserver ces 3 sauvegardes jusqu'à la fin de la recette.

---

## 2. Déploiement — commandes exactes (SSH)

```bash
cd /chemin/vers/csar.sn

# 2.1 Commit actuel (traçabilité / rollback)
git rev-parse HEAD | tee ~/backups/commit_avant_deploiement.txt

# 2.2 Récupérer la branche publiée
git fetch origin
git checkout feature/magasin-inspection-system
git pull origin feature/magasin-inspection-system
# Attendu : HEAD = 3e4452da39131df042a2a4c556eed319944f4204

# 2.3 Dépendances
composer install --no-dev --optimize-autoloader --no-interaction

# 2.4 Migration (crée stock_report_exports — seule migration en attente attendue)
php artisan migrate --force
php artisan migrate:status | grep -i pending   # doit être vide

# 2.5 Caches
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache   # si utilisé

# 2.6 Permissions / liens
php artisan storage:link   # si pas déjà fait
chmod -R 775 storage bootstrap/cache
chown -R <user>:<groupe> storage bootstrap/cache

# 2.7 File d'attente (si workers en prod)
php artisan queue:restart
```

### Variante cPanel / sans SSH

1. GitHub → branche `feature/magasin-inspection-system` → **Code → Download ZIP**
2. Extraire hors du dossier web, uploader en écrasant le code (**conserver** `.env`, `storage/`, `public/uploads`)
3. Via « Terminal » cPanel ou script ponctuel : `php artisan migrate --force`, `config:cache`, `route:cache`, `view:cache`

---

## 3. Procédure de restauration (rollback)

Déclencher si : erreur 500, migration en échec, dashboards vides, dysfonctionnement majeur.

```bash
cd /chemin/vers/csar.sn

git checkout <commit_avant_deploiement>   # valeur de ~/backups/commit_avant_deploiement.txt
composer install --no-dev --optimize-autoloader

# Restaurer la base UNIQUEMENT si des données ont été corrompues
# (stock_report_exports est une table neuve → rollback code seul suffit en général)
mysql -u <DB_USERNAME> -p <DB_DATABASE> < ~/backups/csar_pre_deploiement_<TS>.sql

php artisan config:cache && php artisan route:cache && php artisan view:cache
```

> La migration `create_stock_report_exports_table` ne fait que `CREATE TABLE` — **non destructive**.

---

## 4. Contrôles après migration

### 4.1 Santé technique

```bash
php artisan about
php artisan migrate:status | grep -i pending   # vide
curl -s -o /dev/null -w "%{http_code}\n" https://www.csar.sn/
php artisan stock:coverage --json | head -40
```

### 4.2 Vérification des 14 régions et 49 magasins réels — LECTURE SEULE

```bash
php artisan stock:coverage
php artisan stock:coverage --json > ~/backups/couverture_post_deploiement.json

mysql -u <DB_USERNAME> -p <DB_DATABASE> -e "
SELECT COUNT(DISTINCT region) AS nb_regions FROM warehouses;
SELECT COUNT(*) AS nb_magasins FROM warehouses;
SELECT COUNT(*) AS ops_aujourdhui FROM stock_operations
  WHERE DATE(created_at)=CURDATE();
"
```

**Critères** : 14 régions distinctes, ~49 magasins, `stock:coverage` affiche les 14 régions avec magasins/magasiniers/inspecteurs. **Aucun compte de test créé, aucune donnée modifiée.**

### 4.3 Smoke test des 4 espaces (comptes réels)

| Espace | URL | Critères de succès |
|---|---|---|
| DG | `/dg` (+2FA TOTP) | `/dg/stocks-national` : KPI cohérents avec `stock:coverage` ; `/dg/stock-reports` accessible |
| DTL | `/dtl` | Centre de pilotage : ops à affecter, circuit, anomalies ; `/dtl/stock-reports` : 1 PDF test généré |
| Inspecteur | `/inspecteur` | Dashboard : périmètre = ses magasins affectés uniquement |
| Magasinier | `/magasinier` | Dashboard : stock officiel = `stock_levels` réel ; ops transmises visibles |

**Circuit test** : 1 opération `TEST DEPLOIEMENT` (DG → DTL → Inspecteur → Magasinier → vérification) → stock officiel mis à jour **une seule fois**. Donnée marquée `TEST`, à signaler/purger après recette.

**Rapport** : `POST /dg/stock-reports/generate` (PDF) → fichier `%PDF` valide + ligne dans `stock_report_exports`.

**API mobile** : `POST /api/warehouse/v1/login` (compte réel) → token 200 ; `GET /stats` → données réelles.

---

## 5. Risques identifiés

| Risque | Probabilité | Impact | Mitigation |
|---|---|---|---|
| Migration `stock_report_exports` échoue | Faible | Moyen | Dump préalable ; `CREATE TABLE` simple ; `migrate:status` |
| Écarts données prod (MySQL) vs local (SQLite) | Moyenne | Moyen | `stock:coverage` + smoke tests données réelles |
| Cache routes/config obsolète | Faible | Faible | `config:cache`/`route:cache` post-déploiement |
| `public/build` absent de l'archive | Faible | Moyen | Vérifier `manifest.json` ; sinon `npm run build` sur serveur |
| 2FA DG en prod | — | — | Prévoir le secret TOTP du compte DG réel |
| Pas d'accès SSH (mutualisé/cPanel) | Moyenne | Moyen | Variante cPanel §2 ou demande à l'hébergeur |
| Régression écrans non couverts | Faible | Moyen | Recette §4.3 complète |

---

## 6. Checklist feu vert (avant exécution)

- [ ] Autorisation explicite de déployer sur `www.csar.sn`
- [ ] Accès SSH (ou cPanel) + identifiants DB
- [ ] Comptes réels DG (+ secret 2FA), DTL, Inspecteur, Magasinier
- [ ] Fenêtre de déploiement convenue (hors heures de service)
- [ ] Personne disponible pour la recette §4.3
- [ ] Token GitHub révoqué / nouveau token pour le `git pull` serveur si besoin

---

## 7. Protocole de recette APK — tests restants (téléphones physiques)

### CSAR Magasinier — restants

| Déjà fait (émulateur) | **Restants sur téléphone** |
|---|---|
| Install, lancement, login, session, 6 onglets, dashboard réel | **M7-M13** : entrée, sortie, transfert, inventaire, ops inspecteur, réception, scan QR + signature + reçu PDF |
| — | **M14-M17** : mode avion → saisie locale → conservation → resync → **anti-doublons** (`client_ref` en base) |
| — | **M18-M20** : erreurs réseau, rotation/tailles d'écran, stabilité 15 min |

### CSAR Inspecteur — restants

| Déjà fait (émulateur) | **Restants sur téléphone** |
|---|---|
| Install, lancement, écran login | **I2-I8** : login, dashboard KPI, magasins+magasiniers, ops reçues, **vérification**, **rejet**, **anomalie photo + GPS** (coordonnées en base) |
| — | **I9-I11** : cache hors ligne (mode avion), pull-to-refresh, refus permissions caméra/GPS |
| — | **I12-I13** : tailles d'écran, rotation, stabilité |

**Critères de validation APK** : aucun crash, file hors ligne fonctionnelle, zéro doublon après sync, photos/GPS anomalies enregistrés, UI lisible petite et grande dalle.
