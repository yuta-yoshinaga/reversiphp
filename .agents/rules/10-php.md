---
trigger: always_on
---
# PHP Rules

- Run PHP through `.claude/scripts/php.sh`.
- Run syntax checks with `bash .claude/scripts/lint.sh` and tests with `bash .claude/scripts/run-tests.sh`.
- Install dependencies first with `bash .claude/scripts/composer.sh install`. Run all tests with `bash .claude/scripts/run-tests.sh`, one file with `bash .claude/scripts/run-tests.sh ReversiPlayTest.php`, and selected names with `--filter`.
- Place tests in `scripts/Test/XxxTest.php` as `final class XxxTest extends TestCase`; PHPUnit discovers them automatically. Write expected values directly, seed randomness with `srand()` in tests that use it, and use `ReversiPlayEvents` for shared game setup. Warnings and tests without assertions fail.
- Keep tests deterministic. CPU moves use `rand()` in `scripts/Model/ReversiPlay.php`; directly arrange board states with `Reversi::setMasuStsForcibly()`.
- Check `ReversiPlay::__sleep()` when changing serialized properties.
- Preserve existing tabs, `///` comment headers, and file line endings.
