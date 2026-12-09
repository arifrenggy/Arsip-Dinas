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
echo "[seed] berkas contoh: $baru baru, $ada sudah ada" . PHP_EOL;
