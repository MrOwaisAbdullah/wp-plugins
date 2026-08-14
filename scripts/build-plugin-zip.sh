#!/usr/bin/env bash
# Builds a clean, installable zip for one plugin — thin wrapper around
# build-plugin-zip.py (the actual zipping logic; see that file's docstring
# for why Python's zipfile module is used instead of the `zip` CLI).
#
# Usage: ./scripts/build-plugin-zip.sh <plugin-slug>
#   e.g. ./scripts/build-plugin-zip.sh speedline-tracking
#        → dist/speedline-tracking-0.1.0.zip

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

if [ $# -ne 1 ]; then
	echo "usage: $0 <plugin-slug>" >&2
	exit 1
fi

python3 "$SCRIPT_DIR/build-plugin-zip.py" "$1"
