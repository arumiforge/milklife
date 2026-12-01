# Setup Sesi Cloud

Kontainer sesi agen di cloud selalu baru, jadi pustaka dan MySQL dipasang sekali di awal setiap sesi oleh **Setup script** di setelan lingkungan cloud, bukan oleh agen di tengah kerja (K62).

- Setelah persiapan, agen langsung menjalankan `composer uji`. `composer install` tidak dijalankan lagi selama `vendor/` ada dan `composer.lock` tidak berubah.
- Bila MySQL mati di awal sesi, cukup `service mysql start`.
- Composer berjalan sebagai root, jadi variabel lingkungan `COMPOSER_ALLOW_SUPERUSER=1` diisi di setelan lingkungan (Environment variables). Tanpa itu `composer uji` menolak jalan.
- Bila sesi mulai tanpa persiapan, jalankan isi skrip di bawah ini sekali dari folder di atas repo.

Isi Setup script lingkungan cloud **MILKLIFE** (sama persis dengan yang tersimpan di setelan lingkungan sejak 1 Desember 2026, K193). Skrip berjalan sekali sebagai root dari folder di atas repo, lalu hasilnya disimpan untuk sesi berikutnya. Proses tidak ikut disimpan, jadi MySQL dinyalakan lagi per sesi dengan `service mysql start`.

```bash
#!/bin/bash
# MilkLife: Setup script lingkungan cloud (agent/SETUP-CLOUD.md, K62).
export DEBIAN_FRONTEND=noninteractive COMPOSER_ALLOW_SUPERUSER=1

# MySQL 8 untuk uji (server memakai MySQL 8.4; MariaDB tidak dipakai).
if ! dpkg -s mysql-server >/dev/null 2>&1; then
  (apt-get update -qq && apt-get install -y -qq mysql-server) >/dev/null 2>&1 || true
fi
mkdir -p /var/run/mysqld && chown mysql:mysql /var/run/mysqld
service mysql start >/dev/null 2>&1 || true
for i in $(seq 1 30); do mysqladmin ping --silent 2>/dev/null && break; sleep 1; done
mysql -u root <<'SQL' || true
ALTER USER 'root'@'localhost' IDENTIFIED WITH caching_sha2_password BY '';
CREATE USER IF NOT EXISTS 'root'@'127.0.0.1' IDENTIFIED WITH caching_sha2_password BY '';
GRANT ALL PRIVILEGES ON *.* TO 'root'@'127.0.0.1' WITH GRANT OPTION;
CREATE DATABASE IF NOT EXISTS milklife_uji CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
SQL

cd milklife || exit 0
[ -f .env ] || cp .env.example .env

# Proxy sesi menolak zip dist dari api.github.com (403), lalu Composer
# jatuh ke clone git penuh (vendor/ 7,5 GB). Cache dist diisi dari commit
# yang sama lewat git fetch dangkal, dengan nama yang dicari Composer.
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
# PHP kontainer cloud 8.3, composer.json meminta 8.5.13 (K182).
timeout 600 composer install --no-interaction --no-progress --prefer-dist --ignore-platform-req=php -q || true
exit 0
```

Basis data dan sandi di atas hanya untuk uji sekali pakai di kontainer, bukan rahasia.

Proxy sesi menolak zip dist dari `api.github.com` (403) untuk **semua** paket, bukan hanya `phpstan/phpstan` (F7-31). Tanpa cache, Composer jatuh ke clone git penuh dan `vendor/` membengkak sampai 7,5 GB dalam 6 menit. Skrip di atas mengambil commit yang sama dari URL source dengan `git fetch --depth 1`, lalu menaruhnya di cache Composer dengan nama yang dicari Composer (sha1 URL dist), sehingga `composer install` selesai sekitar 20 detik dengan `vendor/` 227 MB. Bila `composer.lock` berubah, langkah itu otomatis mengikuti `reference` baru. Di CI GitHub langkah ini tidak perlu.

Sebelum 1 Desember 2026 lingkungan MILKLIFE keliru memakai Setup script proyek GELITA (`cd gelita || exit 0`, MariaDB), sehingga `vendor/`, `.env`, `milklife_uji`, dan `COMPOSER_ALLOW_SUPERUSER` tidak pernah disiapkan. Bila sesi lama masih berisi MariaDB, `service mysql start` gagal karena folder data dan `/etc/mysql/my.cnf` milik MariaDB; bereskan sekali dengan:

```bash
apt-get purge -y 'mariadb-*' && rm -rf /var/lib/mysql /etc/mysql/FROZEN
apt-get install -y --reinstall mysql-server-8.0
```

lalu jalankan lagi isi Setup script di atas dari folder di atas repo.

## Uji di PHP 8.5 dan MySQL 8.4 (K182)

Sejak K182 server memakai PHP 8.5.13 dan MySQL 8.4, sedangkan kontainer cloud bawaan memakai PHP 8.3. Pustaka dipasang dengan `--ignore-platform-req=php` (skrip di atas), jadi `composer uji` tetap jalan di PHP 8.3 untuk kerja harian. Sebelum PR yang menyentuh `docker/`, `composer.json`, atau sintaks PHP baru, jalankan uji di image yang sama dengan server. Docker sudah terpasang di kontainer cloud; daemonnya dinyalakan sendiri:

```bash
(dockerd > /tmp/dockerd.log 2>&1 &); sleep 5

# Hanya di kontainer cloud: image dasar dibuat memercayai proxy sesi dan
# apt memakai https, karena build Docker tidak mewarisi pengaturan proxy.
mkdir -p /tmp/dasar-uji && cp /root/.ccr/ca-bundle.crt /tmp/dasar-uji/ca.crt
cat > /tmp/dasar-uji/Dockerfile <<'DOK'
FROM dunglas/frankenphp:1.14.0-php8.5.13-bookworm
COPY ca.crt /usr/local/share/ca-certificates/proxy-sesi.crt
RUN cat /usr/local/share/ca-certificates/proxy-sesi.crt >> /etc/ssl/certs/ca-certificates.crt \
 && sed -i 's#http://deb.debian.org#https://deb.debian.org#g' /etc/apt/sources.list.d/debian.sources
DOK
docker pull dunglas/frankenphp:1.14.0-php8.5.13-bookworm
docker build -t dunglas/frankenphp:1.14.0-php8.5.13-bookworm /tmp/dasar-uji

# Tahap "dasar" image aplikasi: PHP 8.5.13, ekstensi, klien MySQL 8.4.
docker build --network host --build-arg HTTPS_PROXY=$HTTPS_PROXY --target dasar \
  -f docker/Dockerfile -t milklife-dasar:uji .

# MySQL 8.4 untuk uji, root tanpa sandi sesuai .env.example.
docker run -d --name mysql-uji -e MYSQL_ALLOW_EMPTY_PASSWORD=yes -e MYSQL_DATABASE=milklife_uji \
  mysql:8.4.13 --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci

# Semua uji, memakai vendor/ dari kontainer cloud (sekitar 50 menit).
docker run --rm --network container:mysql-uji -v "$PWD":/app -w /app --entrypoint sh \
  milklife-dasar:uji -c 'php -d memory_limit=-1 vendor/bin/phpunit'
```

Tahap Composer di `docker/Dockerfile` (dist dari `api.github.com`) gagal di kontainer cloud karena proxy sesi; job CI "Image Docker" membangun image lengkapnya. Batas tarik Docker Hub tanpa akun juga bisa habis (galat 429); tunggu sebentar lalu ulangi.
