#!/usr/bin/env bash
# Build the image that Render runs and check it over HTTP.
set -euo pipefail

root=$(cd "$(dirname "$0")/../.." && pwd)
image=reversiphp-container-test
# A port other than the default proves that PORT is honoured.
port=10000
version=0123456789abcdef0123456789abcdef01234567
cid=''
tmp=$(mktemp -d)
cleanup() {
  [ -z "$cid" ] || docker rm -f "$cid" >/dev/null 2>&1 || true
  rm -rf "$tmp"
}
trap cleanup EXIT

docker build -q -t "$image" "$root" >/dev/null
cid=$(docker run -d --memory 512m -e PORT="$port" -e RENDER_GIT_COMMIT="$version" -p "127.0.0.1::$port" "$image")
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

version_body=$(curl -fsS "$base/version")
if [ "$version_body" = "$version" ]; then ok '/version receives RENDER_GIT_COMMIT'; else ng "/version returned '$version_body'"; fi
curl -s -m 10 -D "$tmp/head" -o /dev/null "$base/version"
if grep -qi '^content-type: text/plain; charset=utf-8' "$tmp/head" && grep -qi '^cache-control: no-store' "$tmp/head" && ! grep -qi '^set-cookie:' "$tmp/head"; then ok '/version has plain text, no-store, and no cookie'; else ng '/version headers are incorrect'; fi
if grep -Fixq 'X-Content-Type-Options: nosniff' <(tr -d '\r' <"$tmp/head") && grep -Fixq 'Referrer-Policy: same-origin' <(tr -d '\r' <"$tmp/head"); then ok '/version has security headers'; else ng '/version is missing security headers'; fi

api="$base/scripts/Controller/index.php"
status() { curl -s -m 10 -o "$tmp/body" -D "$tmp/head" -w '%{http_code}' -b "$tmp/jar" -c "$tmp/jar" "$@"; }
header() { tr -d '\r' <"$tmp/head" | sed -n "s/^$1: //Ip"; }

for path in / /manifest.json /js/markup.js /images/preview.png /js/func.js /css/bootstrap.min.css /css/theme/Cerulean/bootstrap.min.css; do
  if [ "$(status "$base$path")" = 200 ]; then ok "serves $path"; else ng "does not serve $path"; fi
done
# Check every local src/href referenced by the returned page, plus assets named by its manifest.
status "$base/" >/dev/null
cp "$tmp/body" "$tmp/index.html"
status "$base/manifest.json" >/dev/null
cp "$tmp/body" "$tmp/manifest.json"
: >"$tmp/page-assets"
python3 -I - "$tmp/index.html" "$tmp/manifest.json" "$tmp/page-assets" <<'PY_ASSETS'
from html.parser import HTMLParser
import pathlib, sys, json
class Assets(HTMLParser):
    def __init__(self): super().__init__(); self.paths=[]
    def handle_starttag(self, tag, attrs):
        for key, value in attrs:
            if key in ("src", "href") and value and not value.startswith(("http:", "https:", "//", "data:", "#")):
                self.paths.append("/" + value.lstrip("./"))
a=Assets(); a.feed(pathlib.Path(sys.argv[1]).read_text(errors="replace"))
if not a.paths: raise SystemExit("index.html contained no local src/href assets")
for item in json.loads(pathlib.Path(sys.argv[2]).read_text())["icons"]:
    a.paths.append("/" + item["src"].lstrip("./"))
pathlib.Path(sys.argv[3]).write_text("\n".join(dict.fromkeys(a.paths)) + "\n")
PY_ASSETS
while IFS= read -r path; do
  if [ "$(status "$base$path")" = 200 ]; then ok "page asset $path"; else ng "page asset $path is unavailable"; fi
done < "$tmp/page-assets"
[ -s "$tmp/page-assets" ] || ng 'the page names no assets'
for path in /README.md /Dockerfile /.git/config /CLAUDE.md /scripts/Test/ReversiTest.php /js/ /css/ /composer.json /composer.lock /phpunit.xml /vendor/autoload.php; do
  code=$(status "$base$path")
  case "$code" in 403|404) ok "hides $path" ;; *) ng "$path answered $code" ;; esac
done

