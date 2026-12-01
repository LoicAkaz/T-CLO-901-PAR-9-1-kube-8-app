# Déploiement de l'application

| Application ArgoCD (dépôt infra) | Source | Contenu |
|---|---|---|
| `sitestock-config` | dépôt infra | namespace, volumes EFS, SealedSecret |
| `sitestock-db` | chart Bitnami `mysql` (ADR-0018) | MySQL 8.4 |
| `sitestock` | chart `stock_app/sample-app-master/helm/sitestock`, valeurs `overlays/prod/values.yaml` | application |
| `sitestock-backup` | `overlays/prod` | CronJob de sauvegarde (`base/`) |

Publication d'une version : `./release.sh`, puis merge de la PR de bump du tag.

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

## Bascule depuis l'ancienne base

L'ancien StatefulSet `sitestock-mysql` est retiré par ArgoCD ; son volume reste (`Retain`).

1. Merger la PR du dépôt app. ArgoCD ne synchronise plus `sitestock` (fichier de valeurs déplacé) :
   l'application continue de tourner telle quelle.
2. `./release.sh`, puis merger la PR de bump du tag.
3. `mysqldump` de l'ancienne base vers un fichier, puis merger la PR du dépôt infra.
4. Une fois `sitestock-db-0` prêt, charger ce fichier dans `app_database`.
5. Vérifier `Synced` + `Healthy`, la page de connexion et le nombre de lignes par table.

Retour arrière : revert dans les deux dépôts ; l'ancien volume est retrouvé tel quel.
