#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/../backend"

if ! cmp -s package-lock.json node_modules/.megurume-package-lock.json; then
  npm ci --include=dev
  cp package-lock.json node_modules/.megurume-package-lock.json
fi

npm run build
