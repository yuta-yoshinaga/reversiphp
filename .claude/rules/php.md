---
globs: ["**/*.php"]
---
# PHP Development Rules

- Use `.claude/scripts/php.sh` to run PHP. It uses installed PHP or the existing `php:8.5-cli-alpine` image and does not pull images automatically.
- Run `.claude/scripts/lint.sh` for PHP syntax checks. First install dependencies with `.claude/scripts/composer.sh install`; run all tests with `.claude/scripts/run-tests.sh`, one file with `.claude/scripts/run-tests.sh ReversiPlayTest.php`, and tests by name with `--filter`. Warnings and tests without assertions fail.
- Place tests in `scripts/Test/XxxTest.php` as `final class XxxTest extends TestCase`; PHPUnit discovers them automatically. Write expected values directly rather than reading application constants, call `srand()` in tests that use randomness, and use `ReversiPlayEvents` for shared game setup.
- Keep tests deterministic. CPU moves use `rand()` in `scripts/Model/ReversiPlay.php`; construct board states using the confirmed `Reversi::setMasuStsForcibly()` method.
- Review `ReversiPlay::__sleep()` when adding properties because it controls session serialization.
- Preserve existing tab indentation, `///` comment headers, and line endings. Check tracked line endings with `git ls-files --eol`.
- There is no configured formatter or static analyzer. Line coverage is checked by `.claude/scripts/coverage.sh`; CI runs it on PHP 8.5.
