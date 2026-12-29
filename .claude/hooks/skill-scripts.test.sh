#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT
PASS=0
FAIL=0
check() {
  local name=$1 expected=$2; shift 2
  local rc=0
  "$@" >"$TMP/case.out" 2>&1 || rc=$?
  if [ "$rc" -eq "$expected" ]; then echo "ok - $name"; PASS=$((PASS+1)); else echo "FAIL - $name (expected $expected, got $rc)"; cat "$TMP/case.out"; FAIL=$((FAIL+1)); fi
}

repo="$TMP/repo"
mkdir -p "$repo/.claude/skills/land-pr/scripts" "$repo/.claude/skills/mutation-proof/scripts" "$TMP/bin"
git -C "$repo" init -q -b develop
git -C "$repo" config user.name 'Hook Test'
git -C "$repo" config user.email 'hook-test@example.invalid'
echo '<?php const BASE = 1;' > "$repo/base.php"
git -C "$repo" add base.php
git -C "$repo" commit -qm base
cp "$ROOT/.claude/skills/land-pr/scripts/merge-gate.sh" "$repo/.claude/skills/land-pr/scripts/"
cp "$ROOT/.claude/skills/mutation-proof/scripts/mutate.sh" "$repo/.claude/skills/mutation-proof/scripts/"

cat > "$TMP/bin/gh" <<'GH'
#!/usr/bin/env bash
set -euo pipefail
if [[ ${GH_MODE:-} == fail ]]; then exit 7; fi
if [[ "$1 $2" == 'pr view' ]]; then
  data='{}'
  if [[ "$*" == *headRefOid* ]]; then data="{\"headRefOid\":\"${GH_SHA:-abc123}\"}"; fi
  if [[ "$*" == *reviews* ]]; then data='{"reviews":[{"body":"review text"}]}' ; fi
  if [[ "$*" == *comments* ]]; then data='{"comments":[]}'; fi
  jq -r "${*: -1}" <<< "$data"
elif [[ "$1 $2" == 'pr checks' ]]; then
  case ${GH_MODE:-green} in
    pending) data='[{"bucket":"pending","name":"one"},{"bucket":"pass","name":"two"},{"bucket":"pass","name":"three"},{"bucket":"pass","name":"four"},{"bucket":"pass","name":"five"},{"bucket":"pass","name":"six"},{"bucket":"pass","name":"seven"},{"bucket":"pass","name":"Shared Page"},{"bucket":"pass","name":"Build API Docs"}]' ;;
    failing) data='[{"bucket":"fail","name":"broken"},{"bucket":"pass","name":"two"},{"bucket":"pass","name":"three"},{"bucket":"pass","name":"four"},{"bucket":"pass","name":"five"},{"bucket":"pass","name":"six"},{"bucket":"pass","name":"seven"},{"bucket":"pass","name":"Shared Page"},{"bucket":"pass","name":"Build API Docs"}]' ;;
    cancel) data='[{"bucket":"cancel","name":"stopped"},{"bucket":"pass","name":"two"},{"bucket":"pass","name":"three"},{"bucket":"pass","name":"four"},{"bucket":"pass","name":"five"},{"bucket":"pass","name":"six"},{"bucket":"pass","name":"seven"},{"bucket":"pass","name":"Shared Page"},{"bucket":"pass","name":"Build API Docs"}]' ;;
    eight) data='[{"bucket":"pass","name":"one"},{"bucket":"pass","name":"two"},{"bucket":"pass","name":"three"},{"bucket":"pass","name":"four"},{"bucket":"pass","name":"five"},{"bucket":"pass","name":"six"},{"bucket":"pass","name":"seven"},{"bucket":"pass","name":"eight"}]' ;;
    skipped) data='[{"bucket":"pass","name":"one"},{"bucket":"pass","name":"two"},{"bucket":"pass","name":"three"},{"bucket":"pass","name":"four"},{"bucket":"pass","name":"five"},{"bucket":"pass","name":"six"},{"bucket":"pass","name":"seven"},{"bucket":"skipping","name":"Deploy API Docs"}]' ;;
    *) data='[{"bucket":"pass","name":"one"},{"bucket":"pass","name":"two"},{"bucket":"pass","name":"three"},{"bucket":"pass","name":"four"},{"bucket":"pass","name":"five"},{"bucket":"pass","name":"six"},{"bucket":"pass","name":"seven"},{"bucket":"pass","name":"Shared Page"},{"bucket":"pass","name":"Build API Docs"}]' ;;
  esac
  printf '%s\n' "$data"
elif [[ "$1" == api ]]; then
  jq -r "${*: -1}" <<< '[{"path":"scripts/Model/Reversi.php","line":42,"user":{"login":"reviewer"}}]'
