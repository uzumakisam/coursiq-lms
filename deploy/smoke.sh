#!/bin/sh
set -eu
origin=${1:?Supply the HTTPS academy origin without a trailing slash}
case "$origin" in https://*) ;; *) exit 2 ;; esac
curl -fsS --max-time 15 "$origin/up" >/dev/null
curl -fsS --max-time 15 "$origin/" | grep -q 'Welcome to Coursiq'
check() {
    code=$(curl -sS --max-time 15 -o /dev/null -w '%{http_code}' -H 'Accept: application/json' "$origin/api/v1/$1")
    [ "$code" = "$2" ] || { echo "$1 returned $code, expected $2"; exit 1; }
}
check me 401
check install/status 404
check admin/updater/history 404
echo 'Hosted smoke checks passed.'
