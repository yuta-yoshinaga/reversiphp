#!/usr/bin/env bash
set -u
script_dir=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
repo_root=$(CDPATH= cd -- "$script_dir/../.." && pwd)
cd "$repo_root"
mapfile -t files < <(git ls-files -- '*.php')
if [ "${#files[@]}" -eq 0 ]; then
  printf 'No tracked PHP files found\n' >&2
  exit 1
fi
exec "$script_dir/php.sh" -l "${files[@]}"
