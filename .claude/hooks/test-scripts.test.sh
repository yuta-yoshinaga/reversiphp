#!/usr/bin/env bash
set -u
root=$(CDPATH= cd -- "$(dirname -- "$0")/../.." && pwd)
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
bin=$tmp/bin
fixture=$tmp/tree
mkdir -p "$bin" "$fixture"
cp -R "$root/.claude" "$fixture/"
mkdir -p "$fixture/scripts/Test"
for tool in bash dirname pwd mktemp grep cat id git sed rm chmod mkdir; do ln -s "$(command -v "$tool")" "$bin/$tool"; done
passed=0
failed=0
check() {
  name=$1; shift
  if "$@"; then printf 'ok %s\n' "$name"; passed=$((passed + 1)); else printf 'not ok %s\n' "$name"; failed=$((failed + 1)); fi
}
expect_status() { expected=$1; shift; "$@" >/dev/null 2>&1; actual=$?; [ "$actual" -eq "$expected" ]; }
mkdir -p "$fixture/vendor/bin"
: > "$fixture/vendor/bin/phpunit"
chmod +x "$fixture/vendor/bin/phpunit"
printf '%s\n' '<?php final class FixtureTest extends TestCase {}' > "$fixture/scripts/Test/FixtureTest.php"
cat > "$bin/php" <<'STUB'
#!/usr/bin/env bash
printf '%s\n' "$*" > "$PHP_ARGS"
printf '%s\n' "$PWD" > "$PHP_CWD"
cat "$PHP_OUTPUT"
exit "${PHP_STATUS:-0}"
STUB
chmod +x "$bin/php"
cat > "$bin/docker" <<'STUB'
#!/usr/bin/env bash
if [[ "$1" == image && "$2" == inspect ]]; then
  [ "${DOCKER_INSPECT:-yes}" = no ] && exit 1
  exit "${DOCKER_INSPECT_STATUS:-0}"
fi
printf '%s\n' "$*" > "$DOCKER_ARGS"
STUB
chmod +x "$bin/docker"
export PATH="$bin" PHP_OUTPUT=$tmp/output PHP_STATUS=0 PHP_ARGS=$tmp/php-args PHP_CWD=$tmp/php-cwd DOCKER_ARGS=$tmp/docker-args DOCKER_INSPECT_STATUS=0
printf 'OK (12 tests, 60 assertions)\n' > "$PHP_OUTPUT"
check 'run tests successful PHPUnit output' expect_status 0 bash "$fixture/.claude/scripts/run-tests.sh"
printf 'FAILURES!\n' > "$PHP_OUTPUT"; export PHP_STATUS=1
check 'run tests returns PHPUnit failure' expect_status 1 bash "$fixture/.claude/scripts/run-tests.sh"
printf 'no success summary\n' > "$PHP_OUTPUT"; export PHP_STATUS=0
check 'run tests rejects zero without OK summary' expect_status 1 bash "$fixture/.claude/scripts/run-tests.sh"
printf 'Deprecated: sample in /app/a.php on line 3\nOK (12 tests, 60 assertions)\n' > "$PHP_OUTPUT"
check 'run tests rejects a diagnostic while loading' expect_status 1 bash "$fixture/.claude/scripts/run-tests.sh"
printf 'no success summary\n' > "$PHP_OUTPUT"
check 'run tests allows list mode without OK summary' expect_status 0 bash "$fixture/.claude/scripts/run-tests.sh" --list-tests
check 'run tests passes arguments to PHP' grep -Fx -- '-d display_errors=1 -d error_reporting=-1 -d pcov.directory=../.. -d pcov.exclude=~/(vendor|Test)/~ ../../vendor/bin/phpunit -c ../../phpunit.xml --list-tests' "$PHP_ARGS"
check 'run tests runs PHPUnit from scripts/Test' grep -Fx -- "$fixture/scripts/Test" "$PHP_CWD"
printf '%s\n' '<?php final class ReversiPointTest extends TestCase {}' > "$fixture/scripts/Test/ReversiPointTest.php"
check 'test class naming check accepts matching PHPUnit class' expect_status 0 bash "$fixture/.claude/scripts/run-tests.sh" --list-tests
printf '%s\n' '<?php final class WrongName extends TestCase {}' > "$fixture/scripts/Test/TestFoo.php"
check 'test class naming check rejects TestFoo.php' expect_status 1 bash "$fixture/.claude/scripts/run-tests.sh"
rm "$fixture/scripts/Test/TestFoo.php"
printf '%s\n' '<?php final class WrongName extends TestCase {}' > "$fixture/scripts/Test/WrongTest.php"
check 'test class naming check rejects mismatched class declaration' expect_status 1 bash "$fixture/.claude/scripts/run-tests.sh"
rm "$fixture/scripts/Test/WrongTest.php" "$fixture/scripts/Test/FixtureTest.php" "$fixture/scripts/Test/ReversiPointTest.php"
check 'test class naming check rejects no discovered test classes' expect_status 1 bash "$fixture/.claude/scripts/run-tests.sh"
rm -rf "$fixture/vendor"
check 'run tests rejects missing vendor' expect_status 1 bash "$fixture/.claude/scripts/run-tests.sh"
mkdir -p "$fixture/vendor/bin"; : > "$fixture/vendor/bin/phpunit"; chmod +x "$fixture/vendor/bin/phpunit"
export PHP_STATUS=127
check 'run tests PHP unavailable has priority' expect_status 127 bash "$fixture/.claude/scripts/run-tests.sh"
export PHP_STATUS=0
cat > "$bin/composer" <<'STUB'
#!/usr/bin/env bash
printf '%s\n' "$*" > "$COMPOSER_ARGS"
STUB
chmod +x "$bin/composer"
export COMPOSER_ARGS=$tmp/composer-args
check 'composer uses host executable' bash "$fixture/.claude/scripts/composer.sh" install
check 'composer host arguments' grep -Fx -- 'install' "$COMPOSER_ARGS"
rm "$bin/composer"
check 'composer docker arguments' bash "$fixture/.claude/scripts/composer.sh" install
check 'composer docker user volume and command' bash -c 'grep -Fq -- "--user $UID:" "$1" && grep -Fq -- "-v $2:/app -w /app composer:2 composer install" "$1"' _ "$DOCKER_ARGS" "$fixture"
export DOCKER_INSPECT_STATUS=1
check 'composer missing image 127' expect_status 127 bash "$fixture/.claude/scripts/composer.sh" install

