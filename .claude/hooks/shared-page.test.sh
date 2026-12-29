#!/usr/bin/env bash
set -uo pipefail
SCRIPT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)/scripts/shared-page.sh"
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT
ROOT="$TMP/repo"; SOURCE="$TMP/source"
mkdir -p "$ROOT/.claude/scripts" "$ROOT/js" "$SOURCE/js" "$SOURCE/css" "$SOURCE/images" "$SOURCE/fonts"
export SHARED_PAGE_ROOT="$ROOT" SHARED_PAGE_SOURCE="$SOURCE"
START="        Reversi.start('#reversi');"
OG='    <meta property="og:image" content="https://reversigo.onrender.com/images/preview.png">'
write_source() {
  rm -rf "$SOURCE"; mkdir -p "$SOURCE/js" "$SOURCE/css" "$SOURCE/images" "$SOURCE/fonts"
  for d in js css images fonts; do printf source > "$SOURCE/$d/file name.txt"; done
  printf '%s\n%s\n' "$START" "$OG" > "$SOURCE/index.html"
  printf '{"name":"page"}\n' > "$SOURCE/manifest.json"
}
invoke() { bash "$SCRIPT" "$@"; }
fail=0; pass=0
check() { local name=$1; shift; if "$@"; then echo "ok - $name"; pass=$((pass+1)); else echo "FAIL - $name"; fail=$((fail+1)); fi; }
sync_ok() { invoke sync v1.2.3 >/dev/null; }
check_sync_check() { write_source; sync_ok && invoke check >"$TMP/out" && grep -Fxq 'the page matches reversigo v1.2.3' "$TMP/out" && grep -Fxq "        Reversi.start('#reversi', { url: './scripts/Controller/index.php', para: 'fields', storage: 'php', dialect: 'legacy', features: ['resume', 'redraw', 'undo', 'changeSettings', 'Moves', 'GameResult', 'Type3'] });" "$ROOT/index.html" && grep -Fxq '    <meta property="og:image" content="https://reversiphp.onrender.com/images/preview.png">' "$ROOT/index.html"; }
check 'sync, check, startup and og image rewrites' check_sync_check
check_no_final_newline() { write_source; printf '%s\n%s' "$START" "$OG" > "$SOURCE/index.html"; sync_ok && [[ $(tail -c 1 "$ROOT/index.html" | wc -l) -eq 0 ]] && invoke check >/dev/null; }
check 'preserves an index without a final newline' check_no_final_newline
check_changed() { write_source; sync_ok; printf changed > "$ROOT/js/file name.txt"; ! invoke check >/dev/null 2>&1; }
check 'detects changed file' check_changed
check_extra() { write_source; sync_ok; : > "$ROOT/css/extra name.txt"; ! invoke check >/dev/null 2>&1; }
check 'detects extra empty file' check_extra
check_missing_file() { write_source; : > "$SOURCE/images/empty.txt"; sync_ok; rm "$ROOT/images/empty.txt"; ! invoke check >/dev/null 2>&1; }
check 'detects missing empty file' check_missing_file
check_missing_dir() { write_source; sync_ok; rm -rf "$ROOT/fonts"; ! invoke check >/dev/null 2>&1; }
check 'detects missing directory' check_missing_dir
# Newer diff versions put quotes around names that contain spaces.
check_all_diffs() { write_source; sync_ok; printf changed > "$ROOT/js/file name.txt"; printf extra > "$ROOT/fonts/extra.txt"; ! invoke check >"$TMP/out" 2>&1 && tr -d "'" <"$TMP/out" >"$TMP/plain" && grep -q 'file name.txt differ' "$TMP/plain" && grep -q 'extra.txt' "$TMP/plain"; }
check 'reports every difference' check_all_diffs
check_index_manifest() { write_source; sync_ok; printf altered > "$ROOT/index.html"; ! invoke check >/dev/null 2>&1 || return 1; sync_ok; printf altered > "$ROOT/manifest.json"; ! invoke check >/dev/null 2>&1; }
check 'detects index and manifest byte changes' check_index_manifest
check_missing_manifest() { write_source; sync_ok; rm "$ROOT/manifest.json"; ! invoke check >/dev/null 2>&1; }
check 'detects missing manifest' check_missing_manifest
check_missing_source_manifest() { write_source; sync_ok; before=$(find "$ROOT" -type f -print0 | sort -z | xargs -0 sha256sum); rm "$SOURCE/manifest.json"; ! invoke sync v2.0.0 >/dev/null 2>&1 && [[ $(find "$ROOT" -type f -print0 | sort -z | xargs -0 sha256sum) == "$before" ]]; }
check 'rejects a missing source manifest without changes' check_missing_source_manifest
unchanged_invalid_index() {
  write_source; sync_ok
  before=$(find "$ROOT" -type f -print0 | sort -z | xargs -0 sha256sum)
  for mode in missing duplicate; do
    write_source
    if [[ $mode == missing ]]; then sed -i '/Reversi.start/d' "$SOURCE/index.html"; else printf '%s\n' "$START" >> "$SOURCE/index.html"; fi
    ! invoke sync v2.0.0 >/dev/null 2>&1 || return 1
    after=$(find "$ROOT" -type f -print0 | sort -z | xargs -0 sha256sum)
    [[ $after == "$before" ]] || return 1
  done
}
check 'missing or duplicate startup leaves repository unchanged' unchanged_invalid_index
unchanged_invalid_og() {
  write_source; sync_ok
  before=$(find "$ROOT" -type f -print0 | sort -z | xargs -0 sha256sum)
  for mode in missing duplicate; do
    write_source
    if [[ $mode == missing ]]; then sed -i '/og:image/d' "$SOURCE/index.html"; else printf '%s\n' "$OG" >> "$SOURCE/index.html"; fi
    ! invoke sync v2.0.0 >/dev/null 2>&1 || return 1
    [[ $(find "$ROOT" -type f -print0 | sort -z | xargs -0 sha256sum) == "$before" ]] || return 1
  done
}
check 'missing or duplicate og image leaves repository unchanged' unchanged_invalid_og
check_unknown() {
  write_source; sync_ok; printf keep > "$ROOT/kept.txt"; before=$(find "$ROOT" -type f -print0 | sort -z | xargs -0 sha256sum)
  for entry in 'unknown file.txt' '.unknown-dir'; do
    [[ $entry == .* ]] && mkdir "$SOURCE/$entry" || printf unknown > "$SOURCE/$entry"
    ! invoke sync v2.0.0 >/dev/null 2>&1 && ! invoke check >/dev/null 2>&1 || return 1
    [[ $(find "$ROOT" -type f -print0 | sort -z | xargs -0 sha256sum) == "$before" ]] || return 1
    rm -rf "$SOURCE/$entry"
  done
}
check 'unknown source entries fail without changes' check_unknown
check_replacement_keep() { write_source; mkdir -p "$ROOT/js"; printf old > "$ROOT/js/old.txt"; printf keep > "$ROOT/scripts.keep"; printf keep > "$ROOT/README.md"; mkdir -p "$ROOT/scripts/Controller"; printf keep > "$ROOT/scripts/Controller/index.php"; sync_ok && [[ ! -e $ROOT/js/old.txt && -f $ROOT/scripts.keep && -f $ROOT/README.md && -f $ROOT/scripts/Controller/index.php && $(cat "$ROOT/.claude/scripts/shared-page.version") == v1.2.3 ]]; }
check 'replaces page directories, writes version and keeps other files' check_replacement_keep
check_invalid_tag() { write_source; rm -f "$ROOT/.claude/scripts/shared-page.version"; ! invoke sync v1.2 >/dev/null 2>&1 && [[ ! -e $ROOT/.claude/scripts/shared-page.version ]]; }
check 'invalid tag fails without version file' check_invalid_tag

echo "$pass passed, $fail failed"
[[ $fail -eq 0 ]]
