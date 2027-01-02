# Single-server staging and deployment

Use a fresh single-host database. Keep demo records and previous API tokens out
of hosted environments. This configuration targets a small installation on
Ubuntu with Nginx, PHP 8.3 FPM and CLI (SQLite, XML, curl, mbstring), Composer 2,
Bun and Node 22.12+ at /usr/bin/node. Use an unprivileged release account.
The built frontend calls /api/v1 on its own origin. Never expose Vite or Artisan
development servers. Only ports 80 and 443 should serve public traffic.

## Prepare a release

1. Check out a reviewed commit under /srv/coursiq/releases and build in that
   directory with the same PHP and Node versions used by the server.

       bun install --frozen-lockfile
       bun run build
       cd laravel
       composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction

2. From laravel, copy ../deploy/hosted.env.example to a private persistent
   environment file outside the repository. Link it as .env. Set the exact
   HTTPS origin with no trailing slash and supply authenticated SMTP settings
   and a verified sender. Keep the file readable only by the release account
   and PHP-FPM group. Generate APP_KEY once with php artisan key:generate
   --force and keep a protected backup. Preserve it across deployments.
3. Create /var/lib/coursiq/academy.sqlite once. Give the PHP-FPM account
   write access to the database directory, storage and bootstrap/cache only.
   Use persistent storage for cache and logs. Keep the database on local disk.
   Run Artisan commands with the same permissions and environment as PHP-FPM.
   Back up before migration. On initial installation only, seed the role
   definitions and provision the administrator.

       php artisan migrate --force
       php artisan db:seed --force
       php artisan coursiq:provision my-academy admin@example.org

   Replace the example email with a monitored mailbox. The command prompts
   privately for the password. Use Members to add instructor and student
   accounts. Share passwords privately. The first verified login confirms
   email ownership. Existing legacy 2FA accounts are blocked in hosted mode.
4. Create a non-login coursiq system account for the frontend. Point
   /srv/coursiq/current at this release. Install coursiq.service in
   /etc/systemd/system. Replace academy.example.org and certificate paths in
   coursiq.nginx, install it under /etc/nginx/conf.d with a .conf suffix, and
   configure certificate renewal. Check the PHP socket and run nginx -t.
   Start the service with systemctl daemon-reload and systemctl enable --now
   coursiq. Reload Nginx and PHP-FPM. Keep staging access restricted.
5. Set COURSIQ_HOSTED=true in the protected environment and run php artisan
   config:cache and php artisan route:cache. Verify APP_DEBUG=false. From
   the repository root run sh deploy/smoke.sh https://your-domain.example.
   Test email delivery, one-time login, account suspension, course publishing,
   student progress and certificate printing on the target host before launch.

## Paid courses

Leave both Stripe secrets empty for free-only installations. Configure the
Stripe secret key and webhook signing secret in the server environment only.
Use test mode first. Register checkout.session.completed at
https://your-domain.example/api/v1/billing/stripe. Refresh configuration
after changes. The checkout uses card payments in USD or INR and the price
stored on the course. Test success, cancellation, duplicate event delivery
and a wrong signature. Confirm exactly one enrollment and a paid_at timestamp
in course_checkouts before enabling live payments. Returning from checkout
requires signing back in. Refunds, disputes and tax treatment require operator
handling. Reconcile Stripe with the local ledger before any rollback.

## Operations

Monitor /up, sign-in failures, disk usage, SMTP errors, TLS expiry and failed
webhooks. Back up SQLite with sqlite3 /var/lib/coursiq/academy.sqlite
".backup /secure/location/academy.sqlite" on a protected volume. Encrypt and
copy backups off host. Test restoration in isolation and run PRAGMA integrity_check.
Keep the application key and deployment environment backups separate.

Before an upgrade, stop writes, take a backup and keep the previous release.
Apply migrations once, refresh caches, switch the symlink and restart the
frontend and PHP-FPM. On failure, block traffic and restore the compatible
release and database together. Reconcile any payments before reopening.
Review dependency advisories and licenses with the pinned release. Verify
the target host, capacity and recovery process before handling real data.
