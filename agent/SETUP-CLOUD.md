# Cloud session setup

Cloud agent containers start fresh, so libraries and MySQL are installed by the **Setup script** in the cloud environment settings, not by agents mid-task (K62). The script also tunes the machine for tests (K213, K214).

- After setup, run tests right away: affected tests with `vendor/bin/phpunit --filter …`, the full suite with `composer uji:cepat` (one process per CPU core). Do not run `composer install` again while `vendor/` exists and `composer.lock` is unchanged.
- If MySQL is down at the start of a session: `service mysql start` (the tuning file stays in place).
- Composer runs as root, so `COMPOSER_ALLOW_SUPERUSER=1` is set in the environment variables. Without it `composer uji` refuses to run.
- `tw.css` and the Lucide sprite are not in git (K211). After checkout, rebase, or a new worktree: `npm ci && npm run bangun`.
- Worktrees: copy `vendor/` (never symlink it), link or install `node_modules/`, copy `.env`, and point `database.tests.database` at your own database.
- If a session starts without setup, run the script below once from the folder above the repo.

Setup script of the **MILKLIFE** cloud environment (identical to the one saved in the environment settings since 2 December 2026, K193, K214). It runs once as root from the folder above the repo, and its result is kept for later sessions. Processes are not kept, so MySQL is started again per session with `service mysql start`.

```bash
#!/bin/bash
# MilkLife: cloud environment setup script (agent/SETUP-CLOUD.md, K62, K214).
export DEBIAN_FRONTEND=noninteractive COMPOSER_ALLOW_SUPERUSER=1

# MySQL 8 for tests (the server uses MySQL 8.4; MariaDB is not used).
if ! dpkg -s mysql-server >/dev/null 2>&1; then
  (apt-get update -qq && apt-get install -y -qq mysql-server) >/dev/null 2>&1 || true
fi
# Use the machine fully (K214): InnoDB cache = 25% of RAM, and test-only
# settings that do not wait for the disk (K213). The file persists, so every
# later `service mysql start` picks it up.
cat > /etc/mysql/mysql.conf.d/zz-milklife-uji.cnf <<CNF
[mysqld]
innodb_buffer_pool_size = $(( $(awk '/MemTotal/ {print $2}' /proc/meminfo) / 4 / 1024 ))M
innodb_flush_log_at_trx_commit = 0
sync_binlog = 0
skip-log-bin
max_connections = 300
CNF
mkdir -p /var/run/mysqld && chown mysql:mysql /var/run/mysqld
service mysql restart >/dev/null 2>&1 || service mysql start >/dev/null 2>&1 || true
for i in $(seq 1 30); do mysqladmin ping --silent 2>/dev/null && break; sleep 1; done
mysql -u root <<'SQL' || true
ALTER USER 'root'@'localhost' IDENTIFIED WITH caching_sha2_password BY '';
CREATE USER IF NOT EXISTS 'root'@'127.0.0.1' IDENTIFIED WITH caching_sha2_password BY '';
GRANT ALL PRIVILEGES ON *.* TO 'root'@'127.0.0.1' WITH GRANT OPTION;
CREATE DATABASE IF NOT EXISTS milklife_uji CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
SQL

cd milklife || exit 0
[ -f .env ] || cp .env.example .env

# The session proxy refuses dist zips from api.github.com (403), so Composer
# falls back to full git clones (vendor/ 7.5 GB). Fill the dist cache from the
# same commit with a shallow git fetch, under the name Composer looks for.
cache="$(composer config --global cache-files-dir 2>/dev/null)"
php -r '
foreach (["packages", "packages-dev"] as $k)
    foreach (json_decode(file_get_contents("composer.lock"), true)[$k] as $p)
        if (isset($p["dist"]["url"], $p["source"]["url"]))
            echo $p["name"], " ", $p["source"]["url"], " ", $p["source"]["reference"], " ", sha1($p["dist"]["url"]), "\n";
' | {
  while read -r name url ref key; do
    zip="$cache/$name/$key.zip"
    [ -s "$zip" ] && continue
    (
      tmp="$(mktemp -d)" && mkdir -p "$(dirname "$zip")" && git init -q "$tmp" \
        && git -C "$tmp" fetch -q --depth 1 "$url" "$ref" \
        && git -C "$tmp" archive --format=zip --prefix=pkg/ -o "$zip" FETCH_HEAD
      rm -rf "$tmp"
    ) &
  done
  wait
}
# Cloud container PHP is 8.3, composer.json asks for 8.5.13 (K182).
timeout 600 composer install --no-interaction --no-progress --prefer-dist --ignore-platform-req=php -q || true

# CSS and the Lucide sprite are not in git (K211); build them once.
(npm ci --no-audit --no-fund -q && npm run bangun -s) >/dev/null 2>&1 || true
# One test database per CPU core for `composer uji:cepat` (K213).
php alat/siapkan-db-uji.php >/dev/null 2>&1 || true
exit 0
```

