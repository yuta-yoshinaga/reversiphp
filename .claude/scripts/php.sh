#!/usr/bin/env bash
set -u
script_dir=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
repo_root=$(CDPATH= cd -- "$script_dir/../.." && pwd -P)
if [ "${REVERSIPHP_PHP_DOCKER:-}" != 1 ] && command -v php >/dev/null 2>&1; then
  exec php "$@"
fi
image=${REVERSIPHP_PHP_IMAGE:-php:8.5-cli-alpine}
if command -v docker >/dev/null 2>&1 && docker image inspect "$image" >/dev/null 2>&1; then
  cwd=$(pwd -P)
  case "$cwd" in
    "$repo_root") workdir=/app ;;
    "$repo_root"/*) workdir="/app/${cwd#"$repo_root"/}" ;;
    *) workdir=/app ;;
  esac
  volumes=(-v "$repo_root:/app:ro")
  if [ -n "${REVERSIPHP_PHP_OUTPUT_DIR:-}" ]; then
    volumes+=(-v "$repo_root/$REVERSIPHP_PHP_OUTPUT_DIR:/app/$REVERSIPHP_PHP_OUTPUT_DIR")
  fi
  exec docker run --rm -i --network none --user "$(id -u):$(id -g)" "${volumes[@]}" -w "$workdir" "$image" php "$@"
fi
printf '%s\n' "PHP is unavailable. Install PHP or run 'docker pull $image' to use the local Docker image." >&2
exit 127
