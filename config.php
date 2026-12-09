<?php
// ====== PENGATURAN — sesuaikan dengan server Anda ======
const DB_HOST = 'localhost';
const DB_NAME = 'arsip_dinas';
const DB_USER = 'root';
const DB_PASS = '';
const MAX_UKURAN = 10 * 1024 * 1024;          // 10 MB
const EKSTENSI = ['pdf','doc','docx','xls','xlsx','jpg','jpeg','png'];
const KATEGORI = ['Surat Masuk','Surat Keluar','SK / Keputusan','Laporan','Keuangan','Kepegawaian','Lainnya'];
// =======================================================

session_start();
$pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function wajib_login() { if (empty($_SESSION['uid'])) { header('Location: login.php'); exit; } }
function csrf() { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function cek_csrf() { if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(400); exit('Sesi tidak valid. Muat ulang halaman.'); } }
function ukuran($b) { return $b >= 1048576 ? round($b/1048576,1).' MB' : round($b/1024).' KB'; }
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
