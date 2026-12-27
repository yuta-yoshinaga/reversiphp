#!/usr/bin/env bash
# Exercise inline settings hooks with stubbed PHP tools.
set -u
cd "$(dirname "$0")/../.." || exit 1

python3 - <<'PY'
import json, os, pathlib, subprocess, sys, tempfile

settings = json.loads(pathlib.Path('.claude/settings.json').read_text())
inline = [(event, hook['command']) for event, groups in settings.get('hooks', {}).items()
          for group in groups for hook in group.get('hooks', [])
          if '.claude/hooks/' not in hook.get('command', '')]
run_gates = [cmd for event, cmd in inline if event == 'PreToolUse' and 'run-tests.sh' in cmd]
post_hooks = [cmd for event, cmd in inline if event == 'PostToolUse' and 'php.sh' in cmd]
if len(run_gates) != 1:
    print(f'FAIL expected one run-tests gate, found {len(run_gates)}')
    sys.exit(1)
if len(post_hooks) != 1:
    print(f'FAIL expected one PHP PostToolUse hook, found {len(post_hooks)}')
    sys.exit(1)

fail = 0
with tempfile.TemporaryDirectory() as td:
    root = pathlib.Path(td)
    for args in (['git', 'init', '-q'], ['git', 'config', 'user.email', 'test@example.com'],
                 ['git', 'config', 'user.name', 'test']):
        subprocess.run(args, cwd=td, check=True)
    (root / 'probe.php').write_text('<?php echo 1;\n')
    subprocess.run(['git', 'add', 'probe.php'], cwd=td, check=True)
    env = {**os.environ, 'CLAUDE_PROJECT_DIR': td}
    gate = run_gates[0]
    for code, expected in ((23, 'deny'), (127, 'deny'), (0, 'allow')):
        (root / '.claude' / 'scripts').mkdir(parents=True, exist_ok=True)
        stub = root / '.claude' / 'scripts' / 'run-tests.sh'
        stub.write_text(f'#!/bin/sh\necho run-tests-sentinel-{code}\nexit {code}\n')
        stub.chmod(0o755)
        payload = json.dumps({'tool_input': {'command': 'git commit -m probe'}})
        result = subprocess.run(['bash', '-c', gate], cwd=td, env=env, input=payload,
                                capture_output=True, text=True, timeout=30)
        try:
            assert result.returncode == 0, result.stderr
            data = json.loads(result.stdout)
            actual = 'deny' if data.get('hookSpecificOutput', {}).get('permissionDecision') == 'deny' else 'allow'
            assert actual == expected, data
            if code:
                reason = data['hookSpecificOutput']['permissionDecisionReason']
                assert f'exited {code}' in reason and f'run-tests-sentinel-{code}' in reason
            print(f'  ok    run-tests exit {code} => {actual}')
        except (AssertionError, KeyError, json.JSONDecodeError) as exc:
            print(f'FAIL run-tests exit {code}: {exc}; rc={result.returncode}; out={result.stdout!r}')
            fail = 1

    # The gate must inspect the repository where git commit runs, regardless of CLAUDE_PROJECT_DIR.
    other = pathlib.Path(td) / 'other'
    other.mkdir()
    subprocess.run(['git', 'init', '-q'], cwd=other, check=True)
    (other / 'plain.txt').write_text('other repository\n')
    subprocess.run(['git', 'add', 'plain.txt'], cwd=other, check=True)
    (root / 'probe.php').write_text('<?php echo 2;\n')
    subprocess.run(['git', 'add', 'probe.php'], cwd=td, check=True)
    stub = root / '.claude' / 'scripts' / 'run-tests.sh'
    stub.write_text('#!/bin/sh\necho cwd-repository-test-failed\nexit 9\n')
    stub.chmod(0o755)
    payload = json.dumps({'tool_input': {'command': 'git commit -m probe'}})
    result = subprocess.run(['bash', '-c', gate], cwd=td,
                            env={**os.environ, 'CLAUDE_PROJECT_DIR': str(other)},
                            input=payload, capture_output=True, text=True, timeout=30)
    try:
        data = json.loads(result.stdout)
        reason = data['hookSpecificOutput']['permissionDecisionReason']
        assert result.returncode == 0 and data['hookSpecificOutput']['permissionDecision'] == 'deny'
        assert 'cwd-repository-test-failed' in reason and 'exited 9' in reason
        print('  ok    cwd staged PHP gate denies despite unrelated CLAUDE_PROJECT_DIR')
    except (AssertionError, KeyError, json.JSONDecodeError) as exc:
        print(f'FAIL cwd repository PHP gate: {exc}; rc={result.returncode}; out={result.stdout!r}')
        fail = 1

    php = root / '.claude' / 'scripts' / 'php.sh'
    php.write_text('#!/bin/sh\ncat >/dev/null\nexit "${PHP_STUB_EXIT:-0}"\n')
    php.chmod(0o755)
    post = post_hooks[0]
    for code, expected in ((1, 'block'), (0, 'allow')):
        payload = json.dumps({'tool_input': {'file_path': 'probe.php'},
                              'tool_response': {'filePath': 'probe.php'}})
        result = subprocess.run(['bash', '-c', post], cwd=td,
                                env={**env, 'PHP_STUB_EXIT': str(code)}, input=payload,
                                capture_output=True, text=True, timeout=30)
        try:
            assert result.returncode == 0, result.stderr
            if code:
                data = json.loads(result.stdout)
                assert data['decision'] == 'block' and 'probe.php' in data['reason']
                actual = 'block'
            else:
                assert not result.stdout.strip(), result.stdout
                actual = 'allow'
            assert actual == expected
            print(f'  ok    PostToolUse PHP exit {code} => {actual}')
        except (AssertionError, KeyError, json.JSONDecodeError) as exc:
            print(f'FAIL PostToolUse PHP exit {code}: {exc}; rc={result.returncode}; out={result.stdout!r}')
            fail = 1
sys.exit(fail)
PY
exit $?
