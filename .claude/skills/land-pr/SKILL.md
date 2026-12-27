---
name: land-pr
description: Verify the merge gate for a PR (head SHA, completed checks, check-count floor, and reviews read). Use when checking whether a PR is ready to merge.
allowed-tools: Read, Grep, Glob, Bash
argument-hint: "<pr-number>"
---

# Land PR

Run the read-only gate and review its output:

```sh
bash .claude/skills/land-pr/scripts/merge-gate.sh <pr-number> [expected-head-sha]
```

The gate checks that the PR head matches the expected commit, no checks are pending or failing, and at least six checks were reported. The floor is six because a pull request reports Hook Tests, PHP 8.4, PHP 8.5, Analyze (javascript-typescript), Analyze (actions), and the combined CodeQL result.

Read all review comments, including inline comments, and confirm whether outdated comments were addressed:

```sh
gh pr view <pr-number> --json comments --jq '.comments[].body'
gh api repos/{owner}/{repo}/pulls/<pr-number>/comments --jq '.[]|"\(.path):\(.line // "outdated")\n\(.body)\n---"'
```

Merging a PR runs the Heroku deploy workflow in `.github/workflows/deploy.yml` unless it is disabled in the GitHub Actions settings. Check with `gh workflow list --all` and report its state before merging.

If any gate condition fails, stop and report it. Merge only when the user has explicitly instructed you to merge this PR in the current session. Without that instruction, report the gate result and stop. The gate script itself never merges.
