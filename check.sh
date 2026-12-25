#!/bin/sh
# The rules parse, every example is judged as its comment says, and every rule has an example, a lock in prove/ and a line in the README.
set -eu
cd "$(dirname "$0")"
export SEMGREP_SEND_METRICS=off SEMGREP_ENABLE_VERSION_CHECK=0
semgrep scan --metrics=off --validate --quiet --config rules
semgrep scan --metrics=off --test --config rules rules
for rule in rules/*.yaml; do
	name=$(basename "$rule" .yaml)
	grep -q "id: $name\$" "$rule" || { echo "$rule: the id is not the name of the file" >&2; exit 1; }
	for place in "rules/$name.php:ruleid: $name" "rules/$name.php:ok: $name" "prove/prove.sh:ask $name " "README.md:rules/$name.php"; do
		grep -q "${place#*:}" "${place%%:*}" || { echo "$name is missing in ${place%%:*}" >&2; exit 1; }
	done
done
echo "$(ls rules/*.yaml | wc -l | tr -d ' ') rules, all with examples and a lock"
