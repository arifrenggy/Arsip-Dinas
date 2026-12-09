<?php
require_once 'config.php';
wajib_login();

if (!function_exists('pastikan_kolom_berkas')) {
  function pastikan_kolom_berkas(PDO $pdo): void {
    $kolomAda = $pdo->query('SHOW COLUMNS FROM berkas')->fetchAll(PDO::FETCH_COLUMN);
    $alter = [];
    if (!in_array('surat_dari', $kolomAda, true))        $alter[] = "ADD COLUMN surat_dari VARCHAR(255) NULL AFTER id";
    if (!in_array('nomor_surat', $kolomAda, true))       $alter[] = "ADD COLUMN nomor_surat VARCHAR(120) NULL AFTER surat_dari";
    if (!in_array('tanggal_surat', $kolomAda, true))     $alter[] = "ADD COLUMN tanggal_surat DATE NULL AFTER nomor_surat";
    if (!in_array('hal', $kolomAda, true))               $alter[] = "ADD COLUMN hal TEXT NULL AFTER tanggal_surat";
    if (!in_array('diterima_tanggal', $kolomAda, true))  $alter[] = "ADD COLUMN diterima_tanggal DATE NULL AFTER hal";
    if (!in_array('nomor_agenda', $kolomAda, true))      $alter[] = "ADD COLUMN nomor_agenda VARCHAR(120) NULL AFTER diterima_tanggal";
    if (!in_array('sifat', $kolomAda, true))             $alter[] = "ADD COLUMN sifat VARCHAR(50) NULL AFTER nomor_agenda";
    if (!in_array('diteruskan_kepada', $kolomAda, true)) $alter[] = "ADD COLUMN diteruskan_kepada VARCHAR(150) NULL AFTER sifat";
    if ($alter) {
      $pdo->exec('ALTER TABLE berkas ' . implode(', ', $alter));
    }
  }
}
pastikan_kolom_berkas($pdo);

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
    return 'https://upload.wikimedia.org/wikipedia/commons/9/9c/Logo_Tut_Wuri_Handayani.png';
  }
}

$opsi_sifat = ['Sangat Segera', 'Segera', 'Rahasia'];
$opsi_diteruskan = [
  'Sekretaris',
  'Kabid Pembinaan SMP',
  'Kabid Pembinaan SD',
  'Kabid Pembinaan PAUD dan PNF',
  'Kabid Pembinaan GTK',
  'Kabid Kepemudaan dan Olahraga',
  'Kasubag Umum dan Kepegawaian',
  'Kasubag Keuangan dan Aset',
  'Kasubag Perencanaan, Evaluasi dan Pelaporan'
];

$id = (int)($_GET['id'] ?? 0);
$data = [
  'surat_dari'        => '',
  'nomor_surat'       => '',
  'tanggal_surat'     => date('Y-m-d'),
  'hal'               => '',
  'diterima_tanggal'  => date('Y-m-d'),
  'nomor_agenda'      => '',
  'sifat'             => 'Segera',
  'diteruskan_kepada' => 'Sekretaris',
  'keterangan'        => '',
  'nama_file'         => null,
  'nama_asli'         => null,
];

