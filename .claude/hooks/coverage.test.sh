#!/usr/bin/env bash
set -euo pipefail
root=$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
fixture=$tmp/repo
bin=$tmp/bin
mkdir -p "$fixture" "$bin"
cp -R "$root/.claude" "$fixture/"
cp "$root/Makefile" "$fixture/Makefile"
mkdir -p "$fixture/scripts/Test" "$fixture/vendor/bin"
: > "$fixture/vendor/bin/phpunit"
printf '%s\n' '<?php final class FixtureTest extends TestCase {}' > "$fixture/scripts/Test/FixtureTest.php"
chmod +x "$fixture/vendor/bin/phpunit"
for tool in bash dirname pwd mktemp grep cat id rm chmod mkdir cp python3 sed; do ln -s "$(command -v "$tool")" "$bin/$tool"; done
export PATH="$bin" TEST_ROOT="$fixture" REPORT="$fixture/coverage/clover.xml" PHP_ARGS="$tmp/php.args" DOCKER_ARGS="$tmp/docker.args" PHP_MODE=plain PHP_STATUS=0 DOCKER_INSPECT=0 DOCKER_TEST_STATUS=0

cat > "$bin/php" <<'STUB'
#!/usr/bin/env bash
if [[ " $* " == *" -m "* ]]; then
  [[ ${PHP_MODE:-plain} == pcov ]] && printf 'pcov\n'
  exit 0
fi
printf '%s\n' "$*" > "$PHP_ARGS"
if [[ "$*" == *phpunit* ]]; then
  if [[ ${NO_REPORT:-0} == 1 ]]; then exit "${PHP_STATUS:-0}"; fi
  mkdir -p "$(dirname "$REPORT")"
  cp "$CLOVER_SOURCE" "$REPORT"
  exit "${PHP_STATUS:-0}"
fi
exit 0
STUB
chmod +x "$bin/php"
cat > "$bin/docker" <<'STUB'
#!/usr/bin/env bash
if [[ $1 == image && $2 == inspect ]]; then exit "${DOCKER_INSPECT:-0}"; fi
printf '%s\n' "$*" > "$DOCKER_ARGS"
if [[ " $* " == *" php "* ]]; then
  if [[ ${NO_REPORT:-0} == 1 ]]; then exit "${DOCKER_TEST_STATUS:-0}"; fi
  mkdir -p "$(dirname "$REPORT")"
  cp "$CLOVER_SOURCE" "$REPORT"
  exit "${DOCKER_TEST_STATUS:-0}"
fi
STUB
chmod +x "$bin/docker"

minimum=$(sed -n 's/^minimum=\([0-9.]*\).*/\1/p' "$fixture/.claude/scripts/coverage.sh")
[ -n "$minimum" ] || { echo 'FAIL - minimum not found'; exit 1; }
export CLOVER_SOURCE="$tmp/clover.xml" GITHUB_STEP_SUMMARY="$tmp/summary.md"
expect_status() { local expected=$1; shift; set +e; "$@" >/dev/null 2>&1; local actual=$?; set -e; [ "$actual" -eq "$expected" ]; }

exact=$(python3 -I - "$minimum" <<'PY'
import math,sys
print(math.ceil(float(sys.argv[1]) * 10000 / 100))
PY
)
below=$((exact - 1))
python3 -I - "$CLOVER_SOURCE" "$exact" <<'PY'
from xml.etree.ElementTree import Element,SubElement,ElementTree
import sys
root=Element('coverage'); f=SubElement(root,'file',name='/app/scripts/Model/Example.php'); SubElement(f,'metrics',statements='10000',coveredstatements=sys.argv[2])
for n in (12,13,14,15): SubElement(f,'line',num=str(n),type='stmt',count='0')
ElementTree(root).write(sys.argv[1],encoding='utf-8')
PY
check_ok() { local name=$1; shift; if "$@" >/dev/null; then echo "ok $name"; else echo "not ok $name"; exit 1; fi; }
check_ok 'coverage meets exact minimum' bash "$fixture/.claude/scripts/coverage.sh"
grep -Fq '12-15' "$GITHUB_STEP_SUMMARY" || { echo 'not ok uncovered range'; exit 1; }; echo 'ok uncovered range'
check_ok 'coverage summary append' grep -Fq 'Total line coverage:' "$GITHUB_STEP_SUMMARY"
python3 -I - "$CLOVER_SOURCE" "$below" <<'PY'
from xml.etree.ElementTree import Element,SubElement,ElementTree
import sys
r=Element('coverage'); f=SubElement(r,'file',name='scripts/Model/Example.php'); SubElement(f,'metrics',statements='10000',coveredstatements=sys.argv[2]); ElementTree(r).write(sys.argv[1])
PY
expect_status 1 bash "$fixture/.claude/scripts/coverage.sh" || { echo 'not ok below minimum'; exit 1; }; echo 'ok below minimum fails'
python3 -I - "$CLOVER_SOURCE" <<'PY'
from xml.etree.ElementTree import Element,SubElement,ElementTree
import sys
r=Element('coverage'); f=SubElement(r,'file',name='scripts/Model/Empty.php'); SubElement(f,'metrics',statements='0',coveredstatements='0'); ElementTree(r).write(sys.argv[1])
PY
expect_status 1 bash "$fixture/.claude/scripts/coverage.sh" || { echo 'not ok zero statements'; exit 1; }; echo 'ok zero statements fails'
rm -f "$REPORT"
export PHP_MODE=pcov NO_REPORT=1
expect_status 1 bash "$fixture/.claude/scripts/coverage.sh" || { echo 'not ok missing clover'; exit 1; }; echo 'ok missing clover fails'
export NO_REPORT=0

