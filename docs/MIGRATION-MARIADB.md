# Procédure de migration vers MariaDB Linux — CSAR Stock

> **Statut : procédure validée en recette (phase 11), jamais exécutée en production.**
> Validation : MariaDB 10.11.20 Linux (Docker), 172/172 migrations, intégrité FK 8/8,
> sauvegarde/restauration vérifiées. Toute exécution production exige l'autorisation écrite de la DSI.

---

## 1. Prérequis

| Élément | Requis | Vérifié en recette |
|---|---|---|
| MariaDB Linux | ≥ 10.6 (validé sur 10.11.20) | oui |
| Charset base | `utf8mb4` / `utf8mb4_unicode_ci` | oui |
| Client mariadb | `--default-character-set=utf8mb4` **obligatoire** | oui (anomalie A2 phase 11) |
| PHP | version du projet avec pdo_mysql | oui |
| Espace disque | ≥ 3× la taille du dump | — |

**Piège connu** : sans `--default-character-set=utf8mb4`, toute donnée accentuée est rejetée
à l'import (`ERROR 1366 Incorrect string value`). Ce paramètre est obligatoire sur le client
`mariadb` ET dans le `.env` (`DB_CHARSET=utf8mb4`).

## 2. Sauvegarde de l'existant (avant toute migration)

```bash
# Sur le serveur SOURCE — dump cohérent sans verrouillage long
mariadb-dump -u<user> -p --single-transaction --routines --triggers \
  --default-character-set=utf8mb4 <base_source> > backup_pre_migration_$(date +%Y%m%d_%H%M%S).sql

# Vérification immédiate du dump
ls -la backup_pre_migration_*.sql          # taille non nulle
grep -c "CREATE TABLE" backup_pre_migration_*.sql   # nombre de tables attendu
```

Conserver **deux copies** du dump sur deux supports distincts avant de continuer.

## 3. Création de la base cible

```sql
CREATE DATABASE csar_production CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'csar_app'@'%' IDENTIFIED BY '<mot_de_passe_fort>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES
  ON csar_production.* TO 'csar_app'@'%';
FLUSH PRIVILEGES;
```

## 4. Exécution des migrations (base vierge)

```bash
# .env cible : DB_CONNECTION=mysql / DB_CHARSET=utf8mb4 / DB_COLLATION=utf8mb4_unicode_ci
php artisan migrate --force
# Attendu : 171 migrations + table migrations, aucune erreur
```

**Contrôle obligatoire** :

```sql
SELECT COUNT(*) FROM migrations;                    -- attendu : 171
SELECT COUNT(*) FROM information_schema.tables
  WHERE table_schema='csar_production';             -- attendu : 108
```

Tout écart = **STOP**, ne pas continuer, analyser avant toute action.

## 5. Import des données historiques

```bash
# Copier le dump des données dans le serveur cible puis :
mariadb -u<user> -p --default-character-set=utf8mb4 csar_production \
  -e "SET FOREIGN_KEY_CHECKS=0; SOURCE /chemin/dump_donnees.sql; SET FOREIGN_KEY_CHECKS=1;"
```

L'ordre d'import doit respecter les dépendances : `warehouses` → `products` → `users` →
`inspector_warehouse_assignments` → `stock_operations` → `stock_movements` → `notifications`.

## 6. Vérification des clés étrangères et relations

```sql
-- Les 8 contrôles suivants doivent TOUS retourner 0
SELECT 'mouv_sans_entrepot' test, COUNT(*) n FROM stock_movements m
  LEFT JOIN warehouses w ON m.warehouse_id=w.id WHERE w.id IS NULL
UNION ALL SELECT 'mouv_sans_produit', COUNT(*) FROM stock_movements m
  LEFT JOIN products p ON m.product_id=p.id WHERE m.product_id IS NOT NULL AND p.id IS NULL
UNION ALL SELECT 'mouv_sans_createur', COUNT(*) FROM stock_movements m
  LEFT JOIN users u ON m.created_by=u.id WHERE m.created_by IS NOT NULL AND u.id IS NULL
UNION ALL SELECT 'notif_sans_user', COUNT(*) FROM notifications n
  LEFT JOIN users u ON n.user_id=u.id WHERE n.user_id IS NOT NULL AND u.id IS NULL
UNION ALL SELECT 'assign_sans_insp', COUNT(*) FROM inspector_warehouse_assignments a
  LEFT JOIN users u ON a.inspector_id=u.id WHERE u.id IS NULL
UNION ALL SELECT 'assign_sans_wh', COUNT(*) FROM inspector_warehouse_assignments a
  LEFT JOIN warehouses w ON a.warehouse_id=w.id WHERE w.id IS NULL
UNION ALL SELECT 'op_sans_entrepot', COUNT(*) FROM stock_operations o
  LEFT JOIN warehouses w ON o.warehouse_id=w.id WHERE w.id IS NULL
UNION ALL SELECT 'op_sans_createur', COUNT(*) FROM stock_operations o
  LEFT JOIN users u ON o.created_by=u.id WHERE u.id IS NULL;
```

## 7. Vérification des données après migration

| Contrôle | Méthode | Attendu |
|---|---|---|
| Compteurs par table | `COUNT(*)` source vs cible | identiques |
| Distribution type/statut mouvements | `GROUP BY type,status` comparée | identique |
| Encodage | `SELECT inspector_comment FROM stock_operations LIMIT 5` | accents corrects |
| Soldes de stock | recalcul entrées−sorties vérifiées par produit/magasin | identique à la source |
| Connexion applicative | `php artisan tinker` + `DB::select('SELECT 1')` | OK |
| Workflow live | création mouvement test → notification inspecteur | reçue en temps réel |

## 8. Procédure de rollback

**Le rollback est possible tant que la base source n'a pas été purgée.**

1. Basculer le `.env` applicatif vers l'ancienne connexion (base source intacte) ;
2. `php artisan config:clear && php artisan cache:clear` ;
3. Vérifier un login et une lecture de stock ;
4. Si la base source a été altérée : restaurer `backup_pre_migration_*.sql` :

```bash
mariadb -u<user> -p --default-character-set=utf8mb4 <base_source> < backup_pre_migration_YYYYMMDD_HHMMSS.sql
```

5. Consigner l'incident, ne **jamais** réessayer sans analyse de cause.

La base cible MariaDB migration peut être conservée en lecture pour investigation — ne pas la purger avant validation finale.

## 9. Checklist avant migration

- [ ] Autorisation écrite DSI
- [ ] Dump complet vérifié (taille + nombre de tables) en 2 exemplaires
- [ ] Fenêtre de maintenance validée (applicatif inaccessible ou en lecture seule)
- [ ] MariaDB cible ≥ 10.6 avec utf8mb4 partout
- [ ] `.env` de migration préparé et testé sur recette
- [ ] Plan de rollback relu par un second opérateur

## 10. Checklist après migration

- [ ] 171 migrations exécutées, 108 tables
- [ ] 8 contrôles FK à zéro
- [ ] Compteurs et distributions identiques à la source
- [ ] Accents corrects sur un échantillon
- [ ] Login web 5 portails OK
- [ ] Login API mobile magasinier + inspecteur OK
- [ ] Mouvement test → notification reçue (workflow complet)
- [ ] Sauvegarde post-migration effectuée
- [ ] Base source conservée ≥ 30 jours avant purge
