#!/usr/bin/env bash
set -euo pipefail
# Run only on a disposable CI runner with a migrated test database.
test "${GITHUB_ACTIONS:-}" = true
tmp=$(mktemp -d)
pids=()
cleanup() {
  for pid in "${pids[@]}"; do kill "$pid" 2>/dev/null || true; done
  rm -rf "$tmp"
}
trap cleanup EXIT
(cd laravel && php artisan coursiq:demo --json > "$tmp/login.json")
export APP_ENV=production APP_DEBUG=false APP_URL=https://127.0.0.1:8443 COURSIQ_HOSTED=true
export MAIL_MAILER=smtp MAIL_HOST=127.0.0.1 MAIL_PORT=10255 MAIL_SCHEME=smtp MAIL_FROM_ADDRESS=academy@example.test
(cd laravel && php artisan config:cache && php artisan route:cache)
openssl req -newkey rsa:2048 -nodes -x509 -days 1 -subj '/CN=127.0.0.1' -addext 'subjectAltName=IP:127.0.0.1' -keyout "$tmp/key.pem" -out "$tmp/fullchain.pem" 2>/dev/null
cat > "$tmp/fpm.conf" <<EOF
[global]
error_log = /dev/stderr
daemonize = no
[app]
listen = $tmp/fpm.sock
pm = static
pm.max_children = 2
catch_workers_output = yes
EOF
/usr/sbin/php-fpm8.3 -F -y "$tmp/fpm.conf" &
pids+=($!)
NITRO_HOST=127.0.0.1 NITRO_PORT=3000 node .output/server/index.mjs &
pids+=($!)
{
  echo "pid $tmp/nginx.pid; error_log stderr; events {} http { access_log off; client_body_temp_path $tmp/body; fastcgi_temp_path $tmp/fast; proxy_temp_path $tmp/proxy; uwsgi_temp_path $tmp/uwsgi; scgi_temp_path $tmp/scgi;"
  sed -e "s|/etc/letsencrypt/live/academy.example.org/privkey.pem|$tmp/key.pem|g" \
    -e "s|/etc/letsencrypt/live/academy.example.org/fullchain.pem|$tmp/fullchain.pem|g" \
    -e 's|academy.example.org|127.0.0.1|g' -e 's|listen 80;|listen 127.0.0.1:8080;|' \
    -e 's|listen 443 ssl|listen 127.0.0.1:8443 ssl|' -e "s|/srv/coursiq/current|$PWD|g" \
    -e "s|/run/php/php8.3-fpm.sock|$tmp/fpm.sock|g" -e 's|include fastcgi_params|include /etc/nginx/fastcgi_params|' deploy/coursiq.nginx
  echo '}'
} > "$tmp/nginx.conf"
/usr/sbin/nginx -p "$tmp/" -c "$tmp/nginx.conf" -g 'daemon off;' &
pids+=($!)
export CURL_CA_BUNDLE="$tmp/fullchain.pem"
sleep 3
sh deploy/smoke.sh "$APP_URL"
/usr/bin/python3 deploy/test-login.py "$tmp"
db=laravel/database/database.sqlite
python3 deploy/snapshot.py "$db" "$tmp/backup.sqlite"
python3 deploy/snapshot.py "$tmp/backup.sqlite" "$tmp/restored.sqlite"
python3 - "$db" "$tmp/restored.sqlite" <<'PY'
import sqlite3, sys
with sqlite3.connect(sys.argv[1]) as source, sqlite3.connect(sys.argv[2]) as restored:
    assert source.execute("SELECT count(*) FROM users WHERE email_verified_at IS NOT NULL").fetchone()[0] > 0
    assert list(source.iterdump()) == list(restored.iterdump())
print("Restored database matches the migrated database and all rows.")
PY
