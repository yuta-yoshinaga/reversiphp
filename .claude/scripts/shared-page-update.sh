#!/usr/bin/env bash
set -euo pipefail

# This pushes a branch and opens a pull request, so it runs only in GitHub Actions.
: "${RUNNER_TEMP:?run the workflow Shared Page Update instead}"
repo_root=$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)
cd "$repo_root"
report=${1:?usage: shared-page-update.sh <report-file>}
: > "$report"
tracked_paths=(index.html manifest.json js css images fonts .claude/scripts/shared-page.version)
old=$(cat .claude/scripts/shared-page.version)
tag=$(gh api repos/yuta-yoshinaga/reversigo/releases/latest --jq .tag_name) || exit $?
if [[ ! $tag =~ ^v[0-9]+\.[0-9]+\.[0-9]+$ ]]; then echo "invalid latest reversigo tag: $tag" >&2; exit 1; fi
if [[ $(printf '%s\n%s\n' "$old" "$tag" | sort -V | tail -n 1) != "$tag" || $old == "$tag" ]]; then echo "up to date ($old)"; exit 0; fi

title="feat: use the page of reversigo $tag"
prs=$(gh pr list --head chore/shared-page --state all --limit 100 --json number,title,state,author,isCrossRepository)
same_open=$(printf '%s' "$prs" | jq -r --arg title "$title" '[.[] | select(.title == $title and .state == "OPEN" and .author.login == "app/github-actions" and .isCrossRepository == false)][0].number // empty')
same_closed=$(printf '%s' "$prs" | jq -r --arg title "$title" '[.[] | select(.title == $title and .state == "CLOSED" and .author.login == "app/github-actions" and .isCrossRepository == false)][0].number // empty')
if [[ -n $same_open ]]; then echo "PR #$same_open already open"; exit 0; fi
if [[ -n $same_closed ]]; then echo "reversigo $tag was skipped"; exit 0; fi

if sync_output=$(bash .claude/scripts/shared-page.sh sync "$tag" 2>&1); then :; else
  printf 'reversigo の画面を %s から %s に更新できませんでした。\n\n```text\n%s\n```\n\n手元で再現するコマンド: `bash .claude/scripts/shared-page.sh sync %s`\n' "$old" "$tag" "$sync_output" "$tag" > "$report"
  exit 0
fi
if [[ -z $(git status --porcelain -- "${tracked_paths[@]}" | grep -vF '.claude/scripts/shared-page.version') ]]; then
  printf '%s\n' "$old" > .claude/scripts/shared-page.version
  echo "page is unchanged"
  exit 0
fi

branch=chore/shared-page
bot_email='41898282+github-actions[bot]@users.noreply.github.com'
remote_sha=
remote_line=$(git ls-remote origin "refs/heads/$branch")
if [[ -n $remote_line ]]; then git fetch origin "+refs/heads/$branch:refs/remotes/origin/$branch"; remote_sha=$(git rev-parse "refs/remotes/origin/$branch"); fi
if [[ -n $remote_sha ]]; then
  # An amended commit keeps its author, so look at the committer too.
  remote_people=$(git show -s --format='%ae %ce' "$remote_sha")
  if [[ $remote_people != "$bot_email $bot_email" ]]; then
    printf 'ブランチ %s の先頭コミットは人の作業です。上書きせず更新を止めました（%s）。取り込み済みか不要なら、ブランチを消すと次の確認で再開します。\n' "$branch" "$remote_sha" > "$report"
    exit 0
  fi
fi
git switch -C "$branch"
git add -A -- "${tracked_paths[@]}"
git -c user.name='github-actions[bot]' -c user.email="$bot_email" commit -m "$title"
git push --force-with-lease="$branch:$remote_sha" origin "HEAD:refs/heads/$branch"

open_pr=$(printf '%s' "$prs" | jq -r '[.[] | select(.state == "OPEN" and .author.login == "app/github-actions" and .isCrossRepository == false)][0].number // empty')
files=$(git diff-tree --no-commit-id --name-only -r HEAD -- "${tracked_paths[@]}" | sed 's/^/- /')
body="$RUNNER_TEMP/shared-page-pr.md"
cat > "$body" <<EOF
## 概要

$old → $tag

[reversigo の比較](https://github.com/yuta-yoshinaga/reversigo/compare/$old...$tag)

## 変更した画面のファイル

$files

## マージ前に確認

- [ ] CI が動いている（自動で作られた PR では、この画面で実行の承認が要ることがあります）
- [ ] \`docs/page-server-contract.md\` の差分にサーバーの対応が必要な変更がない
- [ ] 新しい \`features\` が増えていない（このサーバーが使うものは \`index.html\` の起動行にあります）
- [ ] PC とスマホの幅で対局を最後まで行える
- [ ] \`index.html\` の \`<head>\` の差分を確認した

この PR を閉じると $tag は見送りになり、次の版が出たときに新しい PR が作られます。

\`develop\` にマージしても、本番 https://reversiphp.onrender.com/ にはまだ反映されません。\`master\` に反映したときに公開されます。
EOF
if [[ -n $open_pr ]]; then gh pr edit "$open_pr" --title "$title" --body-file "$body"; else gh pr create --base develop --head "$branch" --title "$title" --body-file "$body"; fi
