#!/usr/bin/env bash
# Build the image that Render runs and check it over HTTP.
set -euo pipefail

root=$(cd "$(dirname "$0")/../.." && pwd)
image=reversiphp-container-test
# A port other than the default proves that PORT is honoured.
port=10000
cid=''
tmp=$(mktemp -d)
cleanup() {
  [ -z "$cid" ] || docker rm -f "$cid" >/dev/null 2>&1 || true
  rm -rf "$tmp"
}
trap cleanup EXIT

docker build -q -t "$image" "$root" >/dev/null
cid=$(docker run -d --memory 512m -e PORT="$port" -p "127.0.0.1::$port" "$image")
base="http://$(docker port "$cid" "$port" | head -1)"

fail=0
ok() { echo "ok   $1"; }
ng() { echo "FAIL $1" >&2; fail=1; }

ready=0
for _ in $(seq 30); do
  if curl -fsS -m 2 -o /dev/null "$base/" 2>/dev/null; then ready=1; break; fi
  sleep 0.5
done
if [ "$ready" -ne 1 ]; then docker logs "$cid" >&2; ng 'the page does not answer'; exit 1; fi

api="$base/scripts/Controller/index.php"
status() { curl -s -m 10 -o "$tmp/body" -D "$tmp/head" -w '%{http_code}' -b "$tmp/jar" -c "$tmp/jar" "$@"; }

for path in / /js/func.min.js /css/bootstrap.min.css /css/theme/Cerulean/bootstrap.min.css; do
  if [ "$(status "$base$path")" = 200 ]; then ok "serves $path"; else ng "does not serve $path"; fi
done
for path in /README.md /Dockerfile /.git/config /CLAUDE.md /scripts/Test/Test.php /js/ /css/; do
  code=$(status "$base$path")
  case "$code" in 403|404) ok "hides $path" ;; *) ng "$path answered $code" ;; esac
done

# The second request must see the game that the first one stored in the session.
# Count the stones drawn, once per square.
draws() { python3 -c 'import json,sys; print(len({(str(f["param1"]), str(f["param2"])) for f in json.load(open(sys.argv[1]))["callbacks"].get("funcs", []) if f["func"]=="DrawSingle" and f["param3"]}))' "$tmp/body" 2>/dev/null || echo error; }
size() { python3 -c 'import json,sys; print(len({(str(f["param1"]), str(f["param2"])) for f in json.load(open(sys.argv[1]))["callbacks"].get("funcs", []) if f["func"]=="DrawSingle"}))' "$tmp/body" 2>/dev/null || echo error; }
code=$(status -d func=setSetting -d 'para[mMode]=1' -d 'para[mAssist]=0' -d 'para[mMasuCnt]=6' "$api")
count=$(draws)
if [ "$code" = 200 ] && [ "$count" = 4 ] && [ "$(size)" = 36 ]; then ok 'starts a 6x6 game'; else ng "a 6x6 game answered $code with $count stones on $(size) squares"; fi
code=$(status -d func=reversiPlay -d y=1 -d x=3 "$api")
count=$(draws)
if [ "$code" = 200 ] && [ "$count" = 2 ]; then ok 'plays a move in the stored game'; else ng "a move answered $code with $count stones"; fi

code=$(status -d func=setSetting -d 'para[mMasuCnt]=1000' "$api")
count=$(size)
if [ "$code" = 200 ] && [ "$count" = 64 ]; then ok 'ignores an impossible board size'; else ng "board size 1000 answered $code with $count squares"; fi
code=$(status --data-urlencode 'func=<script>alert(1)</script>' "$api")
if [ "$code" = 400 ] && ! grep -q '<script' "$tmp/body" && grep -qi '^content-type: text/plain' "$tmp/head"; then ok 'does not echo an unknown function'; else ng "an unknown function answered $code"; fi

if [ "$(docker exec "$cid" id -u)" != 0 ]; then ok 'does not run as root'; else ng 'runs as root'; fi
if docker logs "$cid" 2>&1 | grep -E 'PHP (Warning|Fatal|Deprecated|Notice)|\[error\]|\[emerg\]'; then ng 'the log has errors'; else ok 'the log has no errors'; fi
exit "$fail"
