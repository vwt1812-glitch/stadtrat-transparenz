#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
mkdir -p dist
for plugin in stadtrat-transparenz stadtrat-synchronisation; do
  rm -f "dist/$plugin.zip"
  zip -q -r "dist/$plugin.zip" "$plugin" -x '*.DS_Store'
done
printf 'Pakete: %s\n' "$PWD/dist"
