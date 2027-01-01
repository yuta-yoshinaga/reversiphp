#!/usr/bin/env bash
# Run reversigo's live browser test against a locally started image.
# Usage: browser-test.sh <image>
set -euo pipefail
image=${1:?image is required}
id=''
cleanup() {
  local rc=$?
  if [[ $rc -ne 0 && -n $id ]]; then docker logs "$id" >&2 || true; fi
  if [[ -n $id ]]; then docker rm -f "$id" >/dev/null 2>&1 || true; fi
  exit "$rc"
}
trap cleanup EXIT

(cd reversigo/e2e && npm ci && npx playwright install --with-deps --only-shell chromium)
id=$(docker run -d --tmpfs /tmp:mode=1777 --memory=512m --cpus=0.5 -p 127.0.0.1:18080:8080 "$image")
ready=0
for _ in {1..60}; do
  if curl -fsS --max-time 2 http://127.0.0.1:18080/ >/dev/null; then ready=1; break; fi
  sleep 1
done
[[ $ready == 1 ]]
(cd reversigo/e2e && node live.js http://127.0.0.1:18080/)
echo "$image passed the browser test"
