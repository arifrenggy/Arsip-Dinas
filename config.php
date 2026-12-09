<?php
// ====== PENGATURAN — otomatis mengikuti environment (Railway) ======
// Di server lokal (XAMPP/Laragon) nilai default di bawah ini yang dipakai.
define('DB_HOST', getenv('MYSQLHOST') ?: 'localhost');
define('DB_PORT', getenv('MYSQLPORT') ?: '3306');
define('DB_NAME', getenv('ARSIP_DB') ?: 'arsip_dinas');
define('DB_USER', getenv('MYSQLUSER') ?: 'root');
define('DB_PASS', getenv('MYSQLPASSWORD') ?: '');
const MAX_UKURAN = 10 * 1024 * 1024;          // 10 MB
const EKSTENSI = ['pdf','doc','docx','xls','xlsx','jpg','jpeg','png'];
const KATEGORI = ['Surat Masuk','Surat Keluar','SK / Keputusan','Laporan','Keuangan','Kepegawaian','Lainnya'];
// =======================================================

session_start();
$pdo = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
// MySQL 8 memakai mode ketat yang menolak tanggal kosong bawaan data lama.
$pdo->exec("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function wajib_login() { if (empty($_SESSION['uid'])) { header('Location: login.php'); exit; } }
function csrf() { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function cek_csrf() { if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(400); exit('Sesi tidak valid. Muat ulang halaman.'); } }
function ukuran($b) { return $b >= 1048576 ? round($b/1048576,1).' MB' : round($b/1024).' KB'; }

// ====== PENYIMPANAN BERKAS ======
// Berkas disimpan di tabel file_isi supaya tetap ada walau container
// di-deploy ulang (Railway hanya mengizinkan 3 volume per project).
function simpan_isi(string $nama, string $tmp): bool {
  global $pdo;
  $isi = @file_get_contents($tmp);
  if ($isi === false) return false;
  $s = $pdo->prepare('INSERT INTO file_isi (nama_file, isi, ukuran) VALUES (?,?,?) ON DUPLICATE KEY UPDATE isi=VALUES(isi), ukuran=VALUES(ukuran)');
  return $s->execute([$nama, $isi, strlen($isi)]);
}
function ambil_isi(string $nama): ?array {
  global $pdo;
  if ($nama === '') return null;
  $s = $pdo->prepare('SELECT isi, ukuran FROM file_isi WHERE nama_file=?');
  $s->execute([$nama]);
  $r = $s->fetch();
  return $r ?: null;
}
function hapus_isi(string $nama): void {
  global $pdo;
  if ($nama === '') return;
  $pdo->prepare('DELETE FROM file_isi WHERE nama_file=?')->execute([$nama]);
}
function head($judul) { ?>
<!doctype html><html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($judul) ?> · Arsip Dinas</title><link rel="stylesheet" href="style.css"></head><body>
<header class="bar">
  <a class="brand" href="index.php" style="line-height: 1.3;">
    <strong>DINAS PENDIDIKAN, KEPEMUDAAN DAN OLAHRAGA</strong><br>
    <small style="font-weight: normal; opacity: 0.9;">Kabupaten Sumba Timur</small>
  </a>
  <?php if (!empty($_SESSION['uid'])): ?>
    <nav><span><?= e($_SESSION['nama']) ?></span><a href="logout.php">Keluar</a></nav>
  <?php endif; ?>
</header>
<main><?php }
function foot() { echo '</main></body></html>'; }
