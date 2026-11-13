#!/usr/bin/env bash
# Serve the app for the QA sweep / Playwright showcase specs on :8123 using the
# *built* assets in public/build (no Vite dev server).
#
# This script builds nothing. Build first when the front end has changed:
#   npm run build
#
# Usage:
#   scripts/qa/serve.sh            # foreground; Ctrl-C to stop (restores public/hot)
#   PORT=9000 scripts/qa/serve.sh
#
# Then, in another shell:
#   node scripts/qa/screenshot-routes.mjs http://127.0.0.1:8123
#   APP_URL=http://127.0.0.1:8123 npx playwright test showcase
#
# Why public/hot is moved aside: while it exists, Laravel's @vite directive points
# the page at the Vite dev server (http://[::1]:5173) instead of public/build. With
# no dev server running every page would render blank. It is restored on exit.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
PORT="${PORT:-8123}"
cd "$ROOT"

if [[ ! -f public/build/manifest.json ]]; then
  echo "public/build/manifest.json missing — run 'npm run build' first." >&2
  exit 1
fi

HOT_MOVED=0
if [[ -f public/hot ]]; then
  mv public/hot public/hot.qa-aside
  HOT_MOVED=1
  echo "Moved public/hot aside (will restore on exit)."
fi

restore() {
  if [[ "$HOT_MOVED" == 1 && -f public/hot.qa-aside ]]; then
    mv public/hot.qa-aside public/hot
    echo "Restored public/hot."
  fi
}
trap restore EXIT INT TERM

echo "Serving $ROOT on http://127.0.0.1:$PORT (built assets)."
php artisan serve --host=127.0.0.1 --port="$PORT"
