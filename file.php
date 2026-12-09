<?php
require 'config.php'; wajib_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {   // hapus berkas
  cek_csrf(); $id = (int)$_POST['hapus'];
  $s = $pdo->prepare('SELECT nama_file FROM berkas WHERE id=?'); $s->execute([$id]);
  if ($f = $s->fetchColumn()) @unlink(__DIR__.'/uploads/'.$f);
  $pdo->prepare('DELETE FROM berkas WHERE id=?')->execute([$id]);
  header('Location: index.php'); exit;
}

$s = $pdo->prepare('SELECT nama_file,nama_asli FROM berkas WHERE id=?'); $s->execute([(int)($_GET['id'] ?? 0)]);   // unduh
$r = $s->fetch(); $path = $r ? __DIR__.'/uploads/'.basename($r['nama_file']) : '';
if (!$r || !is_file($path)) { http_response_code(404); exit('File tidak ditemukan.'); }
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="'.str_replace('"','',$r['nama_asli']).'"');
header('Content-Length: '.filesize($path));
readfile($path);
