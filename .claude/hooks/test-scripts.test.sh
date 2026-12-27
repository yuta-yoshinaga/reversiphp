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
for tool in bash dirname pwd mktemp grep cat id git sed rm chmod; do ln -s "$(command -v "$tool")" "$bin/$tool"; done
passed=0
failed=0
check() {
  name=$1; shift
  if "$@"; then printf 'ok %s\n' "$name"; passed=$((passed + 1)); else printf 'not ok %s\n' "$name"; failed=$((failed + 1)); fi
}
expect_status() { expected=$1; shift; "$@" >/dev/null 2>&1; actual=$?; [ "$actual" -eq "$expected" ]; }
valid_output() {
  printf '%s\n' '[TestReversiSetting] End 1 / 1 SUCCESS' '[TestReversiPoint] End 2 / 2 SUCCESS' '[TestReversiHistory] End 3 / 3 SUCCESS' '[TestReversiAnz] End 4 / 4 SUCCESS' '[TestReversi] End 5 / 5 SUCCESS' '[TestReversiPlay] End 6 / 6 SUCCESS' '[TestReversiSearch] End 7 / 7 SUCCESS' '[TestReversiWebController] End 8 / 8 SUCCESS' '[TestLayers] End 9 / 9 SUCCESS' 'execute [Test.php] now successed!'
}
cat > "$bin/php" <<'STUB'
#!/usr/bin/env bash
cat "$PHP_OUTPUT"
exit "${PHP_STATUS:-0}"
STUB
chmod +x "$bin/php"
cat > "$bin/docker" <<'STUB'
#!/usr/bin/env bash
if [ "${DOCKER_INSPECT:-yes}" = no ]; then exit 1; fi
printf '%s\n' "$*" > "$DOCKER_ARGS"
STUB
chmod +x "$bin/docker"
export PATH="$bin" PHP_OUTPUT=$tmp/output PHP_STATUS=0 DOCKER_ARGS=$tmp/docker-args
valid_output > "$PHP_OUTPUT"
check 'run tests success' expect_status 0 bash "$fixture/.claude/scripts/run-tests.sh"
printf 'diagnostic\n' > "$PHP_OUTPUT"
check 'run tests missing end rows' expect_status 1 bash "$fixture/.claude/scripts/run-tests.sh"
valid_output | sed '1d' > "$PHP_OUTPUT"
check 'run tests one suite missing' expect_status 1 bash "$fixture/.claude/scripts/run-tests.sh"
valid_output | sed '1s/1 \/ 1/1 \/ 2/' > "$PHP_OUTPUT"
check 'run tests unequal counts' expect_status 1 bash "$fixture/.claude/scripts/run-tests.sh"
valid_output | sed '1s/$/ [Error]/' > "$PHP_OUTPUT"
check 'run tests error marker' expect_status 1 bash "$fixture/.claude/scripts/run-tests.sh"
valid_output | sed '$d' > "$PHP_OUTPUT"
check 'run tests missing success line' expect_status 1 bash "$fixture/.claude/scripts/run-tests.sh"
valid_output | sed '1s/$/\nPHP Warning: sample/' > "$PHP_OUTPUT"
check 'run tests diagnostic line' expect_status 1 bash "$fixture/.claude/scripts/run-tests.sh"
valid_output > "$PHP_OUTPUT"; export PHP_STATUS=8
check 'run tests nonzero PHP' expect_status 1 bash "$fixture/.claude/scripts/run-tests.sh"
export PHP_STATUS=127
check 'run tests PHP unavailable' expect_status 127 bash "$fixture/.claude/scripts/run-tests.sh"
export PHP_STATUS=0
# PHP takes precedence over Docker.
check 'php prefers PATH PHP' bash -c '"$1" -v' _ "$fixture/.claude/scripts/php.sh"
rm "$bin/php"
export DOCKER_INSPECT=yes REVERSIPHP_PHP_IMAGE=custom:tag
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
