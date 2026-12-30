#!/usr/bin/env bash
set -u
script_dir=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
repo_root=$(CDPATH= cd -- "$script_dir/../.." && pwd -P)
cd "$repo_root/scripts/Test"
set +e
"$script_dir/php.sh" -v >/dev/null 2>&1
php_status=$?
set -e
if [ "$php_status" -eq 127 ]; then exit 127; fi
if [ ! -x ../../vendor/bin/phpunit ]; then
  printf '%s\n' 'PHPUnit is not installed. Run: bash .claude/scripts/composer.sh install' >&2
  exit 1
fi
test_classes=0
for test_file in ./*.php; do
  [ -f "$test_file" ] || continue
  if grep -q 'extends TestCase' "$test_file"; then
    test_classes=$((test_classes + 1))
    class_name=${test_file#./}
    class_name=${class_name%.php}
    case "$class_name" in *Test) ;; *) printf 'PHPUnit test filename must end in Test.php: %s\n' "$test_file" >&2; exit 1 ;; esac
    if ! grep -Eq "class[[:space:]]+$class_name([[:space:]]|\\{|$)" "$test_file"; then
      printf 'PHPUnit test class must match its filename: %s\n' "$test_file" >&2
      exit 1
    fi
  fi
done
if [ "$test_classes" -eq 0 ]; then
  printf '%s\n' 'No PHPUnit TestCase classes found in scripts/Test.' >&2
  exit 1
fi
output=$(mktemp)
trap 'rm -f "$output"' EXIT
set +e
# PCOV watches only the working directory by default, which would report 0%.
"$script_dir/php.sh" -d display_errors=1 -d error_reporting=-1 -d pcov.directory=../.. -d 'pcov.exclude=~/(vendor|Test)/~' ../../vendor/bin/phpunit -c ../../phpunit.xml "$@" >"$output" 2>&1
status=$?
set -e
cat "$output"
if [ "$status" -ne 0 ]; then exit "$status"; fi
if [ "$#" -eq 0 ] && ! grep -Eq '^OK \(' "$output"; then
  printf '%s\n' 'PHPUnit did not report a successful test run.' >&2
  exit 1
fi
# PHPUnit does not see diagnostics raised while it loads the test files.
if grep -Eq '^(PHP )?(Warning|Deprecated|Notice|Fatal error|Parse error): .* on line [0-9]+$' "$output"; then
  printf '%s\n' 'PHP diagnostic found.' >&2
  exit 1
fi
