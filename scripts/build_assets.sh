#!/usr/bin/env bash
# abdullah fayyaz
# Minifies the theme CSS and JS with esbuild (downloaded on demand by npx). Run from anywhere:  bash scripts/build_assets.sh
# The theme loads main.min.css / main.min.js when they exist, otherwise the readable source files.
set -euo pipefail
cd "$(dirname "$0")/../theme/confused/assets"
npx --yes esbuild css/main.css --minify --outfile=css/main.min.css
npx --yes esbuild js/main.js --minify --target=es2018 --outfile=js/main.min.js
ls -la css/main.min.css js/main.min.js
