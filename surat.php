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
      'assets/logo.png',
      'assets/logo.webp'
    ];
    $src = $candidates[0];
    foreach ($candidates as $file) {
      if (is_file(__DIR__ . '/' . $file)) {
        $src = $file;
        break;
      }
    }
    return str_replace(' ', '%20', $src);
  }
}

if (!function_exists('logo_tut_wuri')) {
  function logo_tut_wuri(string $class = 'logo-tut-wuri-img'): string {
    $encodedSrc = logo_tut_wuri_src();
    return '<img class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '" src="' . htmlspecialchars($encodedSrc, ENT_QUOTES, 'UTF-8') . '" alt="Logo Tut Wuri Handayani">';
  }
}

$nama_bulan = [
  1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
  5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
  9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

// Proses Hapus Surat (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_surat'])) {
  cek_csrf();
  $idHapus = (int)$_POST['hapus_surat'];
  $stmtFile = $pdo->prepare('SELECT nama_file FROM surat WHERE id = ?');
  $stmtFile->execute([$idHapus]);
  if ($f = $stmtFile->fetchColumn()) {
    @unlink(__DIR__ . '/uploads/' . basename($f));
  }
  $pdo->prepare('DELETE FROM surat WHERE id = ?')->execute([$idHapus]);
  header('Location: surat.php?msg=deleted');
  exit;
}

// Proses Unduh Lampiran Surat
if (isset($_GET['unduh'])) {
  $idUnduh = (int)$_GET['unduh'];
  $stmtUnduh = $pdo->prepare('SELECT nama_file, nama_asli FROM surat WHERE id = ?');
  $stmtUnduh->execute([$idUnduh]);
  $rFile = $stmtUnduh->fetch();
  $path = ($rFile && !empty($rFile['nama_file'])) ? __DIR__ . '/uploads/' . basename($rFile['nama_file']) : '';
  if (!$rFile || !is_file($path)) {
    http_response_code(404);
    exit('File lampiran surat tidak ditemukan.');
  }
  header('Content-Type: application/octet-stream');
  header('Content-Disposition: attachment; filename="' . str_replace('"', '', $rFile['nama_asli']) . '"');
  header('Content-Length: ' . filesize($path));
  readfile($path);
  exit;
}

// Filter & Pencarian
$q          = trim($_GET['q'] ?? '');
$jenis      = trim($_GET['jenis'] ?? '');
$bulan      = (int)($_GET['bulan'] ?? 0);
$tahun      = (int)($_GET['tahun'] ?? 0);
$exportMode = trim($_GET['export'] ?? ''); // 'cetak' atau 'excel'
$hal        = max(1, (int)($_GET['hal'] ?? 1));
$per        = 20;

$w = [];
$p = [];

if ($q !== '') {
  foreach (preg_split('/\s+/', $q) as $i => $kata) {
    if ($kata === '') continue;
    $w[] = "(no_agenda LIKE :k{$i} OR no_surat LIKE :k{$i} OR pengirim_tujuan LIKE :k{$i} OR perihal LIKE :k{$i} OR lokasi_fisik LIKE :k{$i})";
    $p[":k{$i}"] = '%' . $kata . '%';
  }
}
if (in_array($jenis, ['Surat Masuk', 'Surat Keluar'], true)) {
  $w[] = 'jenis = :jenis';
  $p[':jenis'] = $jenis;
}
if ($bulan >= 1 && $bulan <= 12) {
  $w[] = 'MONTH(tgl_surat) = :bulan';
  $p[':bulan'] = $bulan;
}
if ($tahun > 0) {
  $w[] = 'YEAR(tgl_surat) = :tahun';
  $p[':tahun'] = $tahun;
}

$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';

function format_tgl_surat(?string $tgl): string {
  if (!$tgl || $tgl === '0000-00-00') return '-';
  $ts = strtotime($tgl);
  return $ts ? date('d/m/Y', $ts) : e($tgl);
}

