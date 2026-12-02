# Plan — app/

Périmètre et limites : [README.md](README.md). Jalons visés : **M3** (application de test), **M5** (application réelle).

## Terminé quand

- L'application est `Synced` + `Healthy` dans ArgoCD, servie en HTTPS.
- Un commit sur le code déploie une nouvelle version sans coupure.
- Une version défectueuse ne remplace pas la version en service.
- Les données de la base persistent quand le pod est recréé.
- Les manifests passent les politiques d'admission du dépôt infra.

---

## 1. Application de test (M3)

Pour M3, l'application de test `whoami` est livrée dans le dépôt infra ([docs/gitops.md du dépôt principal](https://github.com/EpitechMscProPromo2027/T-CLO-901-PAR-9-1-kube-8/blob/main/docs/gitops.md)), car le dépôt app n'existe pas avant M5. Les tâches ci-dessous qui supposent le dépôt app (`deploy/`, `app.<ip>.sslip.io`) restent à faire avec lui.

- [x] Chart minimal (Deployment, Service, Ingress TLS) avec une image publique
- [x] `deploy/base/` + `deploy/overlays/prod/`
- [x] Vérifier le chemin complet : commit → ArgoCD → HTTPS sur `app.<ip>.sslip.io`
- [ ] Corriger les avertissements des politiques d'admission (mode audit) dès ce stade

## 2. Analyse et image (M5)

- [x] Analyser le docker-compose (services, ports, volumes, env, dépendances)
- [x] Dockerfile optimisé (multi-stage, non-root, image légère)
- [x] Publier l'image sur **GHCR public** (ADR-0028) : tirée sans `imagePullSecret`

## 3. Chart Helm maison (M5)

- [x] Deployment, Service, Ingress (TLS), ConfigMap, Secret (scellé), HPA optionnel
- [x] 2 réplicas, anti-affinité `required` sur `kubernetes.io/hostname`
- [x] `RollingUpdate` : `maxUnavailable: 0`, `maxSurge: 1`, `progressDeadlineSeconds`
- [x] readinessProbe + livenessProbe
- [x] requests/limits, labels `app.kubernetes.io/*`
- [x] `helm lint` et `helm template` sans erreur

## 4. Base de données (M5)

- [x] Trancher l'ADR-0018 une fois la BDD connue
- [x] BDD via **chart officiel** avec PV sur EFS (permissions UID/GID vérifiées)
- [x] Identifiants en SealedSecret
- [x] CronJob `mysqldump` quotidien vers EFS, 7 dernières sauvegardes conservées
- [x] Tester une restauration depuis une sauvegarde

## 5. Livraison (M5)

- [ ] Workflow de publication (ADR-0029) : tests → version semver → push GHCR avec `GITHUB_TOKEN` → tag `vX.Y.Z` → PR de bump du tag dans `deploy/overlays/prod/values.yaml` (écrit ; à valider au premier merge, réglages du propriétaire requis)
- [x] Vérifier dans ArgoCD : **Synced** + **Healthy**

## 6. Scénarios de rollout (M5, rejoués en M6)

- [ ] Préparer une **v2 fonctionnelle** : commit → sync ArgoCD → rollout sans coupure
- [ ] Préparer une **v3 défectueuse** (readinessProbe en échec) : la v2 continue de servir
- [ ] Script de test de disponibilité (boucle `curl` pendant le rollout)

## 7. Documentation

- [ ] `docs/gitops.md` (partie application) : déploiement d'une nouvelle version
- [ ] `docs/operations.md` (partie application) : sauvegarde et restauration de la BDD
- [ ] Dashboard Grafana de l'application (Golden Signals)

## Bonus

- [ ] Argo Rollouts en canary
- [ ] Scan de l'image et du chart (Trivy)
