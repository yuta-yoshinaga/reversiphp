#!/usr/bin/env bash
set -uo pipefail
pr=${1:?usage: merge-gate.sh <pr-number> [expected-head-sha]}
expected=${2:-$(git rev-parse HEAD 2>/dev/null)}
fail=0
say() { printf '  %-6s %s\n' "$1" "$2"; }
echo "merge gate: PR #$pr"
if ! head=$(gh pr view "$pr" --json headRefOid --jq .headRefOid 2>/dev/null); then
  say FAIL 'cannot read PR head (gh command failed)'; exit 1
fi
# A push can return the previous commit's green checks briefly; require the exact head.
if [ -n "$head" ] && [ "$head" = "$expected" ]; then say ok "head matches ($head)"; else say FAIL "PR head '$head' != expected '$expected'"; fail=1; fi
if ! checks=$(gh pr checks "$pr" --json bucket,name 2>/dev/null); then
  say FAIL 'cannot read checks (gh command failed)'; echo 'VERDICT: BLOCKED'; exit 1
fi
if ! parsed=$(printf '%s' "$checks" | python3 -I -c 'import json,sys; c=json.load(sys.stdin); print(sum(x.get("bucket")=="pending" for x in c)); print(", ".join(x.get("name","") for x in c if x.get("bucket") not in ("pass","skipping","pending"))); print(sum(x.get("bucket")!="skipping" for x in c))' 2>/dev/null); then
  say FAIL 'cannot parse checks returned by gh'; echo 'VERDICT: BLOCKED'; exit 1
fi
pending=$(printf '%s\n' "$parsed" | sed -n '1p')
failing=$(printf '%s\n' "$parsed" | sed -n '2p')
total=$(printf '%s\n' "$parsed" | sed -n '3p')
if [ "$pending" = 0 ]; then say ok "no pending checks ($total total)"; else say FAIL "$pending check(s) pending -- wait for them to finish"; fail=1; fi
if [ -z "$failing" ]; then say ok 'no failing, cancelled, or unknown checks'; else say FAIL "failing/cancelled/unknown: $failing"; fail=1; fi
# Nine checks cover Container, Hook Tests, Shared Page, PHP 8.4, PHP 8.5, Build API Docs, and the CodeQL
# javascript-typescript, actions, and combined results; fewer means CI is incomplete.
# Skipped jobs verified nothing (Deploy API Docs is always skipped on a PR), so they do not count.
if [ "$total" -ge 9 ] 2>/dev/null; then say ok "check count meets floor ($total >= 9)"; else say FAIL "only $total checks reported (need at least 9) -- an empty or incomplete list is not proof of green"; fail=1; fi
# An empty array satisfies the all-green check above; review text still needs a human read.
if ! comments=$(gh pr view "$pr" --json comments --jq '[.comments[]]|length' 2>/dev/null); then say FAIL 'cannot retrieve review comments'; fail=1; else say note "$comments review comment(s) -- read them all"; fi
# Review bodies can contain findings even when the review state is not blocking.
if ! reviews=$(gh pr view "$pr" --json reviews --jq '[.reviews[]]|length' 2>/dev/null); then say FAIL 'cannot retrieve PR reviews'; fail=1; else say note "$reviews PR review(s) -- read their bodies"; fi
if ! gh api "repos/{owner}/{repo}/pulls/$pr/comments" --jq '.[]|"  inline: \(.path):\(.line // "outdated") \(.user.login)"' 2>/dev/null; then say FAIL 'cannot retrieve inline review comments'; fail=1; fi
if [ "$fail" -ne 0 ]; then echo 'VERDICT: BLOCKED'; exit 1; fi
echo 'VERDICT: gate passed -- report result; merge only on explicit current-session instruction'