# Security headers apply to successful pages, replies, and errors.
check_security_headers() {
  local label=$1
  for expected in 'X-Content-Type-Options: nosniff' 'Referrer-Policy: same-origin'; do
    if tr -d '\r' <"$tmp/head" | grep -Fixq "$expected"; then ok "$label has $expected"; else ng "$label is missing $expected"; fi
  done
}
status "$base/" >/dev/null
check_security_headers 'page'
status -d func=reset "$api" >/dev/null
check_security_headers 'reply'
status "$base/not-found" >/dev/null
check_security_headers '404'

# Forwarded HTTPS sets Secure while the local HTTP path leaves it off; php.ini attributes remain.
rm -f "$tmp/jar"
code=$(curl -s -m 10 -o "$tmp/body" -D "$tmp/head" -w '%{http_code}' -c "$tmp/jar" -H 'X-Forwarded-Proto: https' -d func=setSetting -d 'para[mMode]=1' -d 'para[mMasuCnt]=6' "$api")
cookie=$(tr -d '\r' <"$tmp/head" | sed -n 's/^Set-Cookie: PHPSESSID=[^;]*; //Ip')
case "${cookie,,}" in *secure*httponly*samesite=lax*) ok 'HTTPS cookie keeps Secure, HttpOnly, and SameSite=Lax' ;; *) ng "HTTPS cookie attributes are '$cookie'" ;; esac
secure_game=$(tr -d '\r' <"$tmp/head" | sed -n 's/^Set-Cookie: reversi-game=[^;]*; //Ip')
case "${secure_game,,}" in expires=*\;\ max-age=2592000\;\ path=/scripts/controller/index.php\;\ secure\;\ httponly\;\ samesite=lax*) ok 'HTTPS game cookie has expected attributes and max-age' ;; *) ng "HTTPS game cookie attributes are '$secure_game'" ;; esac
rm -f "$tmp/jar"
code=$(curl -s -m 10 -o "$tmp/body" -D "$tmp/head" -w '%{http_code}' -c "$tmp/jar" -d func=reset "$api")
cookie=$(tr -d '\r' <"$tmp/head" | sed -n 's/^Set-Cookie: PHPSESSID=[^;]*; //Ip')
case "${cookie,,}" in *secure*) ng 'HTTP cookie unexpectedly has Secure' ;; *httponly*samesite=lax*) ok 'HTTP cookie omits Secure and keeps HttpOnly and SameSite=Lax' ;; *) ng "HTTP cookie attributes are '$cookie'" ;; esac

# Cross-site requests are rejected before session creation.
for spec in 'Sec-Fetch-Site: cross-site' 'Origin: https://foreign.example'; do
  rm -f "$tmp/jar"
  code=$(curl -s -m 10 -o "$tmp/body" -D "$tmp/head" -w '%{http_code}' -H "$spec" -d func=setSetting -d 'para[mMasuCnt]=6' "$api")
  if [ "$code" = 403 ] && ! grep -qi '^Set-Cookie:' "$tmp/head" && grep -q 'ほかのサイトからは操作できません。' "$tmp/body"; then ok "rejects $spec without a cookie"; else ng "$spec answered $code or created a cookie"; fi
done
for spec in 'Sec-Fetch-Site: same-origin' "Origin: $base"; do
  code=$(curl -s -m 10 -o "$tmp/body" -D "$tmp/head" -w '%{http_code}' -H "$spec" -d func=setSetting -d 'para[mMasuCnt]=6' "$api")
  if [ "$code" = 200 ]; then ok "allows $spec"; else ng "$spec answered $code"; fi
done
code=$(curl -s -m 10 -o "$tmp/body" -D "$tmp/head" -w '%{http_code}' -d func=redraw "$api")
if [ "$code" = 409 ] && ! grep -qi '^Set-Cookie: reversi-game=' "$tmp/head"; then ok '409 without a session does not set the game cookie'; else ng "sessionless redraw answered $code or set the game cookie"; fi

for path in /scripts/Model/Reversi.php /scripts/Controller/ReversiSession.php; do
  code=$(curl -s -o /dev/null -w '%{http_code}' "$base$path")
  if [ "$code" = 403 ]; then ok "denies $path"; else ng "$path answered $code"; fi
done

# Page files keep their names across releases, so browsers must ask before reusing
# one, and an unchanged file must not be sent again.
for path in / /js/func.js /css/style.css /css/bootstrap.min.css /images/preview.png; do
  for encoding in identity gzip; do
    status -H "Accept-Encoding: $encoding" "$base$path" >/dev/null
    cache=$(header Cache-Control); etag=$(header ETag)
    again=$(status -H "Accept-Encoding: $encoding" -H "If-None-Match: $etag" "$base$path")
    if [ "$cache" = no-cache ] && [ -n "$etag" ] && [ "$again" = 304 ]; then
      ok "browsers check $path again ($encoding)"
    else
      ng "$path ($encoding): Cache-Control '$cache', ETag '$etag', second request $again"
    fi
  done
