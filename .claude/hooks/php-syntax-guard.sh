#!/usr/bin/env bash
# PreToolUse(Bash) gate: check the syntax of staged PHP blobs before commit.
set -uo pipefail
cd "$(git rev-parse --show-toplevel)" || exit 1

payload=$(cat)
cmd=$(printf '%s' "$payload" | jq -r '.tool_input.command // ""')
case "$cmd" in
  git\ commit*) ;;
  *) echo '{}'; exit 0 ;;
esac

# Read each staged blob, not the working tree. Deleted files are excluded.
while IFS= read -r -d '' file; do
  [ -n "$file" ] || continue
  output=$(git show ":$file" | bash .claude/scripts/php.sh -l 2>&1)
  status=$?
  if [ "$status" -eq 127 ]; then
    jq -nc --arg file "$file" --arg output "$output" '{hookSpecificOutput:{hookEventName:"PreToolUse",permissionDecision:"deny",permissionDecisionReason:("Blocked: PHP syntax check unavailable for staged file " + $file + " because PHP is not installed or could not be run (exit 127). " + $output)}}'
    exit 0
  fi
  if [ "$status" -ne 0 ]; then
    jq -nc --arg file "$file" --arg output "$output" '{hookSpecificOutput:{hookEventName:"PreToolUse",permissionDecision:"deny",permissionDecisionReason:("Blocked: PHP syntax error in staged file " + $file + ":\n" + $output)}}'
    exit 0
  fi
done < <(git diff --cached --name-only -z --diff-filter=ACMR -- '*.php')

echo '{}'
