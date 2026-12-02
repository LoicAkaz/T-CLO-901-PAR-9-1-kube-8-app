# Déploiement de l'application

| Application ArgoCD (dépôt infra) | Source | Contenu |
|---|---|---|
| `sitestock-config` | dépôt infra | namespace, volumes EFS, SealedSecret |
| `sitestock-db` | chart Bitnami `mysql` (ADR-0018) | MySQL 8.4 |
| `sitestock` | `chart/`, valeurs `overlays/prod/values.yaml` | application |
| `sitestock-backup` | `overlays/prod` | CronJob de sauvegarde (`base/`) |

Publication d'une version : voir [README](../README.md#publier-une-version) ; le merge de la PR de bump déploie.

## Vérifier le chart

```bash
helm lint deploy/chart -f deploy/overlays/prod/values.yaml
helm template sitestock deploy/chart -n sitestock -f deploy/overlays/prod/values.yaml
```

## Premier compte staff

Le seed est désactivé en production. Les comptes suivants se gèrent dans **Stock manager → Team**.

```bash
kubectl -n sitestock exec deploy/sitestock -- php artisan tinker --execute='
$u = new App\Models\User(["name" => "Admin", "email" => "admin@example.com", "password" => Hash::make("CHOOSE-A-LONG-PASSWORD")]);
$u->role = "staff"; $u->save();'
```

## Sauvegarde

- CronJob `sitestock-db-backup` : `mysqldump` compressé, du lundi au vendredi à 20:15 (heure de Paris),
  dans la plage d'activité du cluster. S'il a manqué l'heure d'au plus 3 h, il part au démarrage.
- Volume `sitestock-db-backup` (access point EFS dédié, `Retain`), fichiers
  `sitestock-AAAAMMJJ-HHMMSS.sql.gz`, 7 conservés.

Sauvegarde à la main :

```
kubectl -n sitestock create job --from=cronjob/sitestock-db-backup sitestock-db-backup-manuel
kubectl -n sitestock logs job/sitestock-db-backup-manuel
kubectl -n sitestock delete job sitestock-db-backup-manuel
```

## Restauration

**Jamais directement sur la base en service.** On restaure dans une base `restore_test`, on compare, on décide.

1. Monter le PVC `sitestock-db-backup` en lecture seule dans un pod temporaire (labels
   `app.kubernetes.io/name` et `part-of`, requests et limits : politiques d'admission).
2. Créer la base `restore_test` sur `sitestock-db-0` avec le compte root
   (mot de passe : fichier `$MYSQL_ROOT_PASSWORD_FILE` du pod).
3. Restaurer :
   `kubectl -n sitestock exec <pod> -- gzip -dc /backup/<fichier> | kubectl -n sitestock exec -i sitestock-db-0 -c mysql -- bash -c 'MYSQL_PWD=$(cat $MYSQL_ROOT_PASSWORD_FILE) mysql -uroot restore_test'`
4. Comparer le nombre de lignes par table, puis supprimer `restore_test` et le pod temporaire.

Remplacer la base en service est une opération à part, avec la validation d'une seconde personne.

### Test du 2026-12-01

Namespace jetable, mêmes chart, image et volumes que la production : sauvegarde de 53 Ko, rotation
vérifiée avec `KEEP=1`, restauration des 11 tables avec les mêmes comptes (hors `sessions`, qui reçoit des
écritures entre le dump et la comparaison), données intactes après recréation du pod de la base.