# PHP takes precedence over Docker.
check 'php prefers PATH PHP' bash -c '"$1" -v' _ "$fixture/.claude/scripts/php.sh"
rm "$bin/php"
export DOCKER_INSPECT=yes DOCKER_INSPECT_STATUS=0 REVERSIPHP_PHP_IMAGE=custom:tag
(cd "$fixture/scripts/Test" && bash "$fixture/.claude/scripts/php.sh" -v) >/dev/null
check 'php docker arguments and cwd' bash -c 'grep -F -- "-w /app/scripts/Test custom:tag php -v" "$1"' _ "$DOCKER_ARGS"
export DOCKER_INSPECT=no
check 'php missing Docker image 127' expect_status 127 bash "$fixture/.claude/scripts/php.sh"
rm "$bin/docker"; export PATH="$bin"
check 'serve unavailable 127' expect_status 127 bash "$fixture/.claude/scripts/serve.sh"
check 'php unavailable 127' expect_status 127 bash "$fixture/.claude/scripts/php.sh"
# lint uses a tiny git stub to control tracked files.
rm "$bin/git"
cat > "$bin/git" <<'STUB'
#!/usr/bin/env bash
[ "${GIT_FILES:-}" ] && printf '%s\n' $GIT_FILES
STUB
chmod +x "$bin/git"
export GIT_FILES=''
check 'lint rejects zero files' expect_status 1 bash "$fixture/.claude/scripts/lint.sh"
export GIT_FILES='one.php two.php' PHP_STATUS=2
cat > "$bin/php" <<'STUB'
#!/usr/bin/env bash
printf '%s\n' "$*" > "$LINT_ARGS"
shift
[ "${LINT_FIRST_ONLY:-}" ] && set -- "$1"
for f in "$@"; do printf 'No syntax errors detected in %s\n' "$f"; done
exit "${PHP_STATUS:-0}"
STUB
chmod +x "$bin/php"; export LINT_ARGS=$tmp/lint-args
check 'lint returns PHP failure' expect_status 2 bash "$fixture/.claude/scripts/lint.sh"
export PHP_STATUS=0
check 'lint succeeds' expect_status 0 bash "$fixture/.claude/scripts/lint.sh"
export LINT_FIRST_ONLY=1
check 'lint rejects PHP that checks only the first file' expect_status 1 bash "$fixture/.claude/scripts/lint.sh"
export LINT_FIRST_ONLY=
check 'lint calls once with files' grep -Fx -- '-l one.php two.php' "$LINT_ARGS"
# Docker PHP always supplies the executable name after the image.
grep -Fq -- 'custom:tag php -v' "$DOCKER_ARGS" && { echo 'ok php docker includes php executable'; passed=$((passed + 1)); } || { echo 'not ok php docker includes php executable'; failed=$((failed + 1)); }
# Serve uses host PHP when available and binds Docker publishing without disabling networking.
cat > "$bin/php" <<'STUB'
#!/usr/bin/env bash
printf '%s\n' "$*" > "$SERVE_ARGS"
STUB
chmod +x "$bin/php"
export SERVE_ARGS=$tmp/serve-args PORT=9123
check 'serve uses host PHP' bash "$fixture/.claude/scripts/serve.sh"
check 'serve host bind and document root' grep -Fx -- "-S 127.0.0.1:9123 -t $fixture" "$SERVE_ARGS"
rm "$bin/php"
cat > "$bin/docker" <<'STUB'
#!/usr/bin/env bash
if [[ "$1" == image && "$2" == inspect ]]; then exit "${DOCKER_INSPECT_STATUS:-0}"; fi
printf '%s\n' "$*" > "$DOCKER_ARGS"
STUB
chmod +x "$bin/docker"
export DOCKER_INSPECT_STATUS=0
check 'serve uses local Docker image' bash "$fixture/.claude/scripts/serve.sh"
check 'serve Docker published port and php command' bash -c 'grep -Fq -- "-p 127.0.0.1:9123:8080" "$1" && grep -Fq -- "custom:tag php -S 0.0.0.0:8080 -t /app" "$1" && ! grep -Fq -- "--network none" "$1"' _ "$DOCKER_ARGS"
rm "$bin/docker"

printf '%s passed, %s failed\n' "$passed" "$failed"
[ "$failed" -eq 0 ]
