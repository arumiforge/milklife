# Cloud session setup

Cloud agent containers start fresh, so tools and services are installed by the **Setup script** of the **MILKLIFE** cloud environment, not by agents mid-task (K62). Since 17 December 2026 the script prepares the new stack (K418, K430); the old CodeIgniter stack is no longer installed (K417).

- Installed: PHP 8.5 (ondrej PPA, `php` points to 8.5) with bcmath, curl, gd, intl, mbstring, pgsql, redis, sqlite3, xml, zip, pcntl, OPcache; Node 26 at `/usr/bin/node` (the image's Node 22 stays first in `PATH`; run `export PATH=/usr/bin:$PATH` when Node 26 is needed); PostgreSQL 18 (PGDG) with test settings that do not wait for the disk; Redis 7.
- Test database: `lintasan_uji` on `127.0.0.1:5432`, user `postgres`, password `postgres` (test only; never used on a server).
- Processes are not kept between sessions. At the start of a session: `service postgresql start && service redis-server start`.
- Environment variables: `COMPOSER_ALLOW_SUPERUSER=1` (Composer runs as root) and `COMPOSER_MAX_PARALLEL_HTTP=4` (more parallel downloads time out at the session proxy).
- The proxy fails on dist zips from `api.github.com`, so Composer falls back to git clones (a Laravel `vendor/` grows to 8.8 GB). The script fills Composer's dist cache from the same commits first; `vendor/` is then about 80 MB. For `composer create-project` or `composer require` (no lock yet), keep `COMPOSER_MAX_PARALLEL_HTTP=4` and expect the larger `vendor/` once.
- The repository part runs only when `artisan` exists: `.env` from `.env.example`, `composer install`, `php artisan key:generate`, `npm ci && npm run build`. Do not run `composer install` again while `vendor/` exists and `composer.lock` is unchanged.
- shadcn studio Pro and Hugeicons Pro need their licence keys (K418). The skeleton session asks for them as network secrets of the environment (never in git or chat) and then updates the script's `npm ci` step if the private registries need it.
- If a session starts without setup, run the script below once from the folder above the repo.

```bash
#!/bin/bash
# Lintasan (repo milklife): cloud setup for the new stack (K418, agent/SETUP-CLOUD.md).
export DEBIAN_FRONTEND=noninteractive COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_MAX_PARALLEL_HTTP=4

# PHP 8.5 (ondrej PPA) with the extensions Laravel, Octane, PostgreSQL and Redis need.
if ! command -v php8.5 >/dev/null; then
  add-apt-repository -y ppa:ondrej/php >/dev/null 2>&1
  apt-get update -qq >/dev/null 2>&1
  apt-get install -y -qq php8.5-cli php8.5-bcmath php8.5-curl php8.5-gd php8.5-intl php8.5-mbstring \
    php8.5-pgsql php8.5-redis php8.5-sqlite3 php8.5-xml php8.5-zip >/dev/null 2>&1 || true
fi
update-alternatives --set php /usr/bin/php8.5 >/dev/null 2>&1 || true

# Node 26 (NodeSource) at /usr/bin/node; the image's Node 22 stays first in PATH.
if ! /usr/bin/node -v 2>/dev/null | grep -q '^v26'; then
  curl -fsSL https://deb.nodesource.com/setup_26.x | bash - >/dev/null 2>&1
  apt-get install -y -qq nodejs >/dev/null 2>&1 || true
fi

# PostgreSQL 18 (PGDG) for tests, with settings that do not wait for the disk.
if [ ! -d /usr/lib/postgresql/18 ]; then
  install -d /usr/share/postgresql-common/pgdg
  curl -fsSLo /usr/share/postgresql-common/pgdg/apt.postgresql.org.asc https://www.postgresql.org/media/keys/ACCC4CF8.asc
  echo "deb [signed-by=/usr/share/postgresql-common/pgdg/apt.postgresql.org.asc] https://apt.postgresql.org/pub/repos/apt noble-pgdg main" \
    > /etc/apt/sources.list.d/pgdg.list
  apt-get update -qq >/dev/null 2>&1
  apt-get install -y -qq postgresql-18 >/dev/null 2>&1 || true
fi
for v in $(pg_lsclusters -h 2>/dev/null | awk '$1 != 18 {print $1}'); do pg_dropcluster --stop "$v" main >/dev/null 2>&1; done
pg_lsclusters -h | grep -q '^18 ' || pg_createcluster 18 main --port 5432 >/dev/null 2>&1
cat > /etc/postgresql/18/main/conf.d/zz-uji.conf <<CNF
fsync = off
synchronous_commit = off
full_page_writes = off
shared_buffers = $(( $(awk '/MemTotal/ {print $2}' /proc/meminfo) / 4 / 1024 ))MB
max_connections = 300
CNF
service postgresql restart >/dev/null 2>&1 || service postgresql start >/dev/null 2>&1 || true
for i in $(seq 1 30); do pg_isready -q && break; sleep 1; done
su postgres -c "psql -qc \"ALTER USER postgres PASSWORD 'postgres';\"" || true
su postgres -c "psql -tAc \"SELECT 1 FROM pg_database WHERE datname='lintasan_uji'\"" | grep -q 1 \
  || su postgres -c "createdb lintasan_uji" || true

# Redis for cache, session and queue tests.
service redis-server start >/dev/null 2>&1 || true

cd milklife || exit 0
[ -f artisan ] || exit 0   # Old stack still in the repo: nothing to install (K417, K429).
[ -f .env ] || cp .env.example .env

# The proxy fails on dist zips from api.github.com, so Composer falls back to git
# clones (vendor/ 8.8 GB). Fill the dist cache from the same commit, 4 at a time.
cache="$(composer config --global cache-files-dir 2>/dev/null)"
php -r '
foreach (["packages", "packages-dev"] as $k)
    foreach (json_decode(file_get_contents("composer.lock"), true)[$k] as $p)
        if (isset($p["dist"]["url"], $p["source"]["url"]))
            echo $p["name"], " ", $p["source"]["url"], " ", $p["source"]["reference"], " ", sha1($p["dist"]["url"]), "\n";
' | xargs -P 4 -L 1 sh -c '
  zip="$0/$1/$4.zip"; [ -s "$zip" ] && exit 0
  tmp="$(mktemp -d)" && mkdir -p "$(dirname "$zip")" && git init -q "$tmp" \
    && git -C "$tmp" fetch -q --depth 1 "$2" "$3" \
    && git -C "$tmp" archive --format=zip --prefix=pkg/ -o "$zip" FETCH_HEAD
  rm -rf "$tmp"' "$cache"
timeout 900 composer install --no-interaction --no-progress --prefer-dist -q || true
grep -q '^APP_KEY=.\+' .env || php artisan key:generate -q || true
(npm ci --no-audit --no-fund -q && npm run build -s) >/dev/null 2>&1 || true
exit 0
```
