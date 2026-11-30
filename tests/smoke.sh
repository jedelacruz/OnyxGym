#!/usr/bin/env bash
# ============================================
# ONYX GYM — Smoke test: open every page as guest / member / staff / owner
# and fail on PHP warnings, notices, fatal errors or HTTP 500.
#   bash tests/smoke.sh [base-url]      (default http://127.0.0.1:8090)
# ============================================
B=${1:-http://127.0.0.1:8090}
DIR=$(cd "$(dirname "$0")/.." && pwd)
TMP=$(mktemp -d)
fail=0

login() { # jar email
  local tok
  tok=$(curl -s -c "$1" -b "$1" "$B/login.php" | grep -o 'name="csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
  curl -s -c "$1" -b "$1" -o /dev/null --data-urlencode "csrf=$tok" --data-urlencode "email=$2" --data-urlencode "password=password123" "$B/login.php"
}

: > "$TMP/guest.txt"
login "$TMP/member.txt" maria.santos@gmail.com
login "$TMP/staff.txt" staff@onyxgym.ph
login "$TMP/owner.txt" admin@onyxgym.ph

pages=$(cd "$DIR" && ls *.php | grep -v -E '^(logout|notifications)\.php$')
for f in $pages; do
  for who in guest member staff owner; do
    out=$(curl -s -L -b "$TMP/$who.txt" -w $'\n%{http_code}' "$B/$f")
    code=$(printf '%s' "$out" | tail -1)
    err=$(printf '%s' "$out" | grep -o -E '<b>(Fatal error|Warning|Notice|Deprecated|Parse error)</b>[^<]{0,200}|Uncaught [A-Za-z]+[^<]{0,200}' | head -2)
    if [ -n "$err" ] || [ "$code" = "500" ]; then
      echo "FAIL $f [$who] HTTP $code :: $err"
      fail=1
    fi
  done
done
rm -rf "$TMP"
[ $fail = 0 ] && echo "smoke: all pages OK for guest/member/staff/owner" || echo "smoke: FAILURES above"
exit $fail
