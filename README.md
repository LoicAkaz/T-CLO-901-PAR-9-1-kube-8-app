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
release.sh           build, push sur GHCR, PR de bump de l'image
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

`./release.sh` depuis `main` (pas de CI), puis merge de la PR ouverte. L'image est publiée dans le paquet
GHCR du dépôt, `ghcr.io/loicakaz/t-clo-901-par-9-1-kube-8-app`, qui doit rester public.
À lancer avec le compte propriétaire du dépôt.

Déploiement, sauvegarde et restauration : [deploy/README.md](deploy/README.md).
