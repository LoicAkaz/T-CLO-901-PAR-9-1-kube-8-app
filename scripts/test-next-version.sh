#!/usr/bin/env bash
# Autotest de next-version.sh dans un dépôt jetable : bash scripts/test-next-version.sh
set -euo pipefail
SCRIPT="$(cd "$(dirname "$0")" && pwd)/next-version.sh"
T="$(mktemp -d)"; trap 'rm -rf "$T"' EXIT
cd "$T"
git init -q . && git config user.email t@t && git config user.name t
c() { git commit -q --allow-empty -m "$1"; }
check() { [ "$("$SCRIPT")" = "$1" ] && echo "ok  $1" || { echo "FAIL attendu '$1', obtenu '$("$SCRIPT")'"; exit 1; }; }

c "fix(app): first";             check "0.0.1"
c "feat(app): second";           check "0.1.0"
git tag v0.1.0;                  check ""
c "chore: nothing special";      check "0.1.1"
c "feat: new thing";             check "0.2.0"
c "fix!: breaking";              check "1.0.0"
git tag v1.0.0
c "docs: x" ; git commit -q --allow-empty -m "refactor: y" -m "BREAKING CHANGE: z"; check "2.0.0"
git tag v2.0.0
c "fix: patch only";             check "2.0.1"
git tag v2.0.1; c "feat(x): after patch"; check "2.1.0"
git tag v2.1.0; c "feat: a"; git tag v2.9.9 HEAD~0 2>/dev/null; c "fix: b"; check "2.9.10"
# historique long : un match précoce ne doit pas fausser le résultat (SIGPIPE de git log)
git tag v3.0.0
# corps par stdin : un argument de 300 Ko dépasse la limite d'un seul argument sous Linux
{ echo "chore: old"; echo; head -c 300000 /dev/zero | tr '\0' x; } | git commit -q --allow-empty -F -
git commit -q --allow-empty -m "feat: new"
check "3.1.0"
echo "tout est bon"
