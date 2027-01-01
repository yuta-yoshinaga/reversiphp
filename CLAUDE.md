# ReversiPHP

## Overview

ReversiPHP is a plain PHP Reversi web application. `composer.json` requires only `ext-mbstring`; it does not pin a PHP version. PHPUnit is configured for development tests. Framework, static analysis, and formatting tooling are not configured.

The page files (`index.html`, `manifest.json`, `js/`, `css/`, `images/`, and `fonts/`) are copied from [reversigo](https://github.com/yuta-yoshinaga/reversigo); the pinned version is in `.claude/scripts/shared-page.version`. Do not edit these files here: fix them in reversigo, then import with `bash .claude/scripts/shared-page.sh sync <tag>`. The only local `index.html` differences are the startup line and `og:image` URL. CI’s Shared Page job checks the copy. Shared Page Update runs weekly and on demand, and opens a PR from `chore/shared-page`; closing it skips that version. CI on that PR starts only after a person approves the run on the PR page. A copy failure is reported in the “画面の更新が止まっています” issue. The page sends jQuery POST requests to `scripts/Controller/index.php` for `setSetting`, `resume`, `reset`, `redraw`, `undo`, and `reversiPlay`. `ReversiWebController` interprets requests and coordinates `ReversiInteractor`, `ReversiJsonPresenter`, and `ReversiSession`; the interactor depends on the model and the output interface, while the JSON presenter implements that interface. `LayersTest` checks these dependency directions and keeps HTTP and session access at the controller boundary. The presenter returns delegate events as JSON `callbacks`: `ViewMsgDlg`, `DrawSingle`, `CurColMsg`, `CurStsMsg`, `Wait`, `LastMove`, `Moves`, and `GameResult`. `scripts/Model/ReversiPlay.php` manages turns and CPU play; `scripts/Model/Reversi.php` implements board rules; `scripts/Model/ReversiAnz.php` holds the values of `Reversi::AnalysisReversi()`, which only the tests call. Supporting model files are `scripts/Model/ReversiSetting.php`, `scripts/Model/ReversiConst.php`, `scripts/Model/ReversiPoint.php`, and `scripts/Model/ReversiHistory.php`. `ReversiPlay` uses `ReversiSearch` for strong CPU moves with `CPU_SEARCH_BUDGET` work units per move, not time, and for やや強い moves with a per-square budget cap.

Settings are stored in browser `localStorage` under `appSetting-php`. `ReversiPlay::__sleep()` defines what is saved in the PHP session; review it when adding properties.

## Commands and tests

```sh
bash .claude/scripts/lint.sh
bash .claude/scripts/shared-page.sh check
bash .claude/scripts/run-tests.sh
bash .claude/scripts/coverage.sh  # line coverage; output in coverage/html
bash .claude/scripts/container-test.sh  # requires Docker
for t in .claude/hooks/*.test.sh .agents/hooks/*.test.sh; do bash "$t" || exit $?; done
bash scripts/shared-hooks.sh check
PORT=8080 bash .claude/scripts/serve.sh
docker pull php:8.5-cli-alpine
```

`make` targets are optional aliases; Make may not be installed in every environment.

Use `.claude/scripts/php.sh` as the PHP entry point. It uses host PHP when present, otherwise the already available `php:8.5-cli-alpine` Docker image. It never pulls automatically; install that image with `docker pull php:8.5-cli-alpine`. If neither PHP nor the image is available, it exits 127. The host PHP version is not fixed by the project.

Run `bash .claude/scripts/composer.sh install` first; when using Docker, first run `docker pull composer:2`. Run all tests with `bash .claude/scripts/run-tests.sh`; run one file with `bash .claude/scripts/run-tests.sh ReversiPlayTest.php`, or select tests by name with `--filter`. Add tests as `final class XxxTest extends TestCase` in `scripts/Test/XxxTest.php`; PHPUnit discovers them automatically. Write expected values directly instead of deriving them from application constants. Tests that use randomness must call `srand()` themselves. Use the `ReversiPlayEvents` trait for shared game setup. Warnings and tests without assertions fail.

`bash .claude/scripts/coverage.sh` runs the tests with PCOV or Xdebug, lists the uncovered lines per file, writes HTML to `coverage/html`, and fails when line coverage is below `minimum` in that script. Without a PHP that has either extension it uses the local image `reversiphp-coverage`; build it once with `docker build -t reversiphp-coverage - < .claude/scripts/coverage.Dockerfile`. CI runs it on PHP 8.5 in place of `run-tests.sh` and puts the table in the job summary. Line coverage does not show whether a test would notice a bug: use `mutation-proof` for that.

Available Make targets are `install`, `test`, `lint`, `hooks-test`, `check`, `shared-page`, `coverage`, and `run`. `lint` runs `php -l`. `run` defaults to port 8080 and binds to 127.0.0.1. Hooks also require `jq` and `python3`. Helper scripts run Python with `python3 -I` so that files in the current directory are not imported. All cases pass on PHP 8.4 and 8.5 with zero diagnostics. Cookies use HTTPS-aware Secure, requests from other sites are blocked, and Apache limits access to the controller endpoint.

Run `git commit` as its own command, not after `cd` or `&&`: the commit gates (staged PHP syntax and the test suite) only inspect commands that start with `git commit`.

## Development rules

- Keep tests deterministic. `scripts/Model/ReversiPlay.php` uses `rand()` for CPU moves. Arrange board states directly with the confirmed `Reversi::setMasuStsForcibly()` method instead of relying on random play.
- Preserve the existing tab indentation, `///` comment headers, and each file's current line endings. Check line endings with `git ls-files --eol`; many files use CRLF.
- `scripts/` contains application code, not helper scripts, except `scripts/shared-hooks.sh` and `scripts/shared-hooks.conf`, whose location is fixed by repo-standards. Put other development helpers under `.claude/scripts/`.
- Files in `.claude/hooks/shared-hooks.manifest` are exact copies from repo-standards at the commit in `scripts/shared-hooks.conf`; CI fails when one differs. Fix them in repo-standards, then run `bash scripts/shared-hooks.sh sync <SHA>` with a commit of its `main` branch and read the diff. PHP-specific checks belong in `php-syntax-guard.sh`.
- API documentation is generated from `Doxygen/Doxyfile.doxy` by `.github/workflows/api-docs.yml` and published on every push to `develop`. It leaves out `scripts/Test`, and a class, member or parameter without a description fails the build, so give every new one a `/// @brief` line. Do not commit generated `_site/`. Published API documentation: https://yuta-yoshinaga.github.io/reversiphp/
- CodeQL checks JavaScript and GitHub Actions; it does not support PHP.

## Git

The default branch and pull request target are `develop`. Render automatically deploys `master` to production reversiphp from the `Dockerfile`, without waiting for CI results. `develop` is not deployed; the Container job in CI builds the same image and checks it on every pull request. Deployments of commits that change no served file are avoided with the build filters of the service: `Dockerfile`, `.dockerignore`, `index.html`, `manifest.json`, `js/**`, `css/**`, `images/**`, `fonts/**`, `scripts/Controller/**`, `scripts/Model/**`. The health check is `/`. When the `Dockerfile` copies a new path, update the service with `render services update <service> --health-check-path / --build-filter-path <path> ...`, passing the full build filter list; the command removes filters not named even when changing another setting, so compare settings before and after. Game state is stored in the PHP session. A moves cookie lets the server rebuild the game if the session is gone. When no game exists, reset, redraw, undo and reversiPlay return 409, and the page starts a new game with the same settings. `resume` continues an unfinished game when mode, type, player and board size match, and applies the other settings to it; otherwise it starts a new game. `ReversiSetting::fromRequest()` validates settings. Pushes and merges require explicit user instruction in the current session.

Renovate (`renovate.json`) opens dependency updates as pull requests against `develop` on Monday from 00:00 to 09:00 Asia/Tokyo, at least seven days after a release, and never merges them itself. Doxygen releases are tracked from `DOXYGEN_TAG` in `.github/workflows/api-docs.yml` and grouped under `doxygen`. When Renovate updates that tag, update `DOXYGEN_SHA256` in `.github/workflows/api-docs.yml` by hand or Build API Docs fails. Dependabot opens only security fixes. A person merges both. Pull request checks cannot try the "release actions" group. A push to `master` runs `release-tag.yml`, which creates the next tag (without `v`, after 1.0.5) and a GitHub Release from the Conventional Commits since the last tag.

Use Conventional Commits: `<type>[optional scope]: <description>`.

## Skill routing

- Pull request preparation and landing: `land-pr`.
- Mutation testing: `mutation-proof`.
- Review tests for assertions that can pass without checking behavior: `vacuous-test-hunter` agent.

The Verify Deploy workflow checks production after pushes to `master` and daily. Render deploys `master` from the root Dockerfile; its Build Filter is `Dockerfile, .dockerignore, index.html, manifest.json, css/**, fonts/**, images/**, js/**, scripts/Controller/**, scripts/Model/**`. Keep `scripts/verify-deploy.sh`'s site file list in sync with that filter. `/version` is an Apache alias for `scripts/Controller/version_endpoint.php`, which the filter covers. It returns `RENDER_GIT_COMMIT` (or `unknown`) without creating a session. The Container job runs the pinned reversigo browser test through `.claude/scripts/browser-test.sh`.
