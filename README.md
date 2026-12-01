# app/

Scope **application** du GitOps : l'application convertie depuis docker-compose, sa base de données
et sa chaîne de livraison. Le code et les manifests vivent dans le dépôt distinct `T-CLO-901-PAR-9-1-kube-8-app` (ADR-0008). Ce dossier
n'en porte que le périmètre et le plan, et migre vers ce dépôt à sa création.

## Responsabilité

- Image de l'application : Dockerfile, publication sur GHCR public (ADR-0028).
- Chart Helm maison de l'application.
- Base de données par chart officiel, PV sur EFS, CronJob de sauvegarde (ADR-0018).
- Overlays kustomize et valeurs Helm de déploiement.
- Stratégie de rollout et anti-affinité (ADR-0017).
- Script de publication lancé depuis un poste : build, push, PR de mise à jour du tag d'image (pas de CI, ADR-0023).

## Limite

- Le stockage, le TLS, l'Ingress controller, Sealed Secrets et les politiques d'admission sont
  fournis par le [dépôt infra](https://github.com/LoicAkaz/T-CLO-901-PAR-9-1-kube-8-infra). Ce dossier les consomme, il ne les installe pas.
- L'Application ArgoCD qui déploie ce dossier est déclarée dans le dépôt infra.

## Structure cible

```
app/
├── Dockerfile
├── release.sh               # build, push GHCR, PR de bump du tag (ADR-0023)
├── chart/                   # chart Helm maison
│   ├── Chart.yaml
│   ├── values.yaml
│   └── templates/
└── deploy/                  # cible de l'Application ArgoCD
    ├── base/                # chart applicatif, base de données, CronJob
    └── overlays/prod/       # valeurs et tag d'image de production
```

Pas de workflow de CI (ADR-0023) : la publication passe par `release.sh`, lancé depuis un poste.

## Suivi

Tâches : [PLAN.md](PLAN.md). Jalons et contrats avec les autres domaines : [../PLAN.md](../PLAN.md).
