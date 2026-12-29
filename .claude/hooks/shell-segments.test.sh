#!/usr/bin/env bash
set -euo pipefail
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
python3 -I -B - "$SCRIPT_DIR/lib/shell_segments.py" <<'PY'
import importlib.util
import os
import sys

spec = importlib.util.spec_from_file_location("shell_segments", sys.argv[1])
module = importlib.util.module_from_spec(spec)
spec.loader.exec_module(module)
here = os.getcwd()
assert module.commands('git restore ' + chr(92) + '\n README.md', here)[0][:2] == ('git', ['restore', 'README.md'])
commands = module.commands('echo $((1<<2))\ngit restore x', here)
assert commands[0][:2] == ('echo', ['$((1<<2))']) and commands[1][:2] == ('git', ['restore', 'x'])
assert module.commands('cat <<< "hi"\ngit restore x', here)[-1][:2] == ('git', ['restore', 'x'])
assert [item[:2] for item in module.commands("cat <<'EOF'\ngit restore x\nEOF\ngit status", here)] == [('cat', []), ('git', ['status'])]
commands = module.commands('git restore x 2>&1 | tail -3', here)
assert [item[:2] for item in commands] == [('git', ['restore', 'x']), ('tail', ['-3'])]
assert module.commands("git commit -m $'don\\'t' # comment", here)[0][:2] == ('git', ['commit', '-m', "don't"])
assert module.commands('echo ${#x} a#b', here)[0][:2] == ('echo', ['${#x}', 'a#b'])
try:
    module.commands('git restore "x', here)
except ValueError:
    pass
else:
    raise AssertionError('unclosed quote did not raise ValueError')
assert any(item[:2] == ('git', ['restore', 'a']) for item in module.commands("bash -c 'git restore a'", here))
assert any(item[:2] == ('git', ['restore', 'a']) for item in module.commands('out="$(git restore a 2>&1)"', here))
PY
echo 'shell-segments: all cases passed'