// =========================================================================
// HANDLER LANGSUNG UNTUK CETAK / PDF & UNDUH EXCEL REKAPAN SURAT
// =========================================================================
if ($exportMode === 'cetak' || $exportMode === 'excel') {
  $stmtExport = $pdo->prepare("SELECT * FROM surat $where ORDER BY tgl_surat ASC, id ASC");
  $stmtExport->execute($p);
  $exportRows = $stmtExport->fetchAll();

  $labelJenis   = ($jenis !== '') ? str_replace(' ', '_', $jenis) : 'Semua_Surat';
  $labelBulan   = ($bulan >= 1 && $bulan <= 12) ? $nama_bulan[$bulan] : 'Semua_Bulan';
  $labelTahun   = ($tahun > 0) ? (string)$tahun : 'Semua_Tahun';
  $periodeJudul = trim((($bulan >= 1 && $bulan <= 12) ? $nama_bulan[$bulan] . ' ' : 'Semua Bulan ') . ($tahun > 0 ? $tahun : ''));
  $judulJenis   = ($jenis !== '') ? $jenis : 'Surat Masuk & Keluar';
  $namaFilePdf  = "Rekap_{$labelJenis}_{$labelBulan}_{$labelTahun}.pdf";

  $jmlMasukExport = 0;
  $jmlKeluarExport = 0;
  foreach ($exportRows as $er) {
    if (($er['jenis'] ?? '') === 'Surat Masuk') $jmlMasukExport++;
    elseif (($er['jenis'] ?? '') === 'Surat Keluar') $jmlKeluarExport++;
  }

  if ($exportMode === 'excel') {
    $filename = "Rekap_{$labelJenis}_{$labelBulan}_{$labelTahun}.xls";
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo "\xEF\xBB\xBF";
    ?>
    <html xmlns:x="urn:schemas-microsoft-com:office:excel">
    <head>
      <meta charset="UTF-8">
      <style>
        table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 11pt; }
        th { background-color: #065f46; color: #ffffff; font-weight: bold; border: 1px solid #0f172a; padding: 8px; text-align: center; }
        td { border: 1px solid #64748b; padding: 6px 8px; vertical-align: top; }
        .judul { font-size: 13pt; font-weight: bold; text-align: left; border: none; padding: 4px 0; }
        .subjudul { font-size: 10pt; color: #334155; text-align: left; border: none; padding-bottom: 10px; }
        <?= '.text-str { mso-number-format:"\@"; }' ?>
      </style>
    </head>
    <body>
      <table>
        <tr><td colspan="9" class="judul">REKAPITULASI BUKU AGENDA <?= strtoupper(htmlspecialchars($judulJenis, ENT_QUOTES, 'UTF-8')) ?> &mdash; DINAS PENDIDIKAN KAB. SUMBA TIMUR</td></tr>
        <tr><td colspan="9" class="subjudul">Periode: <?= htmlspecialchars($periodeJudul, ENT_QUOTES, 'UTF-8') ?> | Total: <?= count($exportRows) ?> (Masuk: <?= $jmlMasukExport ?>, Keluar: <?= $jmlKeluarExport ?>) | Diunduh: <?= date('d/m/Y H:i') ?></td></tr>
        <thead>
          <tr>
            <th>No</th>
            <th>Jenis Surat</th>
            <th>No. Agenda</th>
            <th>Nomor Surat</th>
            <th>Tanggal Surat</th>
            <th>Pengirim / Tujuan</th>
            <th>Perihal</th>
            <th>Sifat</th>
            <th>Disposisi / Keterangan &amp; Rak</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$exportRows): ?>
            <tr><td colspan="9" style="text-align:center;">Tidak ada data surat pada periode ini.</td></tr>
          <?php else: ?>
            <?php foreach ($exportRows as $i => $r):
              $ketGabung = trim((string)($r['disposisi_ket'] ?? ''));
              if (!empty($r['lokasi_fisik'])) {
                $ketGabung .= ($ketGabung !== '' ? ' | ' : '') . 'Rak: ' . $r['lokasi_fisik'];
              }
            ?>
              <tr>
                <td style="text-align:center;"><?= $i + 1 ?></td>
                <td><?= htmlspecialchars((string)$r['jenis'], ENT_QUOTES, 'UTF-8') ?></td>
                <td class="text-str"><?= htmlspecialchars((string)($r['no_agenda'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="text-str"><?= htmlspecialchars((string)($r['no_surat'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="text-str" style="text-align:center;"><?= htmlspecialchars(format_tgl_surat($r['tgl_surat'] ?? null), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)($r['pengirim_tujuan'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)($r['perihal'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                <td style="text-align:center;"><?= htmlspecialchars((string)($r['sifat'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($ketGabung !== '' ? $ketGabung : '-', ENT_QUOTES, 'UTF-8') ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </body>
    </html>
    <?php
    exit;
  }

  // MODE CETAK & PDF
  ?>
  <!doctype html>
  <html lang="id">
  <head>
    <meta charset="utf-8">
    <title>Rekap <?= htmlspecialchars($judulJenis, ENT_QUOTES, 'UTF-8') ?> - <?= htmlspecialchars($periodeJudul, ENT_QUOTES, 'UTF-8') ?></title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
      * { box-sizing: border-box; }
      body {
        font-family: Arial, Helvetica, sans-serif;
        color: #0f172a;
        margin: 0;
        padding: 20px;
        background: #f1f5f9;
        font-size: 11px;
      }
      .toolbar {
        max-width: 1080px;
        margin: 0 auto 14px;
        padding: 12px 16px;
        background: #ffffff;
        border-radius: 10px;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.08);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
      }
      .toolbar-actions { display: flex; flex-wrap: wrap; gap: 8px; }
      .status-pdf { font-size: 12px; font-weight: bold; color: #065f46; }
      .btn {
        padding: 8px 14px;
        background: #065f46;
        color: #fff;
        border: none;
        border-radius: 7px;
        cursor: pointer;
        font-weight: bold;
        text-decoration: none;
        font-size: 12px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
      }
      .btn:hover { filter: brightness(1.06); }
      .btn-gold { background: #b45309; }
      .btn-sec { background: #475569; }

      .kertas-pdf {
        max-width: 1080px;
        margin: 0 auto;
        background: #ffffff;
        padding: 24px 28px;
        border-radius: 8px;
        box-shadow: 0 6px 20px rgba(15, 23, 42, 0.08);
      }
      .kop {
        text-align: center;
        border-bottom: 3px double #0f172a;
        padding-bottom: 10px;
        margin-bottom: 14px;
      }
      .kop h2 { margin: 0; font-size: 14px; text-transform: uppercase; letter-spacing: 0.4px; }
      .kop h3 { margin: 3px 0; font-size: 16px; text-transform: uppercase; letter-spacing: 0.5px; }
      .kop p { margin: 2px 0 0; font-size: 11px; color: #334155; }

      .judul-rekap { text-align: center; margin-bottom: 14px; }
      .judul-rekap h4 { margin: 0 0 4px; font-size: 13px; text-transform: uppercase; }
      .judul-rekap span { font-size: 11px; color: #475569; }

      table { width: 100%; border-collapse: collapse; margin-top: 8px; }
      th, td {
        border: 1px solid #334155;
        padding: 6px 7px;
        text-align: left;
        vertical-align: top;
        word-wrap: break-word;
      }
      th {
        background: #065f46;
        color: #ffffff;
        font-weight: bold;
        font-size: 10px;
        text-transform: uppercase;
        text-align: center;
      }
      tr { page-break-inside: avoid; }

      .ttd-area { margin-top: 26px; display: flex; justify-content: flex-end; }
      .ttd-box { width: 260px; text-align: center; font-size: 11px; }
      .ttd-space { height: 58px; }

      @page { size: A4 landscape; margin: 12mm; }
      @media print {
        body { background: #ffffff; padding: 0; margin: 0; }
        .toolbar { display: none !important; }
        .kertas-pdf { box-shadow: none; padding: 0; max-width: 100%; border-radius: 0; }
      }
    </style>
  </head>
  <body>
    <div class="toolbar">
      <span class="status-pdf" id="statusPdf">Siap dicetak atau disimpan sebagai PDF.</span>
      <div class="toolbar-actions">
        <button type="button" class="btn" onclick="window.print()">Cetak Sekarang (Printer / Save as PDF)</button>
        <button type="button" class="btn btn-gold" id="btnDownloadPdf">Unduh File .PDF</button>
        <a class="btn btn-sec" href="surat.php">Kembali ke Agenda Surat</a>
      </div>
    </div>

    <div class="kertas-pdf" id="dokumenRekap">
      <div class="kop">
        <h2>Pemerintah Kabupaten Sumba Timur</h2>
        <h3>Dinas Pendidikan, Kepemudaan dan Olahraga</h3>
        <p>Rekapitulasi Buku Agenda <?= htmlspecialchars($judulJenis, ENT_QUOTES, 'UTF-8') ?></p>
      </div>

      <div class="judul-rekap">
        <h4>Rekapan <?= htmlspecialchars($judulJenis, ENT_QUOTES, 'UTF-8') ?> &mdash; Periode: <?= htmlspecialchars($periodeJudul, ENT_QUOTES, 'UTF-8') ?></h4>
        <span>
          Total: <?= count($exportRows) ?> surat
          (Surat Masuk: <?= $jmlMasukExport ?> &bull; Surat Keluar: <?= $jmlKeluarExport ?>)
          &bull; Dicetak pada: <?= date('d/m/Y H:i') ?>
        </span>
      </div>

      <table>
        <thead>
          <tr>
            <th style="width:28px;">No</th>
            <th style="width:82px;">Jenis</th>
            <th style="width:84px;">No. Agenda</th>
            <th>Nomor Surat</th>
            <th style="width:74px;">Tgl Surat</th>
            <th>Pengirim / Tujuan</th>
            <th>Perihal</th>
            <th style="width:74px;">Sifat</th>
            <th>Disposisi / Keterangan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$exportRows): ?>
            <tr><td colspan="9" style="text-align:center; padding:14px;">Tidak ada data surat pada periode ini.</td></tr>
          <?php else: ?>
            <?php foreach ($exportRows as $i => $r):
              $ketGabung = trim((string)($r['disposisi_ket'] ?? ''));
              if (!empty($r['lokasi_fisik'])) {
                $ketGabung .= ($ketGabung !== '' ? ' | ' : '') . 'Rak: ' . $r['lokasi_fisik'];
              }
            ?>
              <tr>
                <td style="text-align:center;"><?= $i + 1 ?></td>
                <td style="text-align:center;"><?= htmlspecialchars((string)$r['jenis'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)($r['no_agenda'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)($r['no_surat'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                <td style="white-space:nowrap; text-align:center;"><?= htmlspecialchars(format_tgl_surat($r['tgl_surat'] ?? null), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)($r['pengirim_tujuan'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)($r['perihal'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                <td style="text-align:center;"><?= htmlspecialchars((string)($r['sifat'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($ketGabung !== '' ? $ketGabung : '-', ENT_QUOTES, 'UTF-8') ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>

      <div class="ttd-area">
        <div class="ttd-box">
          <div>Waingapu, <?= date('d/m/Y') ?></div>
          <div>Mengetahui / Petugas Agenda,</div>
          <div class="ttd-space"></div>
          <div><strong>( ................................................ )</strong></div>
        </div>
      </div>
    </div>

    <script>
      const namaFilePdf = <?= json_encode($namaFilePdf) ?>;

      function buatDanUnduhPdf() {
        const elemen = document.getElementById('dokumenRekap');
        const status = document.getElementById('statusPdf');
        if (!elemen) return;

        if (typeof html2pdf === 'undefined') {
          window.print();
          return;
        }

        if (status) status.textContent = 'Sedang membuat file PDF...';

        const opsi = {
          margin:      [10, 10, 10, 10],
          filename:    namaFilePdf,
          image:       { type: 'jpeg', quality: 0.98 },
          html2canvas: { scale: 2, useCORS: true, letterRendering: true },
          jsPDF:       { unit: 'mm', format: 'a4', orientation: 'landscape' },
          pagebreak:   { mode: ['avoid-all', 'css', 'legacy'] }
        };

        html2pdf().set(opsi).from(elemen).save().then(function() {
          if (status) status.textContent = 'File PDF berhasil diunduh (' + namaFilePdf + ').';
        });
      }

      document.getElementById('btnDownloadPdf').addEventListener('click', buatDanUnduhPdf);

      window.addEventListener('load', function() {
        setTimeout(function() {
          window.print();
        }, 300);
      });
    </script>
  </body>
  </html>
  <?php
  exit;
}

// =========================================================================
// HALAMAN UTAMA AGENDA SURAT MASUK & KELUAR
// =========================================================================
$stat_total  = (int)$pdo->query("SELECT COUNT(*) FROM surat")->fetchColumn();
$stat_masuk  = (int)$pdo->query("SELECT COUNT(*) FROM surat WHERE jenis = 'Surat Masuk'")->fetchColumn();
$stat_keluar = (int)$pdo->query("SELECT COUNT(*) FROM surat WHERE jenis = 'Surat Keluar'")->fetchColumn();

// Paginasi & Query Utama (Surat yang baru ditambahkan tampil paling pertama)
$c = $pdo->prepare("SELECT COUNT(*) FROM surat $where");
$c->execute($p);
$total   = (int)$c->fetchColumn();
$halaman = max(1, (int)ceil($total / $per));
if ($hal > $halaman) $hal = $halaman;
$offset  = ($hal - 1) * $per;

$s = $pdo->prepare("SELECT * FROM surat $where ORDER BY id DESC LIMIT :limit OFFSET :offset");
foreach ($p as $key => $val) {
  $s->bindValue($key, $val, PDO::PARAM_STR);
}
$s->bindValue(':limit', $per, PDO::PARAM_INT);
$s->bindValue(':offset', $offset, PDO::PARAM_INT);
$s->execute();
$rows = $s->fetchAll();

$tahun_list = $pdo->query("SELECT DISTINCT YEAR(tgl_surat) AS thn FROM surat WHERE tgl_surat IS NOT NULL ORDER BY thn DESC")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array((int)date('Y'), array_map('intval', $tahun_list), true)) {
  array_unshift($tahun_list, (int)date('Y'));
}
$tutWuriSrc = logo_tut_wuri_src();

head('Agenda Surat Masuk & Keluar - Dinas Pendidikan');
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
  :root {
    --bg-canvas: #f1f6f3;
    --border-subtle: #e2e8f0;
    --emerald-dark: #064e3b;
    --emerald-main: #065f46;
    --emerald-mid: #047857;
    --emerald-bright: #10b981;
    --emerald-tint: #ecfdf5;
    --gold-main: #d97706;
    --gold-light: #fef3c7;
    --text-primary: #0f172a;
    --text-secondary: #475569;
    --text-muted: #64748b;
    --shadow-card: 0 10px 30px rgba(6, 95, 70, 0.06);
  }
  body { overflow-x: hidden; background: var(--bg-canvas); }
  body > header > *:last-child:not(:first-child), body > header nav { display: none !important; }

  .bg-disdik-backdrop {
    position: fixed; inset: 0; pointer-events: none; z-index: -3;
    background: linear-gradient(155deg, #d1fae5 0%, #f1f6f3 50%, #fef3c7 100%);
  }

  .bg-tutwuri-watermark {
    position: fixed;
    inset: 0;
    z-index: -2;
    pointer-events: none;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
  }
  .bg-tutwuri-watermark img {
    width: min(68vw, 520px);
    height: auto;
    opacity: 0.09;
    filter: drop-shadow(0 12px 28px rgba(6, 78, 59, 0.14));
    user-select: none;
    -webkit-user-drag: none;
    animation: tutWuriPulse 14s ease-in-out infinite;
  }
  @keyframes tutWuriPulse {
    0%, 100% { transform: scale(1); opacity: 0.09; }
    50% { transform: scale(1.025); opacity: 0.12; }
  }

  .green-orbs-container { position: fixed; inset: 0; pointer-events: none; z-index: -1; overflow: hidden; }
  .green-orb {
    position: absolute; bottom: -80px; border-radius: 50%;
    background: radial-gradient(circle, rgba(16, 185, 129, 0.6) 0%, rgba(5, 150, 105, 0.25) 60%, transparent 82%);
    animation: orbFloatUp linear infinite;
  }
  @keyframes orbFloatUp {
    0% { transform: translateY(0) scale(0.6); opacity: 0; }
    20% { opacity: 0.75; }
    80% { opacity: 0.75; }
    100% { transform: translateY(-110vh) scale(1.2); opacity: 0; }
  }

  .arsip-shell { position: relative; z-index: 1; max-width: 1280px; margin: 24px auto 48px; padding: 0 18px; }

  .hero-arsip {
    position: relative; overflow: hidden;
    background: linear-gradient(125deg, var(--emerald-dark) 0%, var(--emerald-main) 58%, #0f766e 100%);
    color: #fff; border-radius: 22px; padding: 24px 28px;
    box-shadow: 0 18px 40px rgba(6, 78, 59, 0.22); margin-bottom: 18px;
  }
  .hero-tutwuri-accent {
    position: absolute;
    right: -12px;
    top: 50%;
    transform: translateY(-50%);
    width: 185px;
    height: auto;
    opacity: 0.11;
    pointer-events: none;
    user-select: none;
  }
  .hero-top { position: relative; z-index: 1; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; }
  .hero-brand { display: flex; align-items: center; gap: 14px; }
  .hero-badge-logo {
    width: 60px; height: 60px; border-radius: 14px; background: #fff; padding: 4px;
    border: 2px solid rgba(251, 191, 36, 0.75); flex-shrink: 0;
  }
  .hero-badge-logo img { width: 100%; height: 100%; object-fit: contain; }
  .hero-title-group h1 { font-size: 1.45rem; font-weight: 800; margin: 0 0 4px; }
  .hero-title-group p { font-size: 0.88rem; color: rgba(255,255,255,0.85); margin: 0; }

  .hero-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
  .btn-nav-arsip {
    display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px; border-radius: 12px;
    background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.3);
    color: #fff; text-decoration: none; font-weight: 700; font-size: 0.88rem; transition: 0.2s;
  }
  .btn-nav-arsip:hover { background: rgba(255,255,255,0.24); transform: translateY(-2px); }
  .btn-tambah-utama {
    display: inline-flex; align-items: center; gap: 8px;
    background: linear-gradient(135deg, #f59e0b, #d97706); color: #fff;
    text-decoration: none; font-weight: 700; font-size: 0.9rem; padding: 10px 18px;
    border-radius: 12px; box-shadow: 0 8px 20px rgba(217, 119, 6, 0.35);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }
  .btn-tambah-utama:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 24px rgba(217, 119, 6, 0.45);
  }

  .btn-keluar-keren {
    position: relative;
    overflow: hidden;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255, 255, 255, 0.14);
    backdrop-filter: blur(8px);
    color: #ffffff;
    border: 1px solid rgba(255, 255, 255, 0.34);
    padding: 10px 16px;
    border-radius: 12px;
    font-size: 0.88rem;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    box-shadow: 0 8px 18px rgba(0, 0, 0, 0.16);
    transition: transform 0.22s ease, background-color 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;
  }
  .btn-keluar-keren:hover {
    transform: translateY(-2px);
    background: rgba(220, 38, 38, 0.88);
    border-color: #fca5a5;
    box-shadow: 0 12px 24px rgba(220, 38, 38, 0.35);
  }

  .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 18px; }
  .stat-card {
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(8px);
    border: 1px solid var(--border-subtle);
    border-radius: 16px; padding: 16px 18px; box-shadow: var(--shadow-card);
    display: flex; align-items: center; gap: 14px; text-decoration: none; color: inherit; transition: 0.2s;
  }
  .stat-card:hover { transform: translateY(-2px); border-color: var(--emerald-bright); background: rgba(255, 255, 255, 0.98); }
  .stat-icon { width: 46px; height: 46px; border-radius: 13px; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; }
  .stat-label { font-size: 0.76rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; }
  .stat-value { font-size: 1.4rem; font-weight: 800; color: var(--text-primary); }

  .filter-panel {
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(8px);
    border: 1px solid var(--border-subtle);
    border-radius: 18px; padding: 16px; box-shadow: var(--shadow-card); margin-bottom: 14px;
  }
  form.cari { display: grid; grid-template-columns: 1fr 175px 150px 130px auto; gap: 10px; align-items: center; }
  form.cari input, form.cari select {
    padding: 10px 14px; border: 1px solid var(--border-subtle); border-radius: 12px; font-size: 0.9rem; background: #f8fafc;
  }

  .atas-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 14px;
    padding: 0 4px;
  }
  .info-hasil {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    font-size: 0.9rem;
    color: var(--text-secondary);
  }
  .info-hasil strong { color: var(--emerald-main); font-weight: 800; }
  .chip-filter {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: var(--emerald-tint);
    color: var(--emerald-main);
    border: 1px solid rgba(6, 95, 70, 0.2);
    font-size: 0.76rem;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 999px;
  }
  .toolbar-kanan { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
  .btn-export-bar {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 13px;
    border-radius: 10px;
    font-size: 0.82rem;
    font-weight: 700;
    text-decoration: none;
    background: var(--emerald-main);
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(6, 95, 70, 0.2);
    transition: 0.18s;
  }
  .btn-export-bar:hover { transform: translateY(-1px); filter: brightness(1.06); }
  .btn-export-bar.pdf {
    background: #b45309;
    box-shadow: 0 4px 12px rgba(180, 83, 9, 0.2);
  }

  .tabel-wrap {
    background: rgba(255, 255, 255, 0.92);
    backdrop-filter: blur(8px);
    border: 1px solid var(--border-subtle);
    border-radius: 18px; box-shadow: var(--shadow-card); overflow: hidden;
  }
  .tabel-scroll { overflow-x: auto; }
  table.data-berkas { width: 100%; border-collapse: collapse; text-align: left; }
  table.data-berkas thead th {
    background: rgba(248, 250, 252, 0.95); color: var(--text-secondary); font-size: 0.78rem; font-weight: 700;
    text-transform: uppercase; padding: 14px 16px; border-bottom: 1px solid var(--border-subtle); white-space: nowrap;
  }
  table.data-berkas tbody td { padding: 14px 16px; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; vertical-align: top; }
  table.data-berkas tbody tr:hover { background: rgba(246, 252, 249, 0.95); }

  .badge-masuk { background: #dcfce7; color: #166534; padding: 4px 10px; border-radius: 999px; font-size: 0.76rem; font-weight: 700; white-space: nowrap; }
  .badge-keluar { background: #fef3c7; color: #92400e; padding: 4px 10px; border-radius: 999px; font-size: 0.76rem; font-weight: 700; white-space: nowrap; }
  .nomor-box {
    font-family: monospace; font-size: 0.83rem; font-weight: 700; color: var(--emerald-dark);
    background: var(--emerald-tint); padding: 3px 8px; border-radius: 6px; display: inline-block;
  }

  .aksi { display: flex; gap: 6px; justify-content: flex-end; flex-wrap: wrap; }
  .aksi-btn {
    display: inline-flex; align-items: center; gap: 5px; padding: 6px 10px; border-radius: 8px;
    font-size: 0.79rem; font-weight: 700; text-decoration: none; border: 1px solid var(--border-subtle);
    cursor: pointer; background: #f8fafc; color: var(--text-secondary);
  }
  .aksi-btn.unduh { background: var(--emerald-tint); color: var(--emerald-main); border-color: rgba(6,95,70,0.25); }
  .aksi-btn.ubah:hover { background: #fffbeb; color: #b45309; border-color: var(--gold-main); }
  .aksi-btn.hapus { background: #fff5f5; color: #b91c1c; border-color: #fecaca; }

  nav.hal {
    display: flex; justify-content: center; align-items: center;
    gap: 6px; flex-wrap: wrap; margin-top: 20px;
  }
  nav.hal a {
    min-width: 36px; height: 36px; padding: 0 10px; display: inline-flex;
    align-items: center; justify-content: center; border-radius: 10px;
    background: rgba(255, 255, 255, 0.92); border: 1px solid var(--border-subtle);
    color: var(--text-secondary); text-decoration: none; font-weight: 700; font-size: 0.88rem;
  }
  nav.hal a.aktif {
    background: linear-gradient(135deg, var(--emerald-main), var(--emerald-mid));
    color: #fff; border-color: var(--emerald-main);
  }

  @media (prefers-reduced-motion: reduce) {
    .bg-tutwuri-watermark img { animation: none; }
  }
  @media (max-width: 980px) { form.cari { grid-template-columns: 1fr 1fr; } form.cari input { grid-column: 1 / -1; } }
  @media (max-width: 580px) { form.cari { grid-template-columns: 1fr; } }
</style>

<div class="bg-disdik-backdrop" aria-hidden="true"></div>
<div class="bg-tutwuri-watermark" aria-hidden="true">
  <img src="<?= htmlspecialchars($tutWuriSrc, ENT_QUOTES, 'UTF-8') ?>" alt="">
</div>
<div class="green-orbs-container" id="greenOrbsContainer" aria-hidden="true"></div>

<div class="arsip-shell">
  <section class="hero-arsip">
    <img class="hero-tutwuri-accent" src="<?= htmlspecialchars($tutWuriSrc, ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true">
    <div class="hero-top">
      <div class="hero-brand">
        <div class="hero-badge-logo"><?= logo_tut_wuri() ?></div>
        <div class="hero-title-group">
          <h1>Buku Agenda Surat Masuk &amp; Keluar</h1>
          <p>Dinas Pendidikan, Kepemudaan dan Olahraga Kabupaten Sumba Timur</p>
        </div>
      </div>

      <div class="hero-actions">
        <a class="btn-nav-arsip" href="index.php">
          <i class="fa-solid fa-folder-tree"></i> Arsip Berkas Umum
        </a>
        <a class="btn-tambah-utama" href="surat_form.php">
          <i class="fa-solid fa-plus"></i> Catat Surat Baru
        </a>
        <a href="index.php" class="btn-keluar-keren" title="Kembali ke halaman Arsip Utama">
          <i class="fa-solid fa-right-from-bracket"></i> Keluar
        </a>
      </div>
    </div>
  </section>

  <!-- Kartu Statistik Interaktif -->
  <section class="stats-grid">
    <a href="surat.php" class="stat-card">
      <div class="stat-icon" style="background:#e0f2fe; color:#0369a1;"><i class="fa-solid fa-envelopes-bulk"></i></div>
      <div>
        <div class="stat-label">Total Semua Surat</div>
        <div class="stat-value"><?= number_format($stat_total, 0, ',', '.') ?></div>
      </div>
    </a>
    <a href="surat.php?jenis=Surat+Masuk" class="stat-card">
      <div class="stat-icon" style="background:#dcfce7; color:#15803d;"><i class="fa-solid fa-inbox"></i></div>
      <div>
        <div class="stat-label">Surat Masuk</div>
        <div class="stat-value"><?= number_format($stat_masuk, 0, ',', '.') ?></div>
      </div>
    </a>
    <a href="surat.php?jenis=Surat+Keluar" class="stat-card">
      <div class="stat-icon" style="background:#fef3c7; color:#b45309;"><i class="fa-solid fa-paper-plane"></i></div>
      <div>
        <div class="stat-label">Surat Keluar</div>
        <div class="stat-value"><?= number_format($stat_keluar, 0, ',', '.') ?></div>
      </div>
    </a>
  </section>

  <!-- Filter & Pencarian -->
  <section class="filter-panel">
    <form class="cari" method="get">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari No. Agenda, No. Surat, Pengirim/Tujuan, atau Perihal...">
      <select name="jenis" onchange="this.form.submit()">
        <option value="">Semua Jenis Surat</option>
        <option value="Surat Masuk" <?= $jenis === 'Surat Masuk' ? 'selected' : '' ?>>Surat Masuk</option>
        <option value="Surat Keluar" <?= $jenis === 'Surat Keluar' ? 'selected' : '' ?>>Surat Keluar</option>
      </select>
      <select name="bulan" onchange="this.form.submit()">
        <option value="">Semua Bulan</option>
        <?php foreach ($nama_bulan as $numBln => $nmBln): ?>
          <option value="<?= $numBln ?>" <?= $numBln === $bulan ? 'selected' : '' ?>><?= e($nmBln) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="tahun" onchange="this.form.submit()">
        <option value="">Semua Tahun</option>
        <?php foreach ($tahun_list as $t): ?>
          <option value="<?= (int)$t ?>" <?= (int)$t === $tahun ? 'selected' : '' ?>><?= (int)$t ?></option>
        <?php endforeach; ?>
      </select>
      <?php if ($q !== '' || $jenis !== '' || $bulan > 0 || $tahun > 0): ?>
        <a href="surat.php" class="aksi-btn" style="padding:10px 14px; justify-content:center;">Reset</a>
      <?php else: ?>
        <button type="submit" class="btn-tambah-utama" style="border:0; cursor:pointer; justify-content:center;">Cari</button>
      <?php endif; ?>
    </form>
  </section>

  <?php
    $qsCurrentExcel = http_build_query([
      'q'      => $q,
      'jenis'  => $jenis,
      'bulan'  => $bulan ?: '',
      'tahun'  => $tahun ?: '',
      'export' => 'excel',
    ]);
    $qsCurrentCetak = http_build_query([
      'q'      => $q,
      'jenis'  => $jenis,
      'bulan'  => $bulan ?: '',
      'tahun'  => $tahun ?: '',
      'export' => 'cetak',
    ]);
  ?>

  <div class="atas-bar">
    <div class="info-hasil">
      <span><strong><?= number_format($total, 0, ',', '.') ?></strong> surat ditemukan</span>
      <?php if ($jenis !== ''): ?>
        <span class="chip-filter"><?= e($jenis) ?></span>
      <?php endif; ?>
      <?php if ($bulan > 0 && isset($nama_bulan[$bulan])): ?>
        <span class="chip-filter">Bulan <?= e($nama_bulan[$bulan]) ?></span>
      <?php endif; ?>
      <?php if ($tahun > 0): ?>
        <span class="chip-filter">Tahun <?= $tahun ?></span>
      <?php endif; ?>
    </div>

    <?php if ($rows): ?>
      <div class="toolbar-kanan">
        <a href="surat.php?<?= e($qsCurrentExcel) ?>" class="btn-export-bar" title="Unduh rekapan data sesuai filter aktif ke Excel">
          <i class="fa-solid fa-file-excel"></i> Unduh Excel<?= ($bulan > 0 && isset($nama_bulan[$bulan])) ? ' (' . e($nama_bulan[$bulan]) . ')' : '' ?>
        </a>
        <a href="surat.php?<?= e($qsCurrentCetak) ?>" target="_blank" rel="noopener" class="btn-export-bar pdf" title="Cetak atau simpan PDF rekapan sesuai filter aktif">
          <i class="fa-solid fa-file-pdf"></i> Cetak / PDF<?= ($bulan > 0 && isset($nama_bulan[$bulan])) ? ' (' . e($nama_bulan[$bulan]) . ')' : '' ?>
        </a>
      </div>
    <?php endif; ?>
  </div>

  <!-- Tabel Data Surat -->
  <div class="tabel-wrap">
    <div class="tabel-scroll">
      <table class="data-berkas">
        <thead>
          <tr>
            <th>Jenis &amp; No. Agenda</th>
            <th>Nomor &amp; Tgl Surat</th>
            <th>Pengirim / Tujuan</th>
            <th>Perihal &amp; Disposisi</th>
            <th>Lokasi Rak</th>
            <th style="text-align:right;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$rows): ?>
            <tr>
              <td colspan="6" style="text-align:center; padding:36px; color:var(--text-muted);">
                Belum ada data surat yang sesuai filter. Klik <strong>Catat Surat Baru</strong> untuk menambahkan.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td>
                  <span class="<?= $r['jenis'] === 'Surat Masuk' ? 'badge-masuk' : 'badge-keluar' ?>">
                    <i class="fa-solid <?= $r['jenis'] === 'Surat Masuk' ? 'fa-arrow-down' : 'fa-arrow-up' ?>"></i>
                    <?= e($r['jenis']) ?>
                  </span>
                  <div style="margin-top:6px; font-size:0.82rem; color:var(--text-muted);">
                    Agenda: <strong><?= e($r['no_agenda']) ?></strong>
                  </div>
                </td>
                <td>
                  <span class="nomor-box"><?= e($r['no_surat']) ?></span>
                  <small style="display:block; margin-top:4px; color:var(--text-muted);">
                    Tgl Surat: <?= date('d/m/Y', strtotime($r['tgl_surat'])) ?><br>
                    Tgl Catat: <?= date('d/m/Y', strtotime($r['tgl_catat'])) ?>
                  </small>
                </td>
                <td>
                  <strong><?= e($r['pengirim_tujuan']) ?></strong>
                  <small style="display:block; color:var(--text-muted);">Sifat: <?= e($r['sifat']) ?></small>
                </td>
                <td>
                  <strong><?= e($r['perihal']) ?></strong>
                  <?php if (!empty($r['disposisi_ket'])): ?>
                    <small style="display:block; color:var(--text-muted); margin-top:3px;">
                      Ket/Disposisi: <?= e($r['disposisi_ket']) ?>
                    </small>
                  <?php endif; ?>
                </td>
                <td>
                  <i class="fa-solid fa-location-dot" style="color:var(--gold-main);"></i>
                  <?= e($r['lokasi_fisik'] ?: '-') ?>
                </td>
                <td>
                  <div class="aksi">
                    <?php if (!empty($r['nama_file'])): ?>
                      <a class="aksi-btn unduh" href="surat.php?unduh=<?= (int)$r['id'] ?>" title="Unduh Scan Surat">
                        <i class="fa-solid fa-download"></i> Unduh
                      </a>
                    <?php endif; ?>
                    <a class="aksi-btn ubah" href="surat_form.php?id=<?= (int)$r['id'] ?>">
                      <i class="fa-regular fa-pen-to-square"></i> Ubah
                    </a>
                    <form method="post" action="surat.php" style="margin:0;" onsubmit="return confirm('Hapus arsip surat ini secara permanen?')">
                      <input type="hidden" name="csrf" value="<?= csrf() ?>">
                      <input type="hidden" name="hapus_surat" value="<?= (int)$r['id'] ?>">
                      <button type="submit" class="aksi-btn hapus"><i class="fa-regular fa-trash-can"></i> Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($halaman > 1): ?>
    <nav class="hal" aria-label="Navigasi halaman">
      <?php for ($i = 1; $i <= $halaman; $i++):
        $qs = http_build_query([
          'q'     => $q,
          'jenis' => $jenis,
          'bulan' => $bulan ?: '',
          'tahun' => $tahun ?: '',
          'hal'   => $i,
        ]);
      ?>
        <a href="?<?= e($qs) ?>" class="<?= $i === $hal ? 'aktif' : '' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
</div>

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