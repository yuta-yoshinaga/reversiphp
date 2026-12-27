#!/usr/bin/env bash
# Ensure every installed script hook is wired from settings and vice versa.
set -euo pipefail
cd "$(dirname "$0")/../.."
python3 - <<'PY'
import json, pathlib, re, sys

settings = json.loads(pathlib.Path('.claude/settings.json').read_text(encoding='utf-8'))
commands = [hook.get('command', '') for groups in settings.get('hooks', {}).values()
            for group in groups for hook in group.get('hooks', [])]
referenced = set()
for command in commands:
    referenced.update(re.findall(r'\.claude/hooks/([A-Za-z0-9_.-]+\.sh)', command))
actual = {path.name for path in pathlib.Path('.claude/hooks').glob('*.sh')
          if not path.name.endswith('.test.sh')}
if not actual:
    print('FAIL no script hooks found')
    sys.exit(1)
missing = sorted(actual - referenced)
absent = sorted(referenced - actual)
if missing or absent:
    if missing:
        print('FAIL script hooks not referenced by settings: ' + ', '.join(missing))
    if absent:
        print('FAIL settings reference missing script hooks: ' + ', '.join(absent))
    sys.exit(1)
print(f'  ok    {len(actual)} script hooks are present and referenced')
PY
