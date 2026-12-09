<?php
require_once 'config.php';
wajib_login();

if (!function_exists('logo_tut_wuri_src')) {
  function logo_tut_wuri_src(): string {
    $candidates = [
      'assets/logo tut wuri handayani.webp',
      'assets/logo tut wuri handayani.png',
      'assets/logo tut wuri handayani.jpg',
      'assets/logo-tut-wuri-handayani.webp',
      'assets/logo-tut-wuri-handayani.png',
      'assets/logo_tut_wuri_handayani.png',
      'assets/logo_tut_wuri_handayani.webp',
      'assets/tutwuri.png',
      'assets/tutwuri.webp',
      'assets/logo.png',
      'assets/logo.webp'
    ];
    foreach ($candidates as $file) {
      if (is_file(__DIR__ . '/' . $file)) {
        return str_replace(' ', '%20', $file);
      }
    }
    // Fallback otomatis ke Wikimedia jika file lokal belum ada di folder assets/
    return 'https://upload.wikimedia.org/wikipedia/commons/9/9c/Logo_Tut_Wuri_Handayani.png';
  }
}

$id = (int)($_GET['id'] ?? 0);
$sData = [
  'jenis'           => 'Surat Masuk',
  'no_agenda'       => '',
  'no_surat'        => '',
  'tgl_surat'       => date('Y-m-d'),
  'tgl_catat'       => date('Y-m-d'),
  'pengirim_tujuan' => '',
  'perihal'         => '',
  'sifat'           => 'Biasa',
  'disposisi_ket'   => '',
  'lokasi_fisik'    => '',
  'nama_file'       => null,
  'nama_asli'       => null,
];

