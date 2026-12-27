#!/usr/bin/env bash
set -euo pipefail

root=$(cd "$(dirname "$0")/../.." && pwd)
mode=${1:-}
if [ "$#" -gt 1 ] || { [ -n "$mode" ] && [ "$mode" != "--check" ]; }; then
    echo "usage: $0 [--check]" >&2
    exit 2
fi
if ! command -v npx >/dev/null 2>&1; then
    echo "npx not found" >&2
    exit 127
fi

status=0
for source in js/func.js js/ReversiSetting.js; do
    target=${source%.js}.min.js
    tmp=$(mktemp "${TMPDIR:-/tmp}/minify.XXXXXX")
    if ! npx --yes terser@5.51.4 "$root/$source" -c -m --comments false >"$tmp"; then
        rm -f "$tmp"
        echo "terser failed for $source" >&2
        exit 1
    fi
    if [ "$mode" = "--check" ]; then
        if ! cmp -s "$tmp" "$root/$target"; then
            echo "$target is out of date"
            status=1
        fi
        rm -f "$tmp"
    else
        # mktemp creates 0600 files; the web server must be able to read these.
        chmod 644 "$tmp"
        mv "$tmp" "$root/$target"
    fi
done
exit "$status"
