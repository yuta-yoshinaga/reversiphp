#!/usr/bin/env bash
set -euo pipefail

root=${SHARED_PAGE_ROOT:-$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)}
version_file="$root/.claude/scripts/shared-page.version"
source_dirs=(js css images fonts)
usage() { echo "usage: shared-page.sh sync <tag> | check" >&2; exit 2; }
[[ $# -ge 1 ]] || usage
command=$1
case "$command" in
  sync) [[ $# -eq 2 ]] || usage; requested_tag=$2; [[ $requested_tag =~ ^v[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "invalid tag: $requested_tag" >&2; exit 1; } ;;
  check) [[ $# -eq 1 ]] || usage ;;
  *) usage ;;
esac
temp=$(mktemp -d)
trap 'rm -rf "$temp"' EXIT
if [[ -n ${SHARED_PAGE_SOURCE:-} ]]; then
  source_root=$SHARED_PAGE_SOURCE
else
  if [[ $command == sync ]]; then source_tag=$requested_tag
  else
    [[ -f $version_file ]] || { echo "missing $version_file" >&2; exit 1; }
    IFS= read -r source_tag < "$version_file" || true
    [[ $source_tag =~ ^v[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "invalid tag in $version_file" >&2; exit 1; }
  fi
  archive="$temp/source.tar.gz"
  curl -fsSL --retry 5 --retry-all-errors --max-time 60 "https://github.com/yuta-yoshinaga/reversigo/archive/refs/tags/$source_tag.tar.gz" -o "$archive"
  mkdir "$temp/archive"
  tar -xzf "$archive" -C "$temp/archive"
  source_root=$(find "$temp/archive" -mindepth 1 -maxdepth 1 -type d -print -quit)/public
fi
for entry in "$source_root"/.[!.]* "$source_root"/..?* "$source_root"/*; do
  [[ -e $entry || -L $entry ]] || continue
  name=${entry##*/}
  if [[ $name != index.html && $name != manifest.json && ! " ${source_dirs[*]} " =~ " $name " ]]; then
    echo "unknown entry in source: $name" >&2; exit 1
  fi
done
for name in "${source_dirs[@]}"; do [[ -d "$source_root/$name" ]] || { echo "missing source $name" >&2; exit 1; }; done
[[ -f "$source_root/index.html" ]] || { echo "missing source index.html" >&2; exit 1; }
[[ -f "$source_root/manifest.json" ]] || { echo "missing source manifest.json" >&2; exit 1; }
python3 -I - "$source_root/index.html" "$temp/index.html" <<'PY'
import pathlib, sys
source = pathlib.Path(sys.argv[1]).read_bytes()
replacements = (
    (b"        Reversi.start('#reversi');", b"        Reversi.start('#reversi', { url: './scripts/Controller/index.php', para: 'fields', storage: 'php', dialect: 'legacy', features: ['resume', 'redraw', 'undo', 'changeSettings', 'Moves', 'GameResult', 'Type3'] });"),
    (b'    <meta property="og:image" content="https://reversigo.onrender.com/images/preview.png">', b'    <meta property="og:image" content="https://reversiphp.onrender.com/images/preview.png">'),
)
lines = source.splitlines(keepends=True)
for old, new in replacements:
    matches = [i for i, line in enumerate(lines) if line.removesuffix(b"\n").removesuffix(b"\r") == old]
    if len(matches) != 1:
        raise SystemExit(f"expected exactly one index line, found {len(matches)}")
    lines[matches[0]] = new + (b"\r\n" if lines[matches[0]].endswith(b"\r\n") else b"\n" if lines[matches[0]].endswith(b"\n") else b"")
result = b"".join(lines)
if b"reversigo.onrender.com" in result:
    raise SystemExit("reversigo.onrender.com remains in rewritten index.html")
pathlib.Path(sys.argv[2]).write_bytes(result)
PY
stage="$temp/page"
mkdir "$stage"
for name in "${source_dirs[@]}"; do cp -a "$source_root/$name" "$stage/$name"; done
cp "$temp/index.html" "$stage/index.html"
cp "$source_root/manifest.json" "$stage/manifest.json"
if [[ $command == sync ]]; then
  for name in "${source_dirs[@]}"; do rm -rf "$root/$name"; cp -a "$stage/$name" "$root/$name"; done
  cp "$stage/index.html" "$root/index.html"
  cp "$stage/manifest.json" "$root/manifest.json"
  printf '%s\n' "$requested_tag" > "$version_file"
  echo "the page matches reversigo $requested_tag"
  exit 0
fi
[[ -f $version_file ]] || { echo "missing $version_file" >&2; exit 1; }
IFS= read -r tag < "$version_file" || true
[[ $tag =~ ^v[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "invalid tag in $version_file" >&2; exit 1; }
status=0
ln -s "$stage" "$temp/expected"
ln -s "$root" "$temp/actual"
for name in "${source_dirs[@]}"; do if ! (cd "$temp" && diff -rq -- "expected/$name" "actual/$name") >&2; then status=1; fi; done
for name in index.html manifest.json; do
  if ! cmp -s "$stage/$name" "$root/$name"; then
    diff -u --label="expected/$name" --label="actual/$name" "$stage/$name" "$root/$name" >&2 || true
    status=1
  fi
done
if [[ $status -eq 0 ]]; then echo "the page matches reversigo $tag"; fi
exit "$status"
