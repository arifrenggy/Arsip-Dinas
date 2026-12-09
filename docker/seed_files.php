<?php
// Menyiapkan tabel file_isi dan mengimpor berkas contoh dari folder uploads/
// ke database. Aman dijalankan berulang kali.
$host = getenv('MYSQLHOST') ?: 'localhost';
$port = getenv('MYSQLPORT') ?: '3306';
$name = getenv('ARSIP_DB') ?: 'arsip_dinas';
$user = getenv('MYSQLUSER') ?: 'root';
$pass = getenv('MYSQLPASSWORD') ?: '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (Throwable $e) {
    fwrite(STDERR, '[seed] gagal terhubung ke database: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$pdo->exec("CREATE TABLE IF NOT EXISTS file_isi (
  nama_file VARCHAR(100) NOT NULL,
  isi LONGBLOB NOT NULL,
  ukuran INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (nama_file)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$dir = __DIR__ . '/../uploads';
$baru = 0;
$ada = 0;
foreach (glob($dir . '/*') ?: [] as $path) {
    if (!is_file($path)) continue;
    $nama = basename($path);
    if ($nama === '' || $nama[0] === '.') continue;
    $cek = $pdo->prepare('SELECT 1 FROM file_isi WHERE nama_file = ?');
    $cek->execute([$nama]);
    if ($cek->fetchColumn()) { $ada++; continue; }
    $isi = file_get_contents($path);
    $pdo->prepare('INSERT INTO file_isi (nama_file, isi, ukuran) VALUES (?,?,?)')
        ->execute([$nama, $isi, strlen($isi)]);
    $baru++;
}
// Rapikan tanggal kosong (0000-00-00) yang muncul saat impor dump lama,
// supaya tidak memicu error pada MySQL 8 mode ketat.
$pdo->exec("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");
$cols = $pdo->query("SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND DATA_TYPE IN ('date','datetime','timestamp')")->fetchAll(PDO::FETCH_ASSOC);
$rapi = 0;
foreach ($cols as $c) {
    $t = $c['TABLE_NAME'];
    $k = $c['COLUMN_NAME'];
    if ($t === 'file_isi') continue;
    try {
        $rapi += $pdo->exec("UPDATE `$t` SET `$k` = NULL WHERE CAST(`$k` AS CHAR) LIKE '0000-00-00%'");
    } catch (Throwable $e) {
        // kolom NOT NULL atau bukan tanggal valid: lewati
    }
}
if ($rapi > 0) {
    echo "[seed] $rapi tanggal kosong dirapikan menjadi NULL" . PHP_EOL;
}

// Dump awal memuat hash kata sandi admin yang disamarkan ("..."), sehingga
// login selalu gagal. Perbaiki hanya bila hash memang tidak valid.
$u = $pdo->query("SELECT id, password_hash FROM users WHERE username = 'admin' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if ($u && (strlen((string) $u['password_hash']) < 50 || strpos((string) $u['password_hash'], '...') !== false)) {
    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
        ->execute([password_hash('admin123', PASSWORD_DEFAULT), $u['id']]);
    echo "[seed] kata sandi admin dipulihkan (hash awal tidak valid)" . PHP_EOL;
}

echo "[seed] berkas contoh: $baru baru, $ada sudah ada" . PHP_EOL;
