#!/usr/bin/env bash
# Genera build/frucomedia-catalogo-moderno.zip con la carpeta del plugin lista para instalar en WordPress.
set -euo pipefail
cd "$(dirname "$0")/.."
rm -rf build && mkdir -p build/frucomedia-catalogo-moderno
tar --exclude='./.git' --exclude='./.github' --exclude='./build' --exclude='./bin' --exclude='./docs' --exclude='./.gitignore' --exclude='./.gitattributes' -cf - . | tar -xf - -C build/frucomedia-catalogo-moderno
(cd build && zip -rq frucomedia-catalogo-moderno.zip frucomedia-catalogo-moderno)
echo "build/frucomedia-catalogo-moderno.zip"