# Docker path and output mount.
rm -f "$bin/php"; export PHP_MODE=plain DOCKER_INSPECT=0 REVERSIPHP_COVERAGE_IMAGE=chosen:tag
python3 -I - "$CLOVER_SOURCE" <<'PY'
from xml.etree.ElementTree import Element,SubElement,ElementTree
import sys
r=Element('coverage'); f=SubElement(r,'file',name='scripts/Model/Example.php'); SubElement(f,'metrics',statements='100',coveredstatements='100'); ElementTree(r).write(sys.argv[1])
PY
check_ok 'coverage Docker route succeeds' bash "$fixture/.claude/scripts/coverage.sh"
grep -Fq -- "-v $fixture/coverage:/app/coverage" "$DOCKER_ARGS" || { echo 'not ok writable Docker mount'; exit 1; }; echo 'ok Docker writable output mount'
grep -Fq -- 'chosen:tag php' "$DOCKER_ARGS" || { echo 'not ok Docker image'; exit 1; }; echo 'ok Docker image name'
rm -f "$bin/docker"; export PATH="$bin"
expect_status 127 bash "$fixture/.claude/scripts/coverage.sh" || { echo 'not ok missing image status'; exit 1; }; echo 'ok missing image returns 127'
cat > "$bin/docker" <<'STUB'
#!/usr/bin/env bash
if [[ $1 == image && $2 == inspect ]]; then exit "${DOCKER_INSPECT:-0}"; fi
printf '%s\n' "$*" > "$DOCKER_ARGS"
if [[ " $* " == *" php "* ]]; then
  if [[ ${NO_REPORT:-0} == 1 ]]; then exit "${DOCKER_TEST_STATUS:-0}"; fi
  mkdir -p "$(dirname "$REPORT")"
  cp "$CLOVER_SOURCE" "$REPORT"
  exit "${DOCKER_TEST_STATUS:-0}"
fi
STUB
chmod +x "$bin/docker"

# Out-of-scope files fail even when the aggregate percentage passes.
python3 -I - "$CLOVER_SOURCE" <<'PY'
from xml.etree.ElementTree import Element,SubElement,ElementTree
import sys
r=Element('coverage'); f=SubElement(r,'file',name='scripts/Test/Bad.php'); SubElement(f,'metrics',statements='10',coveredstatements='10'); ElementTree(r).write(sys.argv[1])
PY
export DOCKER_INSPECT=0
check_ok 'outside scope is rejected' expect_status 1 bash "$fixture/.claude/scripts/coverage.sh"

# A test failure keeps its exact exit status.
export DOCKER_TEST_STATUS=23
check_ok 'coverage preserves test status' expect_status 23 bash "$fixture/.claude/scripts/coverage.sh"

# Host pcov wins over Docker.
cat > "$bin/php" <<'STUB'
#!/usr/bin/env bash
if [[ " $* " == *" -m "* ]]; then echo pcov; exit 0; fi
printf '%s\n' "$*" > "$PHP_ARGS"
if [[ "$*" == *phpunit* ]]; then cp "$CLOVER_SOURCE" "$REPORT"; exit "${PHP_STATUS:-0}"; fi
STUB
chmod +x "$bin/php"
export PHP_MODE=pcov DOCKER_TEST_STATUS=0 PHP_STATUS=0
rm -f "$DOCKER_ARGS"
python3 -I - "$CLOVER_SOURCE" <<'PY'
from xml.etree.ElementTree import Element,SubElement,ElementTree
import sys
r=Element('coverage'); f=SubElement(r,'file',name='scripts/Model/Example.php'); SubElement(f,'metrics',statements='100',coveredstatements='100'); ElementTree(r).write(sys.argv[1])
PY
check_ok 'host pcov is preferred' bash "$fixture/.claude/scripts/coverage.sh"
grep -Fq -- '--coverage-clover ../../coverage/clover.xml --coverage-html ../../coverage/html' "$PHP_ARGS" || { echo 'not ok PHPUnit coverage arguments'; exit 1; }; echo 'ok PHPUnit coverage arguments'
[ ! -s "$DOCKER_ARGS" ] || { echo 'not ok host pcov used Docker'; exit 1; }; echo 'ok host pcov skips Docker'

# php.sh supports forced Docker and the writable output mount.
export REVERSIPHP_PHP_DOCKER=1 REVERSIPHP_PHP_IMAGE=php-test REVERSIPHP_PHP_OUTPUT_DIR=coverage
check_ok 'php.sh forced Docker and output dir' bash "$fixture/.claude/scripts/php.sh" -v
grep -Fq -- "-v $fixture/coverage:/app/coverage" "$DOCKER_ARGS" || { echo 'not ok php.sh writable mount'; exit 1; }
grep -Fq -- 'php-test php -v' "$DOCKER_ARGS" || { echo 'not ok php.sh forced Docker image'; exit 1; }
echo 'ok php.sh Docker controls'
