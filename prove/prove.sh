#!/bin/sh
# Asks a real WordPress about every lock, as a visitor who is not signed in. Needs Node.js and curl; nothing is installed.
#   sh prove/prove.sh                 # starts WordPress in WordPress Playground on 127.0.0.1:9400 and stops it afterwards
#   PORT=9500 sh prove/prove.sh       # on another port
#   sh prove/prove.sh http://my.test  # asks a throwaway site of yours that has paper-locks-demo.php active
set -eu
here=$(cd "$(dirname "$0")" && pwd)
site=${1:-}
work=$(mktemp -d)
jar=$work/jar
log=$work/log
starter=
stop() {
	for pid in $(cat "$work/pid" 2>/dev/null) $starter; do kill "$pid" 2>/dev/null || true; done
	rm -rf "$work"
}
trap stop EXIT
trap 'exit 130' INT TERM
if [ -z "$site" ]; then
	port=${PORT:-9400}
	site=http://127.0.0.1:$port
	if curl -s -o /dev/null --max-time 2 "$site/"; then
		echo "Something answers at $site already. Choose another port: PORT=9500 sh prove/prove.sh" >&2
		exit 2
	fi
	PAPER_LOCKS_PORT=$port PAPER_LOCKS_PID=$work/pid NODE_OPTIONS="--require \"$here/loopback.cjs\"" \
		npx --yes @wp-playground/cli@latest server --port "$port" \
		--mount "$here/paper-locks-demo.php:/wordpress/wp-content/mu-plugins/paper-locks-demo.php" >"$log" 2>&1 &
	starter=$!
	tries=0
	until grep -q 'Ready!' "$log"; do
		tries=$((tries + 1))
		if [ "$tries" -gt 180 ] || ! kill -0 "$starter" 2>/dev/null; then
			echo "WordPress did not start:" >&2
			grep -v '^npm ' "$log" | tail -5 >&2
			exit 2
		fi
		sleep 1
	done
fi

# Playground answers the first request with a redirect and a cookie of its own; nobody is signed in by it.
curl -s -L -o /dev/null -c "$jar" "$site/"

wrong=0
ask() { # name, what the visitor sends, address without broken/repaired
	broken=$(curl -s -g -b "$jar" "$(printf '%s' "$3" | sed 's/KIND/broken/')")
	repaired=$(curl -s -g -b "$jar" "$(printf '%s' "$3" | sed 's/KIND/repaired/')")
	case $broken in *OPEN*) broken=open ;; *) broken='refused  <- not as expected' wrong=1 ;; esac
	case $repaired in *OPEN*) repaired='open  <- not as expected' wrong=1 ;; *) repaired=refused ;; esac
	printf '%-34s %-26s %-9s %s\n' "$1" "$2" "$broken" "$repaired"
}
ajax="$site/wp-admin/admin-ajax.php?action=pl"
printf '%-34s %-26s %-9s %s\n' RULE 'THE VISITOR SENDS' BROKEN REPAIRED
ask rest-permission-returns-response nothing "$site/?rest_route=/paper-locks/v1/response/KIND"
ask nonce-only-checked-when-sent 'no nonce' "${ajax}_nonce_KIND"
ask check-result-unused 'no nonce' "${ajax}_unused_KIND"
ask is-admin-as-permission nothing "${ajax}_is_admin_KIND"
ask refusal-without-exit nothing "${ajax}_redirect_KIND"
ask hash-compared-loosely 'hash=0' "${ajax}_hash_KIND&hash=0"
ask esc-sql-outside-quotes 'id=0 OR 1=1' "${ajax}_sql_KIND&id=0%20OR%201=1"
ask request-key-printed-raw 'a field named "><b>' "${ajax}_key_KIND&%22%3E%3Cb%3E=1"
exit $wrong
