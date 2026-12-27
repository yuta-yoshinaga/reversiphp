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
output=$("$script_dir/php.sh" -l "${files[@]}" 2>&1)
status=$?
printf '%s\n' "$output"
[ "$status" -eq 0 ] || exit "$status"
# PHP before 8.3 checks only the first file and still exits 0.
checked=$(grep -c '^No syntax errors detected in ' <<< "$output")
if [ "$checked" -ne "${#files[@]}" ]; then
  printf 'Checked %s of %s PHP files; PHP 8.3 or later is required\n' "$checked" "${#files[@]}" >&2
  exit 1
fi
