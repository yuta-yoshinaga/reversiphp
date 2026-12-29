#!/usr/bin/env bash
set -u
script_dir=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
repo_root=$(CDPATH= cd -- "$script_dir/../.." && pwd)
output=$(mktemp)
trap 'rm -f "$output"' EXIT
set +e
(cd "$repo_root/scripts/Test" && "$script_dir/php.sh" -d display_errors=1 -d error_reporting=-1 Test.php) >"$output" 2>&1
status=$?
set -e
cat "$output"
if [ "$status" -eq 127 ]; then
  exit 127
fi
failed=0
if [ "$status" -ne 0 ]; then printf 'PHP test process exited with status %s\n' "$status" >&2; failed=1; fi
if grep -Fq '[Error]' "$output"; then printf 'Test output contains [Error]\n' >&2; failed=1; fi
end_count=0
while IFS= read -r line; do
  case "$line" in
    *End\ *\ /\ *\ SUCCESS*)
      end_count=$((end_count + 1))
      values=${line#*End }
      values=${values%% SUCCESS*}
      a=${values%% / *}
      b=${values#* / }
      if [ "$a" != "$b" ]; then printf 'Test count mismatch: %s\n' "$line" >&2; failed=1; fi
      ;;
    *End\ *) end_count=$((end_count + 1)); printf 'Malformed End line: %s\n' "$line" >&2; failed=1 ;;
  esac
done < "$output"
if [ "$end_count" -ne 12 ]; then printf 'Expected 12 End lines, found %s\n' "$end_count" >&2; failed=1; fi
if ! grep -Fq 'execute [Test.php] ' "$output" || ! grep -Fq ' successed!' "$output"; then printf 'Test.php success line is missing\n' >&2; failed=1; fi
if grep -Ei '(^|[[:space:]])(PHP )?(Warning|Deprecated|Notice|Fatal error|Parse error)(:|[[:space:]])' "$output"; then printf 'PHP diagnostic found\n' >&2; failed=1; fi
exit "$failed"