The database and password above are only for throwaway tests in the container, not secrets.

The session proxy refuses dist zips from `api.github.com` (403) for **every** package, not only `phpstan/phpstan` (F7-31). Without a cache, Composer falls back to full git clones and `vendor/` grows to 7.5 GB in 6 minutes. The script fetches the same commit from the source URL with `git fetch --depth 1` and stores it in Composer's cache under the name Composer looks for (sha1 of the dist URL), so `composer install` finishes in about 20 seconds with a 227 MB `vendor/`. When `composer.lock` changes, this follows the new `reference` automatically. CI on GitHub does not need it.

Before 1 December 2026 the MILKLIFE environment wrongly used the GELITA setup script (`cd gelita || exit 0`, MariaDB). If an old session still has MariaDB, `service mysql start` fails because the data folder and `/etc/mysql/my.cnf` belong to MariaDB; fix it once with:

```bash
apt-get purge -y 'mariadb-*' && rm -rf /var/lib/mysql /etc/mysql/FROZEN
apt-get install -y --reinstall mysql-server-8.0
```

then run the setup script above again from the folder above the repo.

## Tests on PHP 8.5 and MySQL 8.4 (K182)

The server uses PHP 8.5.13 and MySQL 8.4, while the cloud container uses PHP 8.3. Libraries are installed with `--ignore-platform-req=php` (script above), so tests still run on PHP 8.3 for daily work; CI runs PHP 8.5 and MySQL 8.4 on every PR. Before a PR that touches `docker/`, `composer.json`, or new PHP syntax, you can run the tests in the same image as the server. Docker is installed in the cloud container; start its daemon yourself:

```bash
(dockerd > /tmp/dockerd.log 2>&1 &); sleep 5

# Cloud container only: make the base image trust the session proxy and use
# https for apt, because Docker builds do not inherit the proxy settings.
mkdir -p /tmp/dasar-uji && cp /root/.ccr/ca-bundle.crt /tmp/dasar-uji/ca.crt
cat > /tmp/dasar-uji/Dockerfile <<'DOK'
FROM dunglas/frankenphp:1.14.0-php8.5.13-bookworm
COPY ca.crt /usr/local/share/ca-certificates/proxy-sesi.crt
RUN cat /usr/local/share/ca-certificates/proxy-sesi.crt >> /etc/ssl/certs/ca-certificates.crt \
 && sed -i 's#http://deb.debian.org#https://deb.debian.org#g' /etc/apt/sources.list.d/debian.sources
DOK
docker pull dunglas/frankenphp:1.14.0-php8.5.13-bookworm
docker build -t dunglas/frankenphp:1.14.0-php8.5.13-bookworm /tmp/dasar-uji

# "dasar" stage of the app image: PHP 8.5.13, extensions, MySQL 8.4 client.
docker build --network host --build-arg HTTPS_PROXY=$HTTPS_PROXY --target dasar \
  -f docker/Dockerfile -t milklife-dasar:uji .

# MySQL 8.4 for tests, root without password as in .env.example.
docker run -d --name mysql-uji -e MYSQL_ALLOW_EMPTY_PASSWORD=yes -e MYSQL_DATABASE=milklife_uji \
  mysql:8.4.13 --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci

# All tests, using vendor/ from the cloud container.
docker run --rm --network container:mysql-uji -v "$PWD":/app -w /app --entrypoint sh \
  milklife-dasar:uji -c 'php -d memory_limit=-1 vendor/bin/phpunit'
```

The Composer stage of `docker/Dockerfile` (dists from `api.github.com`) fails in the cloud container because of the session proxy; the CI job "Image Docker" builds the full image. Anonymous Docker Hub pulls can also hit the rate limit (error 429); wait a moment and retry.