if ($id > 0) {
  $stmt = $pdo->prepare('SELECT * FROM surat WHERE id = ?');
  $stmt->execute([$id]);
  $sData = $stmt->fetch() ?: exit('Data surat tidak ditemukan.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  cek_csrf();

  foreach (['jenis', 'no_agenda', 'no_surat', 'tgl_surat', 'tgl_catat', 'pengirim_tujuan', 'perihal', 'sifat', 'disposisi_ket', 'lokasi_fisik'] as $field) {
    $sData[$field] = trim($_POST[$field] ?? '');
  }

  $nama_file = $sData['nama_file'];
  $nama_asli = $sData['nama_asli'];

  if (!in_array($sData['jenis'], ['Surat Masuk', 'Surat Keluar'], true) || !$sData['no_agenda'] || !$sData['no_surat'] || !$sData['pengirim_tujuan'] || !$sData['perihal']) {
    $error = 'Jenis surat, nomor agenda, nomor surat, pengirim/tujuan, dan perihal wajib diisi.';
  }

  // Upload File Scan Surat ke folder uploads/
  if (!$error && !empty($_FILES['berkas']['name'])) {
    $f   = $_FILES['berkas'];
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if ($f['error'] !== UPLOAD_ERR_OK) {
      $error = 'Unggah file gagal. Silakan coba lagi.';
    } elseif (!in_array($ext, EKSTENSI, true)) {
      $error = 'Format file tidak didukung. Gunakan: ' . implode(', ', EKSTENSI) . '.';
    } elseif ($f['size'] > MAX_UKURAN) {
      $error = 'Ukuran file melebihi batas maksimal ' . ukuran(MAX_UKURAN) . '.';
    } else {
      $baru = 'surat_' . bin2hex(random_bytes(10)) . '.' . $ext;
      if (move_uploaded_file($f['tmp_name'], __DIR__ . '/uploads/' . $baru)) {
        if ($nama_file) @unlink(__DIR__ . '/uploads/' . basename($nama_file));
        $nama_file = $baru;
        $nama_asli = $f['name'];
      } else {
        $error = 'File gagal disimpan ke folder uploads.';
      }
    }
  }

  if (!$error) {
    $params = [
      $sData['jenis'],
      $sData['no_agenda'],
      $sData['no_surat'],
      $sData['tgl_surat'],
      $sData['tgl_catat'],
      $sData['pengirim_tujuan'],
      $sData['perihal'],
      $sData['sifat'],
      $sData['disposisi_ket'],
      $sData['lokasi_fisik'],
      $nama_file,
      $nama_asli
    ];

    if ($id > 0) {
      $sql = 'UPDATE surat SET jenis=?, no_agenda=?, no_surat=?, tgl_surat=?, tgl_catat=?, pengirim_tujuan=?, perihal=?, sifat=?, disposisi_ket=?, lokasi_fisik=?, nama_file=?, nama_asli=? WHERE id=?';
      $pdo->prepare($sql)->execute([...$params, $id]);
    } else {
      $sql = 'INSERT INTO surat (jenis, no_agenda, no_surat, tgl_surat, tgl_catat, pengirim_tujuan, perihal, sifat, disposisi_ket, lokasi_fisik, nama_file, nama_asli) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)';
      $pdo->prepare($sql)->execute($params);
    }

    header('Location: surat.php');
    exit;
  }
}

$tutWuriSrc = logo_tut_wuri_src();
head($id ? 'Ubah Agenda Surat' : 'Catat Surat Baru');
?>

<style>
  html, body {
    overflow-x: hidden;
    background: transparent !important;
  }
  main, .container, .wrapper {
    background: transparent !important;
  }

  .bg-disdik-backdrop {
    position: fixed;
    inset: 0;
    pointer-events: none;
    z-index: 0;
    background: linear-gradient(155deg, #d1fae5 0%, #f1f6f3 50%, #fef3c7 100%);
  }

  /* Gambar Watermark Tut Wuri Handayani di Latar Belakang */
  .bg-tutwuri-watermark {
    position: fixed;
    inset: 0;
    z-index: 1;
    pointer-events: none;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
  }
  .bg-tutwuri-watermark img {
    width: min(72vw, 540px);
    height: auto;
    opacity: 0.14;
    filter: drop-shadow(0 12px 28px rgba(6, 78, 59, 0.16));
    user-select: none;
    -webkit-user-drag: none;
    animation: tutWuriPulse 14s ease-in-out infinite;
  }
  @keyframes tutWuriPulse {
    0%, 100% { transform: scale(1); opacity: 0.14; }
    50% { transform: scale(1.03); opacity: 0.18; }
  }

  .green-orbs-container {
    position: fixed;
    inset: 0;
    pointer-events: none;
    z-index: 2;
    overflow: hidden;
  }
  .green-orb {
    position: absolute;
    bottom: -80px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(16, 185, 129, 0.55) 0%, rgba(5, 150, 105, 0.22) 60%, transparent 82%);
    animation: orbFloatUp linear infinite;
  }
  @keyframes orbFloatUp {
    0% { transform: translateY(0) scale(0.6); opacity: 0; }
    20% { opacity: 0.7; }
    80% { opacity: 0.7; }
    100% { transform: translateY(-110vh) scale(1.2); opacity: 0; }
  }

  body > header {
    position: relative;
    z-index: 5;
  }

  form.panel {
    position: relative;
    z-index: 5;
    max-width: 720px;
    margin: 24px auto 40px;
    background: rgba(255, 255, 255, 0.84);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    padding: 28px;
    border-radius: 18px;
    border: 1px solid rgba(226, 232, 240, 0.9);
    box-shadow: 0 12px 32px rgba(6, 95, 70, 0.1);
  }

  .form-kop {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 18px;
    padding-bottom: 14px;
    border-bottom: 1px solid #e2e8f0;
  }
  .form-kop img {
    width: 48px;
    height: 48px;
    object-fit: contain;
    flex-shrink: 0;
  }
  .form-kop h1 {
    margin: 0;
    font-size: 1.35rem;
    color: #064e3b;
  }
  .form-kop p {
    margin: 2px 0 0;
    font-size: 0.84rem;
    color: #475569;
  }

  .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }

  @media (prefers-reduced-motion: reduce) {
    .bg-tutwuri-watermark img { animation: none; }
  }
  @media (max-width: 600px) { .grid-2 { grid-template-columns: 1fr; } }
</style>

<div class="bg-disdik-backdrop" aria-hidden="true"></div>
<div class="bg-tutwuri-watermark" aria-hidden="true">
  <img src="<?= htmlspecialchars($tutWuriSrc, ENT_QUOTES, 'UTF-8') ?>" alt="">
</div>
<div class="green-orbs-container" id="greenOrbsContainer" aria-hidden="true"></div>

