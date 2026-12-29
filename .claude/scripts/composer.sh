#!/usr/bin/env bash
set -u
script_dir=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
repo_root=$(CDPATH= cd -- "$script_dir/../.." && pwd -P)
cd "$repo_root"
if command -v php >/dev/null 2>&1 && command -v composer >/dev/null 2>&1; then
  exec composer "$@"
fi
image=${REVERSIPHP_COMPOSER_IMAGE:-composer:2}
if command -v docker >/dev/null 2>&1 && docker image inspect "$image" >/dev/null 2>&1; then
  exec docker run --rm -i --user "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/composer -v "$repo_root:/app" -w /app "$image" composer "$@"
fi
printf '%s\n' "Composer is unavailable. Install PHP and Composer or run 'docker pull composer:2' to use the local Docker image." >&2
exit 127