if ($id > 0) {
  $stmt = $pdo->prepare('SELECT * FROM berkas WHERE id = ?');
  $stmt->execute([$id]);
  $row = $stmt->fetch();
  if (!$row) {
    exit('Data surat/berkas tidak ditemukan.');
  }

  $data['surat_dari']        = (string)(($row['surat_dari'] ?? '') !== '' ? $row['surat_dari'] : ($row['judul'] ?? ''));
  $data['nomor_surat']       = (string)(($row['nomor_surat'] ?? '') !== '' ? $row['nomor_surat'] : ($row['nomor'] ?? ''));
  $data['tanggal_surat']     = (!empty($row['tanggal_surat']) && $row['tanggal_surat'] !== '0000-00-00')
    ? $row['tanggal_surat']
    : (!empty($row['tahun']) ? ((int)$row['tahun'] . '-01-01') : date('Y-m-d'));
  $data['hal']               = (string)(($row['hal'] ?? '') !== '' ? $row['hal'] : ($row['keterangan'] ?? ''));
  $data['diterima_tanggal']  = (!empty($row['diterima_tanggal']) && $row['diterima_tanggal'] !== '0000-00-00')
    ? $row['diterima_tanggal']
    : date('Y-m-d');
  $data['nomor_agenda']      = (string)($row['nomor_agenda'] ?? '');
  $rawSifat                  = (string)(($row['sifat'] ?? '') !== '' ? $row['sifat'] : ($row['kategori'] ?? 'Segera'));
  $data['sifat']             = in_array($rawSifat, $opsi_sifat, true) ? $rawSifat : 'Segera';
  $data['diteruskan_kepada'] = (string)(($row['diteruskan_kepada'] ?? '') !== '' ? $row['diteruskan_kepada'] : ($row['lokasi_fisik'] ?? 'Sekretaris'));
  $data['keterangan']        = (string)($row['keterangan'] ?? '');
  $data['nama_file']         = $row['nama_file'] ?? null;
  $data['nama_asli']         = $row['nama_asli'] ?? null;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  cek_csrf();

  foreach ([
    'surat_dari',
    'nomor_surat',
    'tanggal_surat',
    'hal',
    'diterima_tanggal',
    'nomor_agenda',
    'sifat',
    'diteruskan_kepada',
    'keterangan'
  ] as $field) {
    $data[$field] = trim($_POST[$field] ?? '');
  }

  $nama_file = $data['nama_file'];
  $nama_asli = $data['nama_asli'];

  if (
    $data['surat_dari'] === '' ||
    $data['nomor_surat'] === '' ||
    $data['tanggal_surat'] === '' ||
    $data['hal'] === '' ||
    $data['diterima_tanggal'] === '' ||
    $data['nomor_agenda'] === '' ||
    !in_array($data['sifat'], $opsi_sifat, true) ||
    $data['diteruskan_kepada'] === ''
  ) {
    $error = 'Surat Dari, Nomor Surat, Tanggal Surat, Hal, Diterima Tanggal, Nomor Agenda, Sifat, dan Diteruskan Kepada wajib diisi.';
  }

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
      $baru = bin2hex(random_bytes(12)) . '.' . $ext;
      if (move_uploaded_file($f['tmp_name'], __DIR__ . '/uploads/' . $baru)) {
        if ($nama_file) {
          @unlink(__DIR__ . '/uploads/' . basename($nama_file));
        }
        $nama_file = $baru;
        $nama_asli = $f['name'];
      } else {
        $error = 'File gagal disimpan ke folder uploads.';
      }
    }
  }

  if (!$error) {
    $tahunSurat = (int)date('Y', strtotime($data['tanggal_surat']));
    $ketSimpan  = $data['keterangan'] !== '' ? $data['keterangan'] : $data['hal'];

    $params = [
      $data['surat_dari'],
      $data['nomor_surat'],
      $data['tanggal_surat'],
      $data['hal'],
      $data['diterima_tanggal'],
      $data['nomor_agenda'],
      $data['sifat'],
      $data['diteruskan_kepada'],
      $data['nomor_surat'],       // kolom nomor (kompatibilitas lama)
      $data['surat_dari'],        // kolom judul (kompatibilitas lama)
      $data['sifat'],             // kolom kategori (kompatibilitas lama)
      $tahunSurat,                // kolom tahun (kompatibilitas lama)
      $data['diteruskan_kepada'], // kolom lokasi_fisik (kompatibilitas lama)
      $ketSimpan,                 // kolom keterangan
      $nama_file,
      $nama_asli
    ];

    if ($id > 0) {
      $sql = 'UPDATE berkas SET
                surat_dari=?, nomor_surat=?, tanggal_surat=?, hal=?, diterima_tanggal=?,
                nomor_agenda=?, sifat=?, diteruskan_kepada=?,
                nomor=?, judul=?, kategori=?, tahun=?, lokasi_fisik=?, keterangan=?,
                nama_file=?, nama_asli=?
              WHERE id=?';
      $pdo->prepare($sql)->execute([...$params, $id]);
    } else {
      $sql = 'INSERT INTO berkas (
                surat_dari, nomor_surat, tanggal_surat, hal, diterima_tanggal,
                nomor_agenda, sifat, diteruskan_kepada,
                nomor, judul, kategori, tahun, lokasi_fisik, keterangan,
                nama_file, nama_asli
              ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
      $pdo->prepare($sql)->execute($params);
    }

    header('Location: index.php');
    exit;
  }
}