done
status -d func=reset "$base/scripts/Controller/index.php" >/dev/null
case "$(header Cache-Control)" in *no-store*) ok 'replies are never stored' ;; *) ng "a reply has Cache-Control '$(header Cache-Control)'" ;; esac

# The second request must see the game that the first one stored in the session.
# Count the stones drawn, once per square.
draws() { python3 -I -c 'import json,sys; print(len({(str(f["param1"]), str(f["param2"])) for f in json.load(open(sys.argv[1]))["callbacks"].get("funcs", []) if f["func"]=="DrawSingle" and f["param3"]}))' "$tmp/body" 2>/dev/null || echo error; }
size() { python3 -I -c 'import json,sys; print(len({(str(f["param1"]), str(f["param2"])) for f in json.load(open(sys.argv[1]))["callbacks"].get("funcs", []) if f["func"]=="DrawSingle"}))' "$tmp/body" 2>/dev/null || echo error; }
code=$(status -d func=setSetting -d 'para[mMode]=1' -d 'para[mAssist]=0' -d 'para[mMasuCnt]=6' "$api")
count=$(draws)
if [ "$code" = 200 ] && [ "$count" = 4 ] && [ "$(size)" = 36 ]; then ok 'starts a 6x6 game'; else ng "a 6x6 game answered $code with $count stones on $(size) squares"; fi
code=$(status -d func=reversiPlay -d y=1 -d x=3 "$api")
count=$(draws)
if [ "$code" = 200 ] && [ "$count" = 2 ]; then ok 'plays a move in the stored game'; else ng "a move answered $code with $count stones"; fi

# The game cookie restores a game without the PHP session cookie.
game_cookie=$(tr -d '\r' <"$tmp/head" | sed -n 's/^Set-Cookie: reversi-game=\([^;]*\);.*/\1/Ip')
game_attrs=$(tr -d '\r' <"$tmp/head" | sed -n 's/^Set-Cookie: reversi-game=[^;]*; //Ip')
case "${game_attrs,,}" in expires=*\;\ max-age=2592000\;\ path=/scripts/controller/index.php\;\ httponly\;\ samesite=lax*) ok 'game cookie has path, HttpOnly, and SameSite=Lax' ;; *) ng "game cookie attributes are '$game_attrs'" ;; esac
case "${game_attrs,,}" in *secure*) ng 'HTTP game cookie unexpectedly has Secure' ;; esac
status -d func=redraw "$api" >/dev/null
cp "$tmp/body" "$tmp/session-redraw"
code=$(curl -s -m 10 -o "$tmp/body" -D "$tmp/head" -w '%{http_code}' -H "Cookie: reversi-game=$game_cookie" -d func=redraw "$api")
if [ "$code" = 200 ] && python3 -I - "$tmp/session-redraw" "$tmp/body" <<'PY_COMPARE'
import json, sys
left=json.load(open(sys.argv[1]))['callbacks'].get('funcs', [])
right=json.load(open(sys.argv[2]))['callbacks'].get('funcs', [])
def selected(items): return [(x.get('func'), x.get('param1'), x.get('param2'), x.get('param3')) for x in items if x.get('func') in ('DrawSingle', 'Moves')]
raise SystemExit(0 if selected(left)==selected(right) else 1)
PY_COMPARE
then ok 'game cookie restores the board without PHPSESSID'; else ng "game cookie redraw answered $code or changed the board"; fi
cp "$tmp/body" "$tmp/game-redraw"
code=$(curl -s -m 10 -o "$tmp/body" -D "$tmp/head" -w '%{http_code}' -H "Cookie: reversi-game=$game_cookie" -d func=reversiPlay -d y=1 -d x=2 "$api")
if [ "$code" = 200 ] && python3 -I - "$tmp/game-redraw" "$tmp/body" <<'PY_MOVE'
import json, sys

def moves(path):
    funcs=json.load(open(path))['callbacks'].get('funcs', [])
    return [str(item.get('param1', '')) for item in funcs if item.get('func') == 'Moves']
