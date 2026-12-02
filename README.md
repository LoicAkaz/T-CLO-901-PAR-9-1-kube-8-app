# SiteStock

Application Laravel 8 (PHP 8.2, MySQL) de location de matériel : site public, catalogue, gestion de stock.
Déployée sur le cluster k3s par ArgoCD ; la plateforme est dans le
[dépôt infra](https://github.com/LoicAkaz/T-CLO-901-PAR-9-1-kube-8-infra).

## Arborescence

```
src/                 code de l'application
  Dockerfile         image de production (multi-stage, non-root)
  docker-compose.yaml  développement local
deploy/              tout ce qu'ArgoCD déploie
  chart/             chart Helm de l'application
  base/              CronJob de sauvegarde de la base
  overlays/prod/     valeurs et image de production
scripts/            calcul de version (+ autotest)
.github/workflows/  publication : tests, version, image, PR de bump
PLAN.md              tâches
```

## Développement local

```bash
cd src
export APP_KEY="base64:$(openssl rand -base64 32)"
docker compose up --build              # http://localhost:9081
docker compose exec app php artisan db:seed   # données de démonstration
```

## Publier une version

Automatique (ADR-0029). Un merge sur `main` qui touche `src/` lance le workflow `release` :

1. tests phpunit sur MySQL, `helm lint` et `helm template` ;
2. calcul de la version d'après les commits conventionnels depuis le dernier tag `vX.Y.Z`
   (`feat` → mineur, `type!:` ou `BREAKING CHANGE` → majeur, le reste → correctif) ;
3. image `ghcr.io/loicakaz/t-clo-901-par-9-1-kube-8-app:X.Y.Z` dans le paquet du dépôt (`GITHUB_TOKEN`, aucun jeton personnel) ;
4. tag Git `vX.Y.Z` et PR de bump du tag dans `deploy/overlays/prod/values.yaml`.

Le merge de cette PR déploie (ArgoCD). Réglages à faire une fois par le propriétaire :
*Settings → Actions → General → Allow GitHub Actions to create pull requests*, et sur le paquet
*Package settings → Manage Actions access → ajouter ce dépôt (Write)*. Le paquet doit rester public.

Déploiement, sauvegarde et restauration : [deploy/README.md](deploy/README.md).
