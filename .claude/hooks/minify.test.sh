#!/usr/bin/env bash
set -u
root=$(cd "$(dirname "$0")/../.." && pwd)
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
mkdir -p "$tmp/repo/.claude/scripts" "$tmp/repo/js" "$tmp/bin"
cp "$root/.claude/scripts/minify.sh" "$tmp/repo/.claude/scripts/minify.sh"
printf 'source func\n' > "$tmp/repo/js/func.js"
printf 'source setting\n' > "$tmp/repo/js/ReversiSetting.js"
printf 'old func\n' > "$tmp/repo/js/func.min.js"
printf 'old setting\n' > "$tmp/repo/js/ReversiSetting.min.js"
cat > "$tmp/bin/npx" <<'STUB'
#!/usr/bin/env bash
if [ "${NPX_FAIL:-0}" = 1 ]; then exit 9; fi
printf 'minified:'
cat "$3"
STUB
chmod +x "$tmp/bin/npx"
passed=0
failed=0
check() {
    if "$@"; then passed=$((passed + 1)); else failed=$((failed + 1)); fi
}
expect_success() { "$@" >/dev/null 2>&1; }
PATH="$tmp/bin:$PATH" expect_success bash "$tmp/repo/.claude/scripts/minify.sh"
[ "$(cat "$tmp/repo/js/func.min.js")" = "minified:source func" ] && [ "$(cat "$tmp/repo/js/ReversiSetting.min.js")" = "minified:source setting" ] || failed=$((failed + 1))
passed=$((passed + 1))
PATH="$tmp/bin:$PATH" expect_success bash "$tmp/repo/.claude/scripts/minify.sh" --check
printf 'different\n' > "$tmp/repo/js/func.min.js"
if PATH="$tmp/bin:$PATH" bash "$tmp/repo/.claude/scripts/minify.sh" --check >/dev/null 2>&1; then failed=$((failed + 1)); else [ $? -eq 1 ] && passed=$((passed + 1)) || failed=$((failed + 1)); fi
printf 'preserve me\n' > "$tmp/repo/js/func.min.js"
if PATH="$tmp/bin:$PATH" NPX_FAIL=1 bash "$tmp/repo/.claude/scripts/minify.sh" >/dev/null 2>&1; then failed=$((failed + 1)); else [ "$(cat "$tmp/repo/js/func.min.js")" = 'preserve me' ] && passed=$((passed + 1)) || failed=$((failed + 1)); fi
if PATH=/nonexistent /bin/bash "$tmp/repo/.claude/scripts/minify.sh" >/dev/null 2>&1; then failed=$((failed + 1)); else [ $? -eq 127 ] && passed=$((passed + 1)) || failed=$((failed + 1)); fi
printf '%s passed, %s failed\n' "$passed" "$failed"
[ "$failed" -eq 0 ]
