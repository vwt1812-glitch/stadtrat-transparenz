#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
mkdir -p dist
rm -f dist/stadtrat-transparenz.zip dist/stadtrat-synchronisation.zip
zip -q -r dist/stadtrat-transparenz.zip stadtrat-transparenz -x '*.DS_Store'
printf 'Paket: %s\n' "$PWD/dist/stadtrat-transparenz.zip"
