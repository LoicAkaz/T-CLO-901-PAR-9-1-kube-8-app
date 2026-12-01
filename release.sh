#!/usr/bin/env bash
# Publie une version de l'application depuis un poste (pas de CI, ADR-0023) :
#   1. build de l'image depuis stock_app/sample-app-master
#   2. push sur GHCR, tag = SHA court du commit courant (jamais « latest »)
#   3. PR de bump du tag dans deploy/overlays/prod/values.yaml : le merge de cette PR déclenche le déploiement par ArgoCD
# Prérequis : docker, gh connecté avec les droits write:packages, arbre Git propre, branche main à jour.
set -euo pipefail

IMAGE="ghcr.io/loicakaz/sitestock"
CONTEXT="stock_app/sample-app-master"
VALUES="deploy/overlays/prod/values.yaml"
REPO_URL="https://github.com/LoicAkaz/T-CLO-901-PAR-9-1-kube-8-app"

cd "$(git rev-parse --show-toplevel)"

if [ -n "$(git status --porcelain)" ]; then
  echo "Arbre Git non propre : committer ou annuler les changements avant de publier." >&2
  exit 1
fi
if [ "$(git branch --show-current)" != "main" ]; then
  echo "Publier depuis la branche main (actuelle : $(git branch --show-current))." >&2
  exit 1
fi
git fetch -q origin main
if [ "$(git rev-parse HEAD)" != "$(git rev-parse origin/main)" ]; then
  echo "main local différent de origin/main : git pull --ff-only d'abord." >&2
  exit 1
fi

TAG="$(git rev-parse --short=7 HEAD)"
echo "==> Build ${IMAGE}:${TAG}"
# les nœuds sont en amd64 : sans --platform, un poste arm64 publie une image inutilisable
docker build --platform linux/amd64 \
  --label "org.opencontainers.image.source=${REPO_URL}" \
  --label "org.opencontainers.image.revision=$(git rev-parse HEAD)" \
  -t "${IMAGE}:${TAG}" "${CONTEXT}"

echo "==> Push sur GHCR"
gh auth token | docker login ghcr.io -u "$(gh api user --jq .login)" --password-stdin >/dev/null
docker push "${IMAGE}:${TAG}"

echo "==> PR de bump du tag"
BRANCH="chore/bump-image-${TAG}"
git checkout -q -b "${BRANCH}"
sed -i -E "s|^(  tag: ).*|\1\"${TAG}\"|" "${VALUES}"
git add "${VALUES}"
git commit -q -m "chore(app): bump the image tag to ${TAG}"
git push -q -u origin "${BRANCH}"
gh pr create --base main --head "${BRANCH}" \
  --title "chore(app): bump the image tag to ${TAG}" \
  --body "Déploie l'image \`${IMAGE}:${TAG}\` (commit \`${TAG}\`). Le merge déclenche la synchronisation d'ArgoCD.

Rollback : revert du commit de merge, ArgoCD redéploie le tag précédent."
git checkout -q main
echo "Terminé. Merger la PR pour déployer ${TAG}."
