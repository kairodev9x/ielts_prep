#!/usr/bin/env bash
# Run every quality gate (same as CI). Usage: scripts/check.sh
# Runs all steps even when one fails, then exits non-zero if any failed.

set -u
root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
failed=()

# Regenerates the SPA's API types and fails if they changed (ADR-0016).
api_types_up_to_date() {
  local file="$root/frontend/src/types/api/generated.ts" before
  before="$(cat "$file" 2>/dev/null)"
  php artisan typescript:transform >/dev/null || return 1
  if [ "$before" != "$(cat "$file")" ]; then
    echo "frontend/src/types/api/generated.ts was out of date and has been regenerated: review and commit it."
    return 1
  fi
}

step() {
  local name="$1"; shift
  printf '\n\033[1m▶ %s\033[0m\n' "$name"
  if "$@"; then
    printf '\033[32m✔ %s\033[0m\n' "$name"
  else
    printf '\033[31m✘ %s\033[0m\n' "$name"
    failed+=("$name")
  fi
}

if [ -f "$root/backend/artisan" ]; then
  cd "$root/backend" || exit 1
  step "backend: pint"     vendor/bin/pint --test
  step "backend: deptrac"  vendor/bin/deptrac analyse --no-progress
  step "backend: phpstan"  vendor/bin/phpstan analyse --no-progress --memory-limit=1G
  step "backend: tests"    php artisan test
  step "backend: api types" api_types_up_to_date
fi

if [ -f "$root/frontend/package.json" ]; then
  cd "$root/frontend" || exit 1
  # Use the Node version pinned in frontend/.nvmrc (the machine default may be older).
  if [ -s "${NVM_DIR:-$HOME/.nvm}/nvm.sh" ]; then
    # shellcheck disable=SC1091
    . "${NVM_DIR:-$HOME/.nvm}/nvm.sh" >/dev/null 2>&1 && nvm use --silent >/dev/null 2>&1
  fi
  step "frontend: format"    npm run --silent format:check
  step "frontend: lint"      npm run --silent lint
  step "frontend: typecheck" npm run --silent typecheck
  step "frontend: tests"     npm run --silent test
  step "frontend: build"     npx vite build --logLevel error
fi

echo
if [ ${#failed[@]} -eq 0 ]; then
  printf '\033[32mAll checks passed.\033[0m\n'
else
  printf '\033[31mFailed: %s\033[0m\n' "${failed[*]}"
  exit 1
fi