fi
GH
chmod +x "$TMP/bin/gh"
merge="$repo/.claude/skills/land-pr/scripts/merge-gate.sh"
check 'merge gate nine checks passes' 0 env PATH="$TMP/bin:$PATH" GH_MODE=green GH_SHA=abc123 bash "$merge" 12 abc123
PATH="$TMP/bin:$PATH" GH_MODE=green GH_SHA=abc123 bash "$merge" 12 abc123 >"$TMP/gate.out" 2>&1 || true
grep -Fq '1 PR review(s)' "$TMP/gate.out" && { echo 'ok - PR review count shown'; PASS=$((PASS+1)); } || { echo 'FAIL - PR review count missing'; FAIL=$((FAIL+1)); }
grep -Fq 'inline: scripts/Model/Reversi.php:42 reviewer' "$TMP/gate.out" && { echo 'ok - inline path and line shown'; PASS=$((PASS+1)); } || { echo 'FAIL - inline path and line missing'; FAIL=$((FAIL+1)); }
check 'merge gate eight checks blocks' 1 env PATH="$TMP/bin:$PATH" GH_MODE=eight GH_SHA=abc123 bash "$merge" 12 abc123
check 'merge gate does not count skipped jobs' 1 env PATH="$TMP/bin:$PATH" GH_MODE=skipped GH_SHA=abc123 bash "$merge" 12 abc123
check 'merge gate cancel blocks' 1 env PATH="$TMP/bin:$PATH" GH_MODE=cancel GH_SHA=abc123 bash "$merge" 12 abc123
check 'merge gate pending blocks' 1 env PATH="$TMP/bin:$PATH" GH_MODE=pending GH_SHA=abc123 bash "$merge" 12 abc123
check 'merge gate failing blocks' 1 env PATH="$TMP/bin:$PATH" GH_MODE=failing GH_SHA=abc123 bash "$merge" 12 abc123
check 'merge gate SHA mismatch blocks' 1 env PATH="$TMP/bin:$PATH" GH_MODE=green GH_SHA=changed bash "$merge" 12 abc123
check 'merge gate gh error blocks' 1 env PATH="$TMP/bin:$PATH" GH_MODE=fail bash "$merge" 12 abc123

mutate="$repo/.claude/skills/mutation-proof/scripts/mutate.sh"
printf 'const state = "ORIGINAL"\n' > "$TMP/sample.php"
check 'mutation PROVEN' 0 bash "$mutate" "$TMP/sample.php" ORIGINAL MUTATED -- bash -c 'if grep -q MUTATED "$1"; then echo " - [Error] expected case failure"; exit 1; fi' _ "$TMP/sample.php"
if grep -q ORIGINAL "$TMP/sample.php" && ! grep -q MUTATED "$TMP/sample.php"; then echo 'ok - mutation restores file after PROVEN'; PASS=$((PASS+1)); else echo 'FAIL - mutation restores file after PROVEN'; FAIL=$((FAIL+1)); fi
check 'mutation NOT PROVEN' 1 bash "$mutate" "$TMP/sample.php" ORIGINAL MUTATED -- true
if grep -q ORIGINAL "$TMP/sample.php" && ! grep -q MUTATED "$TMP/sample.php"; then echo 'ok - mutation restores file after NOT PROVEN'; PASS=$((PASS+1)); else echo 'FAIL - mutation restores file after NOT PROVEN'; FAIL=$((FAIL+1)); fi
printf 'ORIGINAL ORIGINAL\n' > "$TMP/twice.php"
check 'mutation duplicate literal aborts' 3 bash "$mutate" "$TMP/twice.php" ORIGINAL MUTATED -- true
if [ "$(cat "$TMP/twice.php")" = 'ORIGINAL ORIGINAL' ]; then echo 'ok - duplicate literal leaves file unchanged'; PASS=$((PASS+1)); else echo 'FAIL - duplicate literal leaves file unchanged'; FAIL=$((FAIL+1)); fi

cat > "$TMP/error-probe" <<'PROBE'
#!/usr/bin/env bash
if grep -q MUTATED "$1"; then
  echo "Tests: 27, Assertions: 100${ERRORS:+, Errors: $ERRORS}${FAILURES:+, Failures: $FAILURES}, Warnings: 9."
  exit 1
fi
exit 0
PROBE
chmod +x "$TMP/error-probe"
check 'three PHPUnit errors stay below warning threshold' 0 bash "$mutate" "$TMP/sample.php" ORIGINAL MUTATED -- env ERRORS=3 bash "$TMP/error-probe" "$TMP/sample.php"
grep -Fq 'WARNING:' "$TMP/case.out" && { echo 'FAIL - warning emitted for three errors'; FAIL=$((FAIL+1)); } || { echo 'ok - no warning for three errors'; PASS=$((PASS+1)); }
check 'two errors and two failures trigger warning threshold' 0 bash "$mutate" "$TMP/sample.php" ORIGINAL MUTATED -- env ERRORS=2 FAILURES=2 bash "$TMP/error-probe" "$TMP/sample.php"
grep -Fq 'WARNING: mutation caused 4 test case failures' "$TMP/case.out" && { echo 'ok - warning emitted for four errors'; PASS=$((PASS+1)); } || { echo 'FAIL - warning missing for four errors'; FAIL=$((FAIL+1)); }
check 'failures without errors are counted' 0 bash "$mutate" "$TMP/sample.php" ORIGINAL MUTATED -- env FAILURES=5 bash "$TMP/error-probe" "$TMP/sample.php"
grep -Fq 'WARNING: mutation caused 5 test case failures' "$TMP/case.out" && { echo 'ok - warning counts failures alone'; PASS=$((PASS+1)); } || { echo 'FAIL - failures alone are not counted'; FAIL=$((FAIL+1)); }
check 'missing PHPUnit summary counts as zero' 0 bash "$mutate" "$TMP/sample.php" ORIGINAL MUTATED -- env -u ERRORS -u FAILURES bash -c 'if grep -q MUTATED "$1"; then echo "there is no summary"; exit 1; fi' _ "$TMP/sample.php"
grep -Fq 'WARNING:' "$TMP/case.out" && { echo 'FAIL - warning emitted without summary'; FAIL=$((FAIL+1)); } || { echo 'ok - no warning without summary'; PASS=$((PASS+1)); }

echo "$PASS passed, $FAIL failed"
[ "$FAIL" -eq 0 ]
