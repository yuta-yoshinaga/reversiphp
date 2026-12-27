#!/usr/bin/env bash
set -u
script_dir=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
repo_root=$(CDPATH= cd -- "$script_dir/../.." && pwd -P)
port=${PORT:-8080}
if command -v php >/dev/null 2>&1; then
  cd "$repo_root" || exit 1
  exec php -S "127.0.0.1:$port" -t "$repo_root"
fi
image=${REVERSIPHP_PHP_IMAGE:-php:8.5-cli-alpine}
if command -v docker >/dev/null 2>&1 && docker image inspect "$image" >/dev/null 2>&1; then
  exec docker run --rm -i --init -p "127.0.0.1:$port:8080" -v "$repo_root:/app:ro" -w /app "$image" php -S 0.0.0.0:8080 -t /app
fi
printf '%s\n' "PHP server is unavailable. Install PHP or run 'docker pull $image' to use the local Docker image." >&2
exit 127
