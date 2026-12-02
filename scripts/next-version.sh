#!/usr/bin/env bash
# Prochaine version semver (X.Y.Z, sans « v ») d'après les commits conventionnels depuis le dernier tag vX.Y.Z :
#   `type!:` ou `BREAKING CHANGE` -> majeur ; `feat` -> mineur ; tout le reste -> correctif.
# Sans tag, la base est 0.0.0. Sans commit depuis le dernier tag, n'affiche rien (rien à publier).
set -euo pipefail

last="$(git describe --tags --abbrev=0 --match 'v[0-9]*.[0-9]*.[0-9]*' 2>/dev/null || true)"
range="${last:+${last}..}HEAD"
[ -n "$(git rev-list --max-count=1 "$range")" ] || exit 0

IFS=. read -r major minor patch <<< "${last#v}"
major=${major:-0}; minor=${minor:-0}; patch=${patch:-0}

# variables et non tubes : `grep -q` quitte au premier match, git log reçoit SIGPIPE et pipefail fausse le test
subjects="$(git log --format=%s "$range")"
bodies="$(git log --format=%B "$range")"

if grep -qE '^[a-z]+(\([^)]*\))?!:' <<< "$subjects" || grep -q '^BREAKING CHANGE' <<< "$bodies"; then
  echo "$((major + 1)).0.0"
elif grep -qE '^feat(\([^)]*\))?:' <<< "$subjects"; then
  echo "${major}.$((minor + 1)).0"
else
  echo "${major}.${minor}.$((patch + 1))"
fi
