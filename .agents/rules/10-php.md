---
trigger: always_on
---
# PHP Rules

- Run PHP through `.claude/scripts/php.sh`.
- Run syntax checks with `bash .claude/scripts/lint.sh` and tests with `bash .claude/scripts/run-tests.sh`.
- `scripts/Test/Test.php` may exit 0 despite failed cases; rely on the test wrapper's exit status.
- Tests use relative `require` paths and must run from `scripts/Test`.
- Register each new test class in `scripts/Test/Test.php` and update the expected suite count in `.claude/scripts/run-tests.sh`.
- Keep tests deterministic. CPU moves use `rand()` in `scripts/Model/ReversiPlay.php`; directly arrange board states with `Reversi::setMasuStsForcibly()`.
- Check `ReversiPlay::__sleep()` when changing serialized properties.
- Preserve existing tabs, `///` comment headers, and file line endings.
