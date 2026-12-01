# SiteStock Helm chart (for Argo CD)

Deploys the SiteStock Laravel app (website, rental catalogue, staff stock manager) without its database: MySQL comes from its own chart.

## What gets deployed

| Resource | Purpose |
|---|---|
| `Deployment` (2 replicas) | the app (Apache + PHP 8.2), probes on `/login` and `/robots.txt` |
| `Job` `…-migrate` | **Argo CD `Sync` hook**, runs `php artisan migrate --force` once per sync |
| `Service`, `Ingress`, `ConfigMap`, `ServiceAccount`, `PodDisruptionBudget` | plumbing |
| `Secret` | only when `existingSecret` is empty (throwaway environments) |

### Sync order (Argo CD sync waves)

`-1` ConfigMap/Secret → `1` **migration Job** → `2` web Deployment.
Migrations run once, before the new pods start, and wait for the database to accept connections
(up to 5 minutes, then the sync fails visibly instead of hanging).

## Before the first sync

1. **Build and push the image** from the project's `Dockerfile` (Argo CD does not build images):
   ```bash
   docker build -t ghcr.io/your-org/sitestock:1.0.0 .
   docker push ghcr.io/your-org/sitestock:1.0.0
   ```
2. **Create the Secret** in the target namespace (never commit it). Generate real values:
   ```bash
   kubectl create namespace sitestock
   kubectl -n sitestock create secret generic sitestock-secrets \
     --from-literal=APP_KEY="base64:$(openssl rand -base64 32)" \
     --from-literal=DB_PASSWORD="$(openssl rand -hex 24)"
   ```
   With GitOps, produce the same Secret via Sealed Secrets / External Secrets / SOPS instead.
   Do **not** reuse the `APP_KEY` from `docker-compose.yaml`: it is public in the repository.
3. Edit `helm/argocd-application.yaml` (repo URL, image, host) and `kubectl apply -n argocd -f` it.

## First staff account

Seeding is off by default. After the first sync, create the first staff user (also printed by `helm` NOTES):

```bash
kubectl -n sitestock exec deploy/sitestock -- php artisan tinker --execute='
$u = new App\Models\User(["name" => "Admin", "email" => "admin@example.com", "password" => Hash::make("CHOOSE-A-LONG-PASSWORD")]);
$u->role = "staff"; $u->save();'
```

Further accounts are managed from **Stock manager → Team**.
`seed.enabled=true` loads demo equipment and demo accounts: for demo/staging only (needs `SEED_PASSWORD` in the Secret).

## Configuration

See `values.yaml`; the important ones:

| Value | Default | Notes |
|---|---|---|
| `image.repository` / `image.tag` | placeholder / chart `appVersion` | set both |
| `existingSecret` | `""` | Secret with `APP_KEY`, `DB_PASSWORD` |
| `ingress.host`, `ingress.className`, `ingress.tls.*` | `stock.example.com` | |
| `database.*` | `sitestock-db:3306` | MySQL deployed apart |
| `config.sessionDriver` / `config.cacheDriver` | `database` | shared across replicas (sessions survive any pod, login throttling is global) |
| `config.trustedProxies` | `*` | lets Laravel see `https` behind the ingress |
| `config.appDebug` | `false` | never enable in production |
| `config.company.*` | placeholders | public contact details on the website |

## Good to know

- **The database is not part of this chart.** Production: Bitnami `mysql` chart and a daily dump (`deploy/base`).
- **Rollbacks:** migrations only move forward. Keep schema changes backward compatible so a rollback of the image works.
- **The container runs Apache as `www-data`** on port 80, allowed by the `ip_unprivileged_port_start` sysctl.
- **Not validated against a live cluster** in the environment this chart was written in; it was linted, rendered and
  schema-checked (see the commands below). Do a first sync on a staging namespace.

## Check the chart locally

```bash
helm lint helm/sitestock --set secrets.appKey=x --set secrets.dbPassword=x
helm template sitestock helm/sitestock --set existingSecret=sitestock-secrets | kubectl apply --dry-run=client -f -
```
