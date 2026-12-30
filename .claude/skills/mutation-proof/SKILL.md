---
name: mutation-proof
description: Prove a PHP test detects a targeted code change by running it once with a literal mutation and again after restoration.
allowed-tools: Read, Grep, Glob, Bash
argument-hint: "<file> <old-literal> <new-literal> -- <test command...>"
---

# Mutation Proof

Use this after adding a test that claims to cover a branch:

```bash
bash .claude/skills/mutation-proof/scripts/mutate.sh scripts/Model/ReversiPoint.php '$this->_x = 0;' '$this->_x = 1;' -- bash .claude/scripts/run-tests.sh ReversiPointTest.php
```

Choose a mutation that breaks the behavior asserted by the test. The literal must match exactly once; zero or multiple matches abort. The script restores the original file before the second run and on interruption. In `ReversiPointTest.php`, `testGetter` expects a new point's `getx()` to equal `0`, so changing the constructor's x value to `1` is detected. To run one file, use `-- bash .claude/scripts/run-tests.sh ReversiPointTest.php`.

Use `bash .claude/scripts/run-tests.sh` as the test command.

`PROVEN` means the mutated run failed and the restored run passed. `NOT PROVEN` means the test passed under mutation. `BROKEN BASELINE` means the restored test failed. More than the default three PHPUnit errors and failures in the final summary line triggers a collateral failure warning; output without a summary counts as zero. Set `MUTATION_MAX_FAILURES` to change that threshold.
