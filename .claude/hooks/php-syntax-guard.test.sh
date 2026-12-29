#!/usr/bin/env bash
# Self-test for the staged PHP syntax guard in a throwaway repository.
set -uo pipefail
if ! command -v jq >/dev/null 2>&1 && [ -x "$HOME/.local/bin/jq" ]; then
  PATH="$HOME/.local/bin:/usr/bin:/bin"
  export PATH
fi
HOOK="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/php-syntax-guard.sh"
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT
cd "$TMP" || exit 1
git init -q .
git config user.email t@example.com
git config user.name test
fail=0
run() {
  local expect=$1 desc=$2 cmd=$3 out blocked=pass
  out=$(printf '{"tool_input":{"command":%s}}' "$(printf '%s' "$cmd" | jq -Rs .)" | bash "$HOOK")
  printf '%s' "$out" | grep -q '"permissionDecision": *"deny"' && blocked=block
  if [ "$blocked" = "$expect" ]; then printf '  ok    %s (%s)\n' "$desc" "$expect"
  else printf '  FAIL  %s: expected %s, got %s -- %s\n' "$desc" "$expect" "$blocked" "$out"; fail=1; fi
}
echo 'php-syntax-guard:'
run pass 'non-commit command prints empty JSON' 'git status'
out=$(printf '{"tool_input":{"command":"git status"}}' | bash "$HOOK")
[ "$out" = '{}' ] || { echo "FAIL non-commit output: $out"; fail=1; }
mkdir -p .claude/scripts
cat > .claude/scripts/php.sh <<'STUB'
#!/usr/bin/env bash
content=$(cat)
case "$content" in
  *SYNTAX_ERROR*) echo 'synthetic parse error' >&2; exit 1 ;;
  *UNAVAILABLE*) echo 'synthetic PHP unavailable' >&2; exit 127 ;;
  *) echo 'No syntax errors detected in Standard input code'; exit 0 ;;
esac
STUB
chmod +x .claude/scripts/php.sh
printf '<?php echo "ok";\n' > syntax.php
git add syntax.php
run pass 'valid staged PHP syntax' 'git commit -m x'
printf '<?php // SYNTAX_ERROR\n' > syntax.php
git add syntax.php
run block 'syntax error in staged PHP file' 'git commit -m x'
out=$(printf '{"tool_input":{"command":"git commit -m x"}}' | bash "$HOOK")
[[ "$out" == *syntax.php* && "$out" == *'synthetic parse error'* ]] || { echo 'FAIL syntax deny omitted file or output'; fail=1; }
printf '<?php // UNAVAILABLE\n' > syntax.php
git add syntax.php
run block 'missing PHP denies staged PHP file' 'git commit -m x'
out=$(printf '{"tool_input":{"command":"git commit -m x"}}' | bash "$HOOK")
[[ "$out" == *'PHP is not installed'* && "$out" == *'exit 127'* ]] || { echo 'FAIL missing PHP deny omitted reason'; fail=1; }
printf '<?php echo "valid index";\n' > syntax.php
git add syntax.php
printf '<?php // SYNTAX_ERROR in worktree only\n' > syntax.php
run pass 'broken working tree does not affect staged PHP blob' 'git commit -m x'
printf '<?php // SYNTAX_ERROR in index\n' > syntax.php
git add syntax.php
printf '<?php echo "valid worktree";\n' > syntax.php
run block 'broken staged PHP blob is denied despite clean worktree' 'git commit -m x'
rm -f .claude/scripts/php.sh
git read-tree --empty
printf 'deleted PHP fixture\n' > deleted.php
git add deleted.php
git commit -qm fixture
rm deleted.php
git add -u deleted.php
run pass 'deleted PHP files are skipped' 'git commit -m x'
git read-tree --empty
printf '<?php // SYNTAX_ERROR\n' > 'file with spaces.php'
git add 'file with spaces.php'
run block 'names with spaces are checked' 'git commit -m x'
out=$(printf '{"tool_input":{"command":"git commit -m x"}}' | bash "$HOOK")
[[ "$out" == *'file with spaces.php'* ]] || { echo 'FAIL syntax deny omitted spaced filename'; fail=1; }
exit "$fail"