<form method="post" enctype="multipart/form-data" class="panel">
  <div class="form-kop">
    <img src="<?= htmlspecialchars($tutWuriSrc, ENT_QUOTES, 'UTF-8') ?>" alt="Logo Tut Wuri Handayani">
    <div>
      <h1><?= $id ? 'Ubah Data Surat' : 'Catat Surat Masuk / Keluar' ?></h1>
      <p>Dinas Pendidikan, Kepemudaan dan Olahraga Kabupaten Sumba Timur</p>
    </div>
  </div>

  <?php if ($error): ?><p class="galat"><?= e($error) ?></p><?php endif; ?>
  <input type="hidden" name="csrf" value="<?= csrf() ?>">

  <div class="grid-2">
    <label>Jenis Surat
      <select name="jenis" required>
        <option value="Surat Masuk" <?= $sData['jenis'] === 'Surat Masuk' ? 'selected' : '' ?>>Surat Masuk</option>
        <option value="Surat Keluar" <?= $sData['jenis'] === 'Surat Keluar' ? 'selected' : '' ?>>Surat Keluar</option>
      </select>
    </label>
    <label>Sifat Surat
      <select name="sifat">
        <?php foreach (['Biasa', 'Penting', 'Segera', 'Rahasia'] as $sf): ?>
          <option value="<?= $sf ?>" <?= $sData['sifat'] === $sf ? 'selected' : '' ?>><?= $sf ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>

  <div class="grid-2">
    <label>Nomor Agenda
      <input name="no_agenda" value="<?= e($sData['no_agenda']) ?>" placeholder="Contoh: 001/SM/2026" required>
    </label>
    <label>Nomor Surat Resmi
      <input name="no_surat" value="<?= e($sData['no_surat']) ?>" placeholder="Contoh: 421.2/108/DISDIK/2026" required>
    </label>
  </div>

  <div class="grid-2">
    <label>Tanggal Tertulis di Surat
      <input type="date" name="tgl_surat" value="<?= e($sData['tgl_surat']) ?>" required>
    </label>
    <label>Tanggal Diterima / Dikirim
      <input type="date" name="tgl_catat" value="<?= e($sData['tgl_catat']) ?>" required>
    </label>
  </div>

  <label>Pengirim (Surat Masuk) / Tujuan (Surat Keluar)
    <input name="pengirim_tujuan" value="<?= e($sData['pengirim_tujuan']) ?>" placeholder="Contoh: Bupati Sumba Timur / Kepala SMPN 1 Waingapu" required>
  </label>

  <label>Perihal / Isi Ringkas Surat
    <input name="perihal" value="<?= e($sData['perihal']) ?>" placeholder="Contoh: Undangan Rapat Koordinasi Pendidikan" required>
  </label>

  <label>Lokasi Penyimpanan Fisik
    <input name="lokasi_fisik" value="<?= e($sData['lokasi_fisik']) ?>" placeholder="Contoh: Ordner Surat Masuk 2026, Lemari A Rak 2">
  </label>

  <label>Disposisi / Keterangan Tambahan
    <textarea name="disposisi_ket" rows="3" placeholder="Catatan disposisi Kepala Dinas atau keterangan lainnya..."><?= e($sData['disposisi_ket']) ?></textarea>
  </label>

  <label>Scan / File Digital Surat (maks. <?= ukuran(MAX_UKURAN) ?>)
    <input type="file" name="berkas">
    <?php if ($sData['nama_asli']): ?>
      <small>File terlampir saat ini: <strong><?= e($sData['nama_asli']) ?></strong>. Pilih file baru jika ingin menggantinya.</small>
    <?php endif; ?>
  </label>

  <div style="display:flex; gap:12px; align-items:center; margin-top:6px;">
    <button type="submit" class="btn">Simpan Agenda Surat</button>
    <a href="surat.php" style="color:#475569; text-decoration:none; font-weight:600;">Batal</a>
  </div>
</form>

<script>
  const orbsContainer = document.getElementById('greenOrbsContainer');
  if (orbsContainer && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    for (let i = 0; i < 16; i++) {
      const orb = document.createElement('div');
      orb.classList.add('green-orb');
      const size = Math.random() * 40 + 16;
      orb.style.width = `${size}px`;
      orb.style.height = `${size}px`;
      orb.style.left = `${Math.random() * 96}%`;
      orb.style.animationDuration = `${Math.random() * 9 + 7}s`;
      orb.style.animationDelay = `${(Math.random() * 5).toFixed(1)}s`;
      orbsContainer.appendChild(orb);
    }
  }
</script>

<?php foot(); ?>