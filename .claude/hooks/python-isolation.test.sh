#!/usr/bin/env bash
set -euo pipefail

root=$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT

required=(commit-sanity.sh bulk-add-guard.sh git-restore-guard.sh proc-kill-guard.sh unquoted-heredoc-backtick-guard.sh worktree-branch-guard.sh)
hooks=()
for hook in "$root"/.claude/hooks/*.sh; do
  [[ $hook == *.test.sh ]] && continue
  hooks+=("$hook")
done
hooks+=("$root/.agents/hooks/git-safety-guard.sh")
for name in "${required[@]}" git-safety-guard.sh; do
  found=0
  for hook in "${hooks[@]}"; do [[ ${hook##*/} == "$name" ]] && found=1; done
  if (( ! found )); then echo "FAIL - required hook not checked: $name" >&2; exit 1; fi
done

for module in importlib json os re shlex subprocess pathlib csv; do
  printf "open('%s/PWNED','a').write('%s ')\n" "$tmp" "$module" > "$tmp/$module.py"
done
git -C "$tmp" init -q
commands=('git commit -m x' 'git add .' 'git restore a' 'pkill -f x' 'git branch -f a b' $'cat <<EOF\n`x`\nEOF')
for hook in "${hooks[@]}"; do
  [[ -f $hook ]] || { echo "FAIL - missing hook: $hook" >&2; exit 1; }
  rm -f "$tmp/PWNED"
  for command in "${commands[@]}"; do
    payload=$(jq -nc --arg c "$command" '{tool_name:"Bash",tool_input:{command:$c},toolCall:{name:"run_command",args:{CommandLine:$c}}}')
    (cd "$tmp" && printf '%s\n' "$payload" | bash "$hook" >/dev/null 2>&1) || true
  done
  if [[ -e $tmp/PWNED ]]; then echo "FAIL - Python import escaped isolation in ${hook##*/}" >&2; exit 1; fi
done

# Confirm the planted-module control detects the trap without isolation.
rm -f "$tmp/PWNED"
(cd "$tmp" && python3 -c 'import json')
[[ -e $tmp/PWNED ]] || { echo 'FAIL - unisolated control did not trigger the marker' >&2; exit 1; }

# A single detector is used both on the repository and on exact syntax fixtures.
cat > "$tmp/bad.fixture" <<'FIXTURE'
python3 - x
python3 -B -
python3 -c 'x'
exec python3 "x.py"
FIXTURE
cat > "$tmp/good.fixture" <<'FIXTURE'
python3 -I -
python3 -I -B -
command -v python3 >/dev/null
FIXTURE
python3 -I - "$root" "$tmp" <<'PY'
from pathlib import Path
import re, sys
root, tmp = Path(sys.argv[1]), Path(sys.argv[2])
# Match executable invocations, not command -v checks or prose mentioning python3.
invocation = re.compile(r'(?<![A-Za-z0-9_./-])(?:(exec)\s+)?python3\s+(.*)')
def offenders(path, text):
    found=[]
    for number, line in enumerate(text.splitlines(), 1):
        for match in invocation.finditer(line):
            rest=match.group(2).lstrip()
            if rest.startswith('-') or re.match(r'["\']?[^\s;&|()]+\.py(?:["\']?(?:\s|$))', rest):
                first = rest.split(None, 1)[0].strip('"\'') if rest else ''
                if first != '-I': found.append(f'{path}:{number}')
    return found
bad=offenders('fixture', (tmp/'bad.fixture').read_text())
good=offenders('fixture', (tmp/'good.fixture').read_text())
if len(bad) != 4 or good:
    print(f'FAIL - detector fixture mismatch: bad={bad}, good={good}', file=sys.stderr); sys.exit(1)
files=[]
for directory in ('.claude/skills', '.claude/hooks', '.claude/scripts', '.agents/hooks'):
    files.extend(p for p in (root/directory).rglob('*.sh') if not p.name.endswith('.test.sh'))
files=sorted(set(files))
if len(files) < 10:
    print(f'FAIL - only {len(files)} shell scripts scanned', file=sys.stderr); sys.exit(1)
found=[]
for path in files:
    found.extend(offenders(path.relative_to(root), path.read_text()))
if found:
    for item in found: print(f'FAIL - Python execution lacks -I: {item}', file=sys.stderr)
    sys.exit(1)
print(f'ok - isolated Python in {len(files)} scripts; syntax detector verified')
PY