$tutWuriSrc = logo_tut_wuri_src();
head($id ? 'Ubah Lembar Disposisi Surat' : 'Tambah Lembar Disposisi Surat');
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
    max-width: 760px;
    margin: 24px auto 40px;
    background: rgba(255, 255, 255, 0.88);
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
    margin-bottom: 20px;
    padding-bottom: 14px;
    border-bottom: 2px solid #065f46;
  }
  .form-kop img {
    width: 52px;
    height: 52px;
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

  .grid-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
  }

  .sifat-group {
    display: flex;
    gap: 16px;
    flex-wrap: wrap;
    margin-top: 6px;
    padding: 10px 14px;
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
  }
  .sifat-option {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    margin: 0 !important;
    font-weight: 600;
    cursor: pointer;
    color: #0f172a;
  }
  .sifat-option input[type="radio"] {
    width: auto !important;
    margin: 0 !important;
    accent-color: #065f46;
  }

  @media (prefers-reduced-motion: reduce) {
    .bg-tutwuri-watermark img { animation: none; }
  }
  @media (max-width: 600px) {
    .grid-2 { grid-template-columns: 1fr; }
  }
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
      <h1><?= $id ? 'Ubah Lembar Disposisi Surat' : 'Tambah Lembar Disposisi Surat' ?></h1>
      <p>Dinas Pendidikan, Kepemudaan dan Olahraga Kabupaten Sumba Timur</p>
    </div>
  </div>

  <?php if ($error): ?><p class="galat"><?= e($error) ?></p><?php endif; ?>
  <input type="hidden" name="csrf" value="<?= csrf() ?>">

  <label>Surat Dari
    <input name="surat_dari" value="<?= e($data['surat_dari']) ?>" placeholder="Contoh: Bupati Sumba Timur / Kepala SMPN 1 Waingapu" required autofocus>
  </label>

  <div class="grid-2">
    <label>Nomor Surat
      <input name="nomor_surat" value="<?= e($data['nomor_surat']) ?>" placeholder="Contoh: 421.2/108/DISDIK/2026" required>
    </label>
    <label>Tanggal Surat
      <input type="date" name="tanggal_surat" value="<?= e($data['tanggal_surat']) ?>" required>
    </label>
  </div>

  <label>Hal
    <input name="hal" value="<?= e($data['hal']) ?>" placeholder="Contoh: Undangan Rapat Koordinasi Pendidikan" required>
  </label>

  <div class="grid-2">
    <label>Diterima Tanggal
      <input type="date" name="diterima_tanggal" value="<?= e($data['diterima_tanggal']) ?>" required>
    </label>
    <label>Nomor Agenda
      <input name="nomor_agenda" value="<?= e($data['nomor_agenda']) ?>" placeholder="Contoh: 001/SM/2026" required>
    </label>
  </div>

  <div style="margin-bottom: 1rem;">
    <span style="display:block; font-weight:600; font-size:0.9rem; color:#1e293b;">Sifat</span>
    <div class="sifat-group">
      <?php foreach ($opsi_sifat as $sf): ?>
        <label class="sifat-option">
          <input type="radio" name="sifat" value="<?= e($sf) ?>" <?= $data['sifat'] === $sf ? 'checked' : '' ?> required>
          <span><?= e($sf) ?></span>
        </label>
      <?php endforeach; ?>
    </div>
  </div>

  <label>Diteruskan Kepada Sdr.
    <select name="diteruskan_kepada" required>
      <option value="">-- Pilih Pejabat Tujuan Disposisi --</option>
      <?php foreach ($opsi_diteruskan as $pejabat): ?>
        <option value="<?= e($pejabat) ?>" <?= $data['diteruskan_kepada'] === $pejabat ? 'selected' : '' ?>>
          <?= e($pejabat) ?>
        </option>
      <?php endforeach; ?>
      <?php if ($data['diteruskan_kepada'] !== '' && !in_array($data['diteruskan_kepada'], $opsi_diteruskan, true)): ?>
        <option value="<?= e($data['diteruskan_kepada']) ?>" selected><?= e($data['diteruskan_kepada']) ?></option>
      <?php endif; ?>
    </select>
  </label>

  <label>Isi Disposisi / Catatan Tambahan (Opsional)
    <textarea name="keterangan" rows="3" placeholder="Catatan instruksi atau tindak lanjut disposisi..."><?= e($data['keterangan']) ?></textarea>
  </label>

  <label>Scan / File Digital Surat (maks. <?= ukuran(MAX_UKURAN) ?>)
    <input type="file" name="berkas">
    <?php if ($data['nama_asli']): ?>
      <small>File terlampir saat ini: <strong><?= e($data['nama_asli']) ?></strong>. Pilih file baru jika ingin menggantinya.</small>
    <?php endif; ?>
  </label>

  <div style="display:flex; gap:12px; align-items:center; margin-top:8px;">
    <button type="submit" class="btn">Simpan Berkas / Disposisi</button>
    <a href="index.php" style="color:#475569; text-decoration:none; font-weight:600;">Batal</a>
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