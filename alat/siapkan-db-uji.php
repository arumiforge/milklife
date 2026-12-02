<?php

/**
 * Membuat basis data uji untuk uji paralel: `<database.tests.database>_1`
 * sampai `_<n>` (K213), n = jumlah inti CPU bila tidak disebut. Sambungan
 * dibaca dari `database.tests.*` di `.env`.
 *
 *     php alat/siapkan-db-uji.php [n]
 */
$jumlah = max(1, (int) ($argv[1] ?? trim((string) shell_exec('nproc 2>/dev/null')) ?: 1));
$env    = [];

foreach (is_file(__DIR__ . '/../.env') ? file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES) : [] as $baris) {
    if (preg_match('/^\s*database\.tests\.(\w+)\s*=\s*(.*?)\s*$/', $baris, $m) === 1) {
        $env[$m[1]] = trim($m[2], "'\"");
    }
}

$nama = $env['database'] ?? 'milklife_uji';
$db   = new mysqli($env['hostname'] ?? '127.0.0.1', $env['username'] ?? 'root', $env['password'] ?? '', '', (int) ($env['port'] ?? 3306));

for ($i = 1; $i <= $jumlah; $i++) {
    $db->query("CREATE DATABASE IF NOT EXISTS `{$nama}_{$i}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
}

echo "{$jumlah} basis data uji siap ({$nama}_1 sampai {$nama}_{$jumlah}).\n";
