---
globs: ["**/*.php"]
---
# PHP Development Rules

- Use `.claude/scripts/php.sh` to run PHP. It uses installed PHP or the existing `php:8.5-cli-alpine` image and does not pull images automatically.
- Run `.claude/scripts/lint.sh` for PHP syntax checks and `.claude/scripts/run-tests.sh` for the test suite. `scripts/Test/Test.php` can exit 0 when tests fail; use the wrapper's result.
- Test scripts require `scripts/Test` as the working directory. Register new test classes in `scripts/Test/Test.php` and update the expected suite count in `.claude/scripts/run-tests.sh`.
- Keep tests deterministic. CPU moves use `rand()` in `scripts/Model/ReversiPlay.php`; construct board states using the confirmed `Reversi::setMasuStsForcibly()` method.
- Review `ReversiPlay::__sleep()` when adding properties because it controls session serialization.
- Preserve existing tab indentation, `///` comment headers, and line endings. Check tracked line endings with `git ls-files --eol`.
- There is no configured formatter, static analyzer, or coverage tool.
