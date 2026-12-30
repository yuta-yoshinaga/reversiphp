#!/usr/bin/env bash
set -euo pipefail
minimum=80.00 # lines; same as the sister repositories
script_dir=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
repo_root=$(CDPATH= cd -- "$script_dir/../.." && pwd -P)
cd "$repo_root"
mkdir -p coverage
rm -rf coverage/html coverage/clover.xml

coverage_image=${REVERSIPHP_COVERAGE_IMAGE:-reversiphp-coverage}
use_host=0
if command -v php >/dev/null 2>&1; then
  modules=$(php -m)
  if printf '%s\n' "$modules" | grep -Eiq '^(pcov|xdebug)$'; then use_host=1; fi
fi
if [ "$use_host" -eq 1 ]; then
  export XDEBUG_MODE=coverage
  set +e
  bash "$script_dir/run-tests.sh" --coverage-clover ../../coverage/clover.xml --coverage-html ../../coverage/html
  test_status=$?
  set -e
else
  if ! command -v docker >/dev/null 2>&1 || ! docker image inspect "$coverage_image" >/dev/null 2>&1; then
    printf '%s\n' 'Coverage image is unavailable. Build it with: docker build -t reversiphp-coverage - < .claude/scripts/coverage.Dockerfile' >&2
    exit 127
  fi
  export REVERSIPHP_PHP_DOCKER=1 REVERSIPHP_PHP_IMAGE="$coverage_image" REVERSIPHP_PHP_OUTPUT_DIR=coverage XDEBUG_MODE=coverage
  set +e
  bash "$script_dir/run-tests.sh" --coverage-clover ../../coverage/clover.xml --coverage-html ../../coverage/html
  test_status=$?
  set -e
fi
if [ "$test_status" -ne 0 ]; then exit "$test_status"; fi
if [ ! -s coverage/clover.xml ]; then
  printf '%s\n' 'Coverage report coverage/clover.xml is missing or empty.' >&2
  exit 1
fi
python3 -I - "$repo_root/coverage/clover.xml" "$repo_root" "$minimum" "${GITHUB_STEP_SUMMARY:-}" <<'PYTHON'
import sys
import xml.etree.ElementTree as ET
from decimal import Decimal
from pathlib import Path

report_path, repo_root, minimum_text, summary_path = sys.argv[1:]
minimum = Decimal(minimum_text)
repo = Path(repo_root).resolve()
root = ET.parse(report_path).getroot()
rows = []
total_covered = 0
total_statements = 0
invalid = False

def ranges(numbers):
    if not numbers:
        return "—"
    result = []
    start = previous = numbers[0]
    for number in numbers[1:]:
        if number == previous + 1:
            previous = number
            continue
        result.append(str(start) if start == previous else f"{start}-{previous}")
        start = previous = number
    result.append(str(start) if start == previous else f"{start}-{previous}")
    return ", ".join(result)

for file_node in root.iter("file"):
    metrics = file_node.find("metrics")
    if metrics is None:
        continue
    statements = int(metrics.attrib.get("statements", "0"))
    covered = int(metrics.attrib.get("coveredstatements", "0"))
    filename = file_node.attrib.get("name", "")
    path = Path(filename)
    if path.is_absolute() and path.parts[:2] == ("/", "app"):
        relative = Path(*path.parts[2:]).as_posix()
    elif path.is_absolute():
        try:
            relative = path.resolve().relative_to(repo).as_posix()
        except ValueError:
            relative = path.as_posix()
    else:
        relative = path.as_posix()
    if not relative.startswith("scripts/"):
        relative = "scripts/" + relative.lstrip("./")
    if not (relative.startswith("scripts/Model/") or relative.startswith("scripts/Controller/")):
        print(f"Coverage report contains out-of-scope file: {relative}", file=sys.stderr)
        invalid = True
    lines = [int(line.attrib["num"]) for line in file_node.findall("./line") if line.attrib.get("type") == "stmt" and int(line.attrib.get("count", "0")) == 0]
    percentage = f"{covered * 100 / statements:.2f}%" if statements else "—"
    rows.append((relative, percentage, ranges(lines)))
    total_covered += covered
    total_statements += statements

if total_statements == 0:
    print("Coverage report has zero statements.", file=sys.stderr)
    sys.exit(1)
lines = ["| File | Line coverage | Uncovered lines |", "| --- | ---: | --- |"]
for filename, percentage, uncovered in sorted(rows):
    lines.append(f"| {filename} | {percentage} | {uncovered} |")
total_percentage = total_covered * 100 / total_statements
lines.extend(["", f"Total line coverage: {total_percentage:.2f}% ({total_covered}/{total_statements})"])
output = "\n".join(lines) + "\n"
print(output, end="", flush=True)
if summary_path:
    with open(summary_path, "a", encoding="utf-8") as summary:
        summary.write(output)
if invalid:
    sys.exit(1)
if Decimal(total_covered * 100) < minimum * total_statements:
    print(f"Line coverage {total_percentage:.2f}% is below {minimum:.2f}%", file=sys.stderr)
    sys.exit(1)
PYTHON