old, new = moves(sys.argv[1]), moves(sys.argv[2])
raise SystemExit(0 if len(old) == 1 and len(new) == 1 and len(new[0]) > len(old[0]) else 1)
PY_MOVE
then ok 'legal move after game-cookie redraw adds a move'; else ng "move after game-cookie redraw answered $code or Moves did not grow"; fi
code=$(curl -s -m 10 -o "$tmp/body" -D "$tmp/head" -w '%{http_code}' -H 'Cookie: reversi-game=damaged' -d func=redraw "$api")
if [ "$code" = 409 ] && ! grep -qi '500' "$tmp/head"; then ok 'damaged game cookie gives 409'; else ng "damaged game cookie answered $code"; fi

code=$(status -d func=setSetting -d 'para[mMasuCnt]=1000' "$api")
count=$(size)
if [ "$code" = 200 ] && [ "$count" = 64 ]; then ok 'ignores an impossible board size'; else ng "board size 1000 answered $code with $count squares"; fi
code=$(status --data-urlencode 'func=<script>alert(1)</script>' "$api")
if [ "$code" = 400 ] && ! grep -q '<script' "$tmp/body" && grep -qi '^content-type: text/plain' "$tmp/head"; then ok 'does not echo an unknown function'; else ng "an unknown function answered $code"; fi

# The page depends on the exact replies. After an intended change, run with
# UPDATE_GOLDEN=1 and review the difference.
golden="$root/.claude/scripts/container-test.golden"
rm -f "$tmp/jar"
replay() {
  local name=$1; shift
  echo "## $name"
  curl -s -m 10 -D "$tmp/head" -o "$tmp/body" -b "$tmp/jar" -c "$tmp/jar" "$@" "$api"
  tr -d '\r' <"$tmp/head" | grep -iE '^(HTTP|Access-Control|Content-Type|Set-Cookie):?' | grep -iv '^Set-Cookie: reversi-game=' | sed -E 's/PHPSESSID=[^;]+/PHPSESSID=*/'
  # One drawing instruction per line keeps differences readable.
  sed 's/},{/},\n{/g' "$tmp/body"
  echo
}
{
  replay 'no function' -d a=b
  replay 'unknown function' -d func=nope
  replay 'function is a list' -d 'func[]=reset'
  replay 'reset before any setting' -d func=reset
  replay 'settings are missing' -d func=setSetting
  replay 'settings are not a list' -d func=setSetting -d para=x
  replay 'two players on 6x6 with assist' -d func=setSetting -d 'para[mMode]=1' -d 'para[mAssist]=1' -d 'para[mMasuCnt]=6'
  replay 'legal move' -d func=reversiPlay -d y=1 -d x=3
  replay 'occupied square' -d func=reversiPlay -d y=1 -d x=3
  replay 'outside the board' -d func=reversiPlay -d y=6 -d x=0
  replay 'no x' -d func=reversiPlay -d y=1
  replay 'no y' -d func=reversiPlay -d x=1
  replay 'negative y' -d func=reversiPlay -d y=-1 -d x=1
  replay 'y is a list' -d func=reversiPlay -d 'y[]=1' -d x=1
  replay 'the game goes on after bad requests' -d func=reversiPlay -d y=1 -d x=2
  replay 'reset' -d func=reset
  replay 'redraw' -d func=redraw
  replay 'resume same settings' -d func=resume -d 'para[mMode]=1' -d 'para[mAssist]=1' -d 'para[mMasuCnt]=6'
  replay 'resume different board size' -d func=resume -d 'para[mMode]=1' -d 'para[mAssist]=1' -d 'para[mMasuCnt]=8'
  replay 'undo with nothing to undo' -d func=undo
  replay 'legal move after resume' -d func=reversiPlay -d y=2 -d x=4
  replay 'undo after a legal move' -d func=undo
} >"$tmp/replies"
if [ "${UPDATE_GOLDEN:-}" = 1 ]; then cp "$tmp/replies" "$golden"; echo 'note the recorded replies were rewritten'; fi
if diff -u "$golden" "$tmp/replies"; then ok 'replies match the recorded ones'; else ng 'replies differ from the recorded ones'; fi

if [ "$(docker exec "$cid" id -u)" != 0 ]; then ok 'does not run as root'; else ng 'runs as root'; fi
if docker logs "$cid" 2>&1 | grep -E 'PHP (Warning|Fatal|Deprecated|Notice)|\[error\]|\[emerg\]'; then ng 'the log has errors'; else ok 'the log has no errors'; fi
exit "$fail"
