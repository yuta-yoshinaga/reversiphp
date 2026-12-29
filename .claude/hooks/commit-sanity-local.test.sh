#!/usr/bin/env bash
# Regression cases retained locally from the pre-shared commit hook.
set -uo pipefail
if ! command -v jq >/dev/null 2>&1 && [ -x "$HOME/.local/bin/jq" ]; then
  PATH="$HOME/.local/bin:/usr/bin:/bin"
  export PATH
fi
HOOK="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/commit-sanity.sh"
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT
cd "$TMP" || exit 1
git init -q .
git config user.email t@example.com
git config user.name test
mkdir -p .claude/hooks/lib
cp "$HOOK" .claude/hooks/commit-sanity.sh
cp "$(dirname "$HOOK")/lib/shell_segments.py" .claude/hooks/lib/
fail=0
run() {
  local expect=$1 desc=$2 cmd=$3 out blocked=pass
  out=$(printf '{"tool_input":{"command":%s}}' "$(printf '%s' "$cmd" | jq -Rs .)" | bash .claude/hooks/commit-sanity.sh)
  printf '%s' "$out" | grep -q '"permissionDecision": *"deny"' && blocked=block
  if [ "$blocked" = "$expect" ]; then printf '  ok    %s (%s)\n' "$desc" "$expect"
  else printf '  FAIL  %s: expected %s, got %s -- %s\n' "$desc" "$expect" "$blocked" "$out"; fail=1; fi
}
echo 'commit-sanity-local:'
mkdir -p other
 git -C other init -q
git -C other config user.email t@example.com
git -C other config user.name test
printf 'x\n' > other/o.txt
git -C other add o.txt
run pass 'git-dir commit in unrelated repository' "git --git-dir=$TMP/other/.git commit -am x"
otherhome=$(mktemp -d)
git -C "$otherhome" init -q unrelated
saved_home=$HOME
HOME=$otherhome
export HOME
run pass 'tilde resolves to unrelated repository' 'git -C ~/unrelated commit -am x'
HOME=$saved_home
export HOME
rm -rf "$otherhome"
run block 'commit after visiting unrelated repository' "cd $TMP/other && cd '$TMP' && git commit -am x"
long_command="$(head -c 200001 /dev/zero | tr '\0' x); git commit -am x"
run block 'commit after more than 200000 characters is denied' "$long_command"
exit "$fail"
