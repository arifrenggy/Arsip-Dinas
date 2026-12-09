<?php
require_once 'config.php';

if (!function_exists('logo_tut_wuri')) {
  function logo_tut_wuri(string $class = 'logo-tut-wuri-img'): string {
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
    $encodedSrc = str_replace(' ', '%20', $src);
    return '<img class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '" src="' . htmlspecialchars($encodedSrc, ENT_QUOTES, 'UTF-8') . '" alt="Logo Tut Wuri Handayani">';
  }
}

// Jika belum login, arahkan ke dashboard.php terlebih dahulu
if (empty($_SESSION['uid'])) {
  header('Location: dashboard.php');
  exit;
}

wajib_login();

$nama_bulan = [
  1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
  5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
  9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

// Daftar Pilihan Sifat & Diteruskan Kepada Sdr. (selaras dengan form.php)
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

// Deteksi kolom tabel berkas agar aman baik sebelum maupun sesudah migrasi kolom baru
$kolomTabel = $pdo->query('SHOW COLUMNS FROM berkas')->fetchAll(PDO::FETCH_COLUMN);
$hasCol = array_flip($kolomTabel);

$exprSuratDari   = isset($hasCol['surat_dari']) ? "COALESCE(NULLIF(surat_dari, ''), judul, '')" : "COALESCE(judul, '')";
$exprNomorSurat  = isset($hasCol['nomor_surat']) ? "COALESCE(NULLIF(nomor_surat, ''), nomor, '')" : "COALESCE(nomor, '')";
$exprTglSurat    = isset($hasCol['tanggal_surat']) ? "NULLIF(tanggal_surat, '0000-00-00')" : "NULL";
$exprHal         = isset($hasCol['hal']) ? "COALESCE(NULLIF(hal, ''), keterangan, '')" : "COALESCE(keterangan, '')";
$exprDiterimaTgl = isset($hasCol['diterima_tanggal']) ? "NULLIF(diterima_tanggal, '0000-00-00')" : "NULL";
$exprNoAgenda    = isset($hasCol['nomor_agenda']) ? "COALESCE(nomor_agenda, '')" : "''";
$exprSifat       = isset($hasCol['sifat']) ? "COALESCE(NULLIF(sifat, ''), kategori, '')" : "COALESCE(kategori, '')";
$exprDiteruskan  = isset($hasCol['diteruskan_kepada']) ? "COALESCE(NULLIF(diteruskan_kepada, ''), lokasi_fisik, '')" : "COALESCE(lokasi_fisik, '')";

// Patokan tanggal rekap: utamakan diterima_tanggal, lalu tanggal_surat
$exprTglPatokan = ($exprDiterimaTgl !== "NULL" && $exprTglSurat !== "NULL")
  ? "COALESCE({$exprDiterimaTgl}, {$exprTglSurat})"
  : ($exprDiterimaTgl !== "NULL" ? $exprDiterimaTgl : $exprTglSurat);

$exprTahun = ($exprTglPatokan !== "NULL")
  ? "COALESCE(YEAR({$exprTglPatokan}), tahun)"
  : "tahun";

$exprBulan = ($exprTglPatokan !== "NULL")
  ? "MONTH({$exprTglPatokan})"
  : "NULL";

$q          = trim($_GET['q'] ?? '');
$sifat      = trim($_GET['sifat'] ?? '');
$diteruskan = trim($_GET['diteruskan'] ?? '');
$thn        = (int)($_GET['tahun'] ?? 0);
$bln        = (int)($_GET['bulan'] ?? 0);
$exportMode = trim($_GET['export'] ?? ''); // 'cetak' atau 'excel'
$hal        = max(1, (int)($_GET['hal'] ?? 1));
$per        = 20;

$w = [];
$p = [];

if ($q !== '') {
  foreach (preg_split('/\s+/', $q) as $i => $kata) {
    if ($kata === '') continue;
    $w[] = "(
      {$exprSuratDari} LIKE :k{$i} OR
      {$exprNomorSurat} LIKE :k{$i} OR
      {$exprHal} LIKE :k{$i} OR
      {$exprNoAgenda} LIKE :k{$i} OR
      {$exprSifat} LIKE :k{$i} OR
      {$exprDiteruskan} LIKE :k{$i} OR
      COALESCE(keterangan, '') LIKE :k{$i} OR
      COALESCE(nama_asli, '') LIKE :k{$i}
    )";
    $p[":k{$i}"] = '%' . $kata . '%';
  }
}
if ($sifat !== '') {
  $w[] = "{$exprSifat} = :sifat";
  $p[':sifat'] = $sifat;
}
if ($diteruskan !== '') {
  $w[] = "{$exprDiteruskan} = :diteruskan";
  $p[':diteruskan'] = $diteruskan;
}
if ($thn > 0) {
  $w[] = "{$exprTahun} = :thn";
  $p[':thn'] = $thn;
}
if ($bln >= 1 && $bln <= 12 && $exprBulan !== "NULL") {
  $w[] = "{$exprBulan} = :bln";
  $p[':bln'] = $bln;
}

$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';

function format_tgl_id(?string $tgl): string {
  if (!$tgl || $tgl === '0000-00-00') return '-';
  $ts = strtotime($tgl);
  return $ts ? date('d/m/Y', $ts) : e($tgl);
}

// =========================================================================
// HANDLER LANGSUNG UNTUK CETAK / PDF & UNDUH EXCEL (BEBAS 404 NOT FOUND)
// =========================================================================
if ($exportMode === 'cetak' || $exportMode === 'excel') {
  $stmtExport = $pdo->prepare("SELECT * FROM berkas $where ORDER BY id ASC");
  $stmtExport->execute($p);
  $exportRows = $stmtExport->fetchAll();

  $labelBulan   = ($bln >= 1 && $bln <= 12) ? $nama_bulan[$bln] : 'Semua_Bulan';
  $labelTahun   = ($thn > 0) ? (string)$thn : 'Semua_Tahun';
  $periodeJudul = trim((($bln >= 1 && $bln <= 12) ? $nama_bulan[$bln] . ' ' : 'Semua Bulan ') . ($thn > 0 ? $thn : ''));
  $namaFilePdf  = "Rekap_Surat_{$labelBulan}_{$labelTahun}.pdf";

  if ($exportMode === 'excel') {
    $filename = "Rekap_Surat_{$labelBulan}_{$labelTahun}.xls";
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
        <tr><td colspan="10" class="judul">REKAPITULASI AGENDA &amp; DISPOSISI SURAT &mdash; DINAS PENDIDIKAN KAB. SUMBA TIMUR</td></tr>
        <tr><td colspan="10" class="subjudul">Periode: <?= htmlspecialchars($periodeJudul, ENT_QUOTES, 'UTF-8') ?> | Total Berkas: <?= count($exportRows) ?> | Diunduh: <?= date('d/m/Y H:i') ?></td></tr>
        <thead>
          <tr>
            <th>No</th>
            <th>Surat Dari</th>
            <th>Nomor Surat</th>
            <th>Tanggal Surat</th>
            <th>Hal</th>
            <th>Diterima Tanggal</th>
            <th>Nomor Agenda</th>
            <th>Sifat</th>
            <th>Diteruskan Kepada Sdr.</th>
            <th>Catatan / Isi Disposisi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$exportRows): ?>
            <tr><td colspan="10" style="text-align:center;">Tidak ada data surat pada periode ini.</td></tr>
          <?php else: ?>
            <?php foreach ($exportRows as $i => $r):
              $valSuratDari   = ($r['surat_dari'] ?? '') !== '' ? $r['surat_dari'] : ($r['judul'] ?? '-');
              $valNomorSurat  = ($r['nomor_surat'] ?? '') !== '' ? $r['nomor_surat'] : ($r['nomor'] ?? '-');
              $valTglSurat    = format_tgl_id($r['tanggal_surat'] ?? null);
              $valHal         = ($r['hal'] ?? '') !== '' ? $r['hal'] : ($r['keterangan'] ?? '-');
              $valDiterimaTgl = format_tgl_id($r['diterima_tanggal'] ?? null);
              $valNoAgenda    = ($r['nomor_agenda'] ?? '') !== '' ? $r['nomor_agenda'] : '-';
              $valSifat       = ($r['sifat'] ?? '') !== '' ? $r['sifat'] : ($r['kategori'] ?? 'Segera');
              $valDiteruskan  = ($r['diteruskan_kepada'] ?? '') !== '' ? $r['diteruskan_kepada'] : ($r['lokasi_fisik'] ?? '-');
              $valKeterangan  = (string)($r['keterangan'] ?? '-');
            ?>
              <tr>
                <td style="text-align:center;"><?= $i + 1 ?></td>
                <td><?= htmlspecialchars((string)$valSuratDari, ENT_QUOTES, 'UTF-8') ?></td>
                <td class="text-str"><?= htmlspecialchars((string)$valNomorSurat, ENT_QUOTES, 'UTF-8') ?></td>
                <td class="text-str" style="text-align:center;"><?= htmlspecialchars($valTglSurat, ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)$valHal, ENT_QUOTES, 'UTF-8') ?></td>
                <td class="text-str" style="text-align:center;"><?= htmlspecialchars($valDiterimaTgl, ENT_QUOTES, 'UTF-8') ?></td>
                <td class="text-str"><?= htmlspecialchars((string)$valNoAgenda, ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)$valSifat, ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)$valDiteruskan, ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($valKeterangan, ENT_QUOTES, 'UTF-8') ?></td>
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
    <title>Rekap Agenda &amp; Disposisi Surat - <?= htmlspecialchars($periodeJudul, ENT_QUOTES, 'UTF-8') ?></title>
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
        <a class="btn btn-sec" href="index.php">Kembali ke Arsip</a>
      </div>
    </div>

    <div class="kertas-pdf" id="dokumenRekap">
      <div class="kop">
        <h2>Pemerintah Kabupaten Sumba Timur</h2>
        <h3>Dinas Pendidikan, Kepemudaan dan Olahraga</h3>
        <p>Rekapitulasi Buku Agenda &amp; Lembar Disposisi Surat</p>
      </div>

      <div class="judul-rekap">
        <h4>Rekapan Agenda Surat &mdash; Periode: <?= htmlspecialchars($periodeJudul, ENT_QUOTES, 'UTF-8') ?></h4>
        <span>Total Surat: <?= count($exportRows) ?> berkas &bull; Dicetak pada: <?= date('d/m/Y H:i') ?></span>
      </div>

      <table>
        <thead>
          <tr>
            <th style="width:28px;">No</th>
            <th>Surat Dari</th>
            <th>Nomor Surat</th>
            <th style="width:74px;">Tgl Surat</th>
            <th>Hal</th>
            <th style="width:74px;">Diterima Tgl</th>
            <th style="width:82px;">No. Agenda</th>
            <th style="width:78px;">Sifat</th>
            <th>Diteruskan Kepada Sdr.</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$exportRows): ?>
            <tr><td colspan="9" style="text-align:center; padding:14px;">Tidak ada data surat pada periode ini.</td></tr>
          <?php else: ?>
            <?php foreach ($exportRows as $i => $r):
              $valSuratDari   = ($r['surat_dari'] ?? '') !== '' ? $r['surat_dari'] : ($r['judul'] ?? '-');
              $valNomorSurat  = ($r['nomor_surat'] ?? '') !== '' ? $r['nomor_surat'] : ($r['nomor'] ?? '-');
              $valTglSurat    = format_tgl_id($r['tanggal_surat'] ?? null);
              $valHal         = ($r['hal'] ?? '') !== '' ? $r['hal'] : ($r['keterangan'] ?? '-');
              $valDiterimaTgl = format_tgl_id($r['diterima_tanggal'] ?? null);
              $valNoAgenda    = ($r['nomor_agenda'] ?? '') !== '' ? $r['nomor_agenda'] : '-';
              $valSifat       = ($r['sifat'] ?? '') !== '' ? $r['sifat'] : ($r['kategori'] ?? 'Segera');
              $valDiteruskan  = ($r['diteruskan_kepada'] ?? '') !== '' ? $r['diteruskan_kepada'] : ($r['lokasi_fisik'] ?? '-');
            ?>
              <tr>
                <td style="text-align:center;"><?= $i + 1 ?></td>
                <td><?= htmlspecialchars((string)$valSuratDari, ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)$valNomorSurat, ENT_QUOTES, 'UTF-8') ?></td>
                <td style="white-space:nowrap; text-align:center;"><?= htmlspecialchars($valTglSurat, ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)$valHal, ENT_QUOTES, 'UTF-8') ?></td>
                <td style="white-space:nowrap; text-align:center;"><?= htmlspecialchars($valDiterimaTgl, ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)$valNoAgenda, ENT_QUOTES, 'UTF-8') ?></td>
                <td style="text-align:center;"><?= htmlspecialchars((string)$valSifat, ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)$valDiteruskan, ENT_QUOTES, 'UTF-8') ?></td>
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
// HALAMAN UTAMA ARSIP
// =========================================================================
$c = $pdo->prepare("SELECT COUNT(*) FROM berkas $where");
$c->execute($p);
$total = (int)$c->fetchColumn();
$halaman = max(1, (int)ceil($total / $per));
if ($hal > $halaman) $hal = $halaman;
$offset = ($hal - 1) * $per;

$total_semua = (int)$pdo->query('SELECT COUNT(*) FROM berkas')->fetchColumn();

$s = $pdo->prepare("SELECT * FROM berkas $where ORDER BY id DESC LIMIT :limit OFFSET :offset");
foreach ($p as $key => $val) {
  $s->bindValue($key, $val, PDO::PARAM_STR);
}
$s->bindValue(':limit', $per, PDO::PARAM_INT);
$s->bindValue(':offset', $offset, PDO::PARAM_INT);
$s->execute();
$rows = $s->fetchAll();

$tahun_list = $pdo->query("SELECT DISTINCT {$exprTahun} AS thn FROM berkas WHERE {$exprTahun} IS NOT NULL ORDER BY thn DESC")->fetchAll(PDO::FETCH_COLUMN);

function tandai(string $teks, string $q): string {
  if ($q === '') return e($teks);
  $terms = array_filter(preg_split('/\s+/', $q), fn($k) => $k !== '');
  if (!$terms) return e($teks);

  usort($terms, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
  $pattern = '/(' . implode('|', array_map(fn($k) => preg_quote($k, '/'), $terms)) . ')/iu';

  $parts = preg_split($pattern, $teks, -1, PREG_SPLIT_DELIM_CAPTURE);
  if ($parts === false) return e($teks);

  $out = '';
  foreach ($parts as $idx => $part) {
    $out .= ($idx % 2 === 1 && $part !== '')
      ? '<mark class="sorot-kata">' . e($part) . '</mark>'
      : e($part);
  }
  return $out;
}

function kelas_badge_sifat(string $sifat): string {
  $s = mb_strtolower(trim($sifat));
  if ($s === 'sangat segera') return 'badge-sifat sangat-segera';
  if ($s === 'rahasia') return 'badge-sifat rahasia';
  return 'badge-sifat segera';
}

head('Agenda & Disposisi Surat - Admin Dinas Pendidikan');
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
  :root {
    --bg-canvas: #f1f6f3;
    --bg-soft: #f8fafc;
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
    --danger-text: #b91c1c;
    --shadow-card: 0 10px 30px rgba(6, 95, 70, 0.06);
    --shadow-hover: 0 18px 38px rgba(6, 95, 70, 0.13);
  }

  body {
    overflow-x: hidden;
    background: var(--bg-canvas);
  }

  body > header > *:last-child:not(:first-child),
  body > header nav,
  body > header .user,
  body > header .kanan,
  body > .topbar > *:last-child:not(:first-child),
  body > .header > *:last-child:not(:first-child) {
    display: none !important;
  }

  .bg-disdik-backdrop {
    position: fixed;
    inset: 0;
    pointer-events: none;
    z-index: -2;
    overflow: hidden;
    background: linear-gradient(155deg, #d1fae5 0%, #f1f6f3 50%, #fef3c7 100%);
  }

  .bg-disdik-photo {
    position: absolute;
    inset: -24px;
    width: calc(100% + 48px);
    height: calc(100% + 48px);
    object-fit: cover;
    object-position: center;
    opacity: 0.22;
    filter: saturate(1.1) contrast(1.04) brightness(1);
    animation: bgPhotoBreath 8.5s ease-in-out infinite;
    transition: opacity 0.4s ease;
  }

  .bg-disdik-photo.is-broken { display: none; }

  .bg-disdik-tint {
    position: absolute;
    inset: 0;
    background:
      linear-gradient(180deg, rgba(241, 246, 243, 0.52) 0%, rgba(236, 253, 245, 0.62) 55%, rgba(241, 246, 243, 0.72) 100%),
      radial-gradient(circle at 12% 10%, rgba(16, 185, 129, 0.12) 0%, transparent 40%),
      radial-gradient(circle at 88% 18%, rgba(217, 119, 6, 0.1) 0%, transparent 38%);
  }

  @keyframes bgPhotoBreath {
    0%, 100% { opacity: 0.12; filter: saturate(0.95) brightness(0.82); transform: scale(1); }
    45%      { opacity: 0.46; filter: saturate(1.22) brightness(1.14); transform: scale(1.045); }
    70%      { opacity: 0.42; filter: saturate(1.18) brightness(1.1);  transform: scale(1.055); }
  }

  .green-orbs-container {
    position: fixed;
    inset: 0;
    pointer-events: none;
    z-index: 0;
    overflow: hidden;
  }

  .green-orb {
    position: absolute;
    bottom: -80px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(16, 185, 129, 0.65) 0%, rgba(5, 150, 105, 0.34) 55%, rgba(6, 95, 70, 0) 82%);
    box-shadow: 0 0 20px rgba(16, 185, 129, 0.42), inset 0 0 14px rgba(255, 255, 255, 0.55);
    backdrop-filter: blur(2px);
    animation: orbFloatUp linear infinite, orbGlowPulse 2.5s ease-in-out infinite alternate;
  }

  @keyframes orbFloatUp {
    0%   { transform: translateY(0) translateX(0) scale(0.6); opacity: 0; }
    15%  { opacity: 0.8; }
    50%  { transform: translateY(-50vh) translateX(30px) scale(1.1); }
    85%  { opacity: 0.8; }
    100% { transform: translateY(-110vh) translateX(-20px) scale(1.3); opacity: 0; }
  }

  @keyframes orbGlowPulse {
    0%   { filter: drop-shadow(0 0 6px rgba(16, 185, 129, 0.35)); }
    100% { filter: drop-shadow(0 0 20px rgba(52, 211, 153, 0.85)); }
  }

  .arsip-shell {
    position: relative;
    z-index: 1;
    max-width: 1420px;
    margin: 24px auto 48px;
    padding: 0 18px;
  }

  .hero-arsip {
    position: relative;
    overflow: hidden;
    background: linear-gradient(125deg, var(--emerald-dark) 0%, var(--emerald-main) 58%, #0f766e 100%);
    color: #ffffff;
    border-radius: 22px;
    padding: 26px 30px;
    box-shadow: 0 18px 40px rgba(6, 78, 59, 0.22);
    margin-bottom: 20px;
  }

  .hero-arsip::before {
    content: '';
    position: absolute;
    width: 260px;
    height: 260px;
    right: -60px;
    top: -80px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(251, 191, 36, 0.25), transparent 70%);
    animation: heroPulse 5s ease-in-out infinite alternate;
  }

  .hero-arsip::after {
    content: '';
    position: absolute;
    left: 0;
    bottom: 0;
    width: 100%;
    height: 4px;
    background: linear-gradient(90deg, var(--gold-main), #fbbf24, var(--emerald-bright), var(--gold-main));
    background-size: 250% 100%;
    animation: shimmerBar 6s linear infinite;
  }

  @keyframes shimmerBar {
    0%   { background-position: 0% 50%; }
    100% { background-position: 250% 50%; }
  }

  @keyframes heroPulse {
    0%   { transform: scale(0.95); opacity: 0.7; }
    100% { transform: scale(1.12); opacity: 1; }
  }

  .hero-top {
    position: relative;
    z-index: 1;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
  }

  .hero-brand {
    display: flex;
    align-items: center;
    gap: 16px;
  }

  .hero-badge-logo {
    width: 66px;
    height: 66px;
    border-radius: 16px;
    background: #ffffff;
    padding: 5px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.18);
    border: 2px solid rgba(251, 191, 36, 0.75);
    flex-shrink: 0;
  }

  .hero-badge-logo img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    display: block;
  }

  .hero-title-group h1 {
    font-size: 1.55rem;
    font-weight: 800;
    letter-spacing: -0.02em;
    margin-bottom: 4px;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
  }

  .pill-instansi {
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    background: rgba(251, 191, 36, 0.2);
    color: #fde68a;
    border: 1px solid rgba(251, 191, 36, 0.45);
    padding: 3px 10px;
    border-radius: 999px;
  }

  .hero-title-group p {
    font-size: 0.9rem;
    color: rgba(255, 255, 255, 0.85);
  }

  .hero-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
  }

  .btn-tambah-utama {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: #ffffff;
    text-decoration: none;
    font-weight: 700;
    font-size: 0.92rem;
    padding: 11px 18px;
    border-radius: 12px;
    box-shadow: 0 8px 20px rgba(217, 119, 6, 0.35);
    transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
  }

  .btn-tambah-utama:hover {
    transform: translateY(-2px);
    filter: brightness(1.05);
    box-shadow: 0 12px 24px rgba(217, 119, 6, 0.45);
  }

  .btn-surat-utama {
    background: linear-gradient(135deg, #0284c7, #0369a1);
    box-shadow: 0 8px 20px rgba(3, 105, 161, 0.35);
  }

  .btn-surat-utama:hover {
    box-shadow: 0 12px 24px rgba(3, 105, 161, 0.45);
  }

  .logout-inline-form { margin: 0; }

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
    font-size: 0.9rem;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 8px 18px rgba(0, 0, 0, 0.16);
    transition: transform 0.22s ease, background-color 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;
  }

  .btn-keluar-keren::before {
    content: '';
    position: absolute;
    top: 0;
    left: -110%;
    width: 65%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.35), transparent);
    transform: skewX(-20deg);
    transition: left 0.45s ease;
  }

  .btn-keluar-keren:hover {
    transform: translateY(-2px);
    background: rgba(220, 38, 38, 0.88);
    border-color: #fca5a5;
    box-shadow: 0 12px 24px rgba(220, 38, 38, 0.35);
  }

  .btn-keluar-keren:hover::before { left: 140%; }
  .btn-keluar-keren i { transition: transform 0.22s ease; }
  .btn-keluar-keren:hover i { transform: translateX(3px); }

  .stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 14px;
    margin-bottom: 18px;
  }

  .stat-card {
    position: relative;
    overflow: hidden;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(8px);
    border: 1px solid var(--border-subtle);
    border-radius: 16px;
    padding: 16px 18px;
    box-shadow: var(--shadow-card);
    display: flex;
    align-items: center;
    gap: 14px;
    transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
  }

  .stat-card::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(240px circle at var(--mx, 50%) var(--my, 50%), rgba(16, 185, 129, 0.12), transparent 70%);
    opacity: 0;
    transition: opacity 0.25s ease;
    pointer-events: none;
  }

  .stat-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--shadow-hover);
    border-color: rgba(16, 185, 129, 0.45);
  }

  .stat-card:hover::before { opacity: 1; }

  .stat-icon {
    width: 46px;
    height: 46px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
    flex-shrink: 0;
    background: #e0f2fe;
    color: #0369a1;
  }

  .stat-label {
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.04em;
  }

  .stat-value {
    font-size: 1.4rem;
    font-weight: 800;
    color: var(--text-primary);
    line-height: 1.2;
    margin-top: 2px;
  }

  .search-logo-stage {
    position: relative;
    margin-bottom: 12px;
    min-height: 54px;
    display: flex;
    align-items: center;
    pointer-events: none;
    overflow: visible;
  }

  .search-rise-badge {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    background: linear-gradient(120deg, #ffffff 0%, #ecfdf5 65%, #fef3c7 100%);
    border: 1.5px solid rgba(16, 185, 129, 0.45);
    box-shadow: 0 14px 30px rgba(6, 95, 70, 0.18), 0 0 22px rgba(16, 185, 129, 0.25);
    padding: 7px 16px 7px 8px;
    border-radius: 999px;
    opacity: 0;
    transform: translateY(42px) scale(0.86);
    animation: logoRiseUp 0.95s cubic-bezier(0.22, 1, 0.36, 1) 0.12s forwards;
    position: relative;
    overflow: hidden;
  }

  .search-rise-badge::after {
    content: '';
    position: absolute;
    top: 0;
    left: -120%;
    width: 70%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.85), transparent);
    transform: skewX(-22deg);
    animation: badgeShine 1.4s ease 0.55s forwards;
  }

  .search-rise-badge.is-triggering {
    animation: logoSearchPulseRise 0.75s cubic-bezier(0.22, 1, 0.36, 1) forwards;
  }

  .search-logo-orbit {
    position: relative;
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 3px;
    box-shadow: 0 4px 12px rgba(6, 95, 70, 0.15);
    flex-shrink: 0;
  }

  .search-logo-orbit::before {
    content: '';
    position: absolute;
    inset: -3px;
    border-radius: 50%;
    border: 2.5px dashed var(--gold-main);
    animation: searchRingSpin 7s linear infinite;
  }

  .search-logo-orbit img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    position: relative;
    z-index: 1;
  }

  .search-lens-pill {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--emerald-main), var(--emerald-bright));
    color: #ffffff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.78rem;
    box-shadow: 0 4px 10px rgba(16, 185, 129, 0.35);
    animation: lensBob 2.2s ease-in-out infinite;
  }

  .search-rise-text {
    display: flex;
    flex-direction: column;
    line-height: 1.2;
  }

  .search-rise-title {
    font-size: 0.82rem;
    font-weight: 800;
    color: var(--emerald-dark);
  }

  .search-rise-sub {
    font-size: 0.72rem;
    font-weight: 600;
    color: var(--text-muted);
  }

  @keyframes logoRiseUp {
    0%   { opacity: 0; transform: translateY(48px) scale(0.84); filter: blur(4px); }
    65%  { opacity: 1; transform: translateY(-5px) scale(1.03); filter: blur(0); }
    100% { opacity: 1; transform: translateY(0) scale(1); filter: blur(0); }
  }

  @keyframes logoSearchPulseRise {
    0%   { opacity: 0.7; transform: translateY(24px) scale(0.92); }
    60%  { opacity: 1; transform: translateY(-4px) scale(1.03); }
    100% { opacity: 1; transform: translateY(0) scale(1); }
  }

  @keyframes badgeShine {
    0%   { left: -120%; }
    100% { left: 150%; }
  }

  @keyframes searchRingSpin {
    0%   { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }

  @keyframes lensBob {
    0%, 100% { transform: translateY(0) scale(1); }
    50%      { transform: translateY(-2px) scale(1.08); }
  }

  .filter-panel {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border: 1px solid var(--border-subtle);
    border-radius: 18px;
    padding: 16px 18px;
    box-shadow: var(--shadow-card);
    margin-bottom: 18px;
  }

  form.cari {
    display: grid;
    grid-template-columns: 1fr 165px 215px 145px 125px auto;
    gap: 10px;
    align-items: center;
  }

  .cari-input-wrap {
    position: relative;
    display: flex;
    align-items: center;
  }

  .cari-input-wrap i.fa-magnifying-glass {
    position: absolute;
    left: 14px;
    color: var(--text-muted);
    pointer-events: none;
  }

  .cari-input-wrap input[type="search"] {
    width: 100%;
    padding: 11px 42px 11px 38px;
    border: 1px solid var(--border-subtle);
    border-radius: 12px;
    font-size: 0.95rem;
    background: var(--bg-soft);
    color: var(--text-primary);
    transition: all 0.2s ease;
  }

  .cari-input-wrap input[type="search"]:focus {
    outline: none;
    background: #ffffff;
    border-color: var(--emerald-bright);
    box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.14);
  }

  .kbd-hint {
    position: absolute;
    right: 10px;
    font-size: 0.72rem;
    font-weight: 700;
    color: var(--text-muted);
    background: #ffffff;
    border: 1px solid var(--border-subtle);
    padding: 2px 7px;
    border-radius: 6px;
    pointer-events: none;
  }

  form.cari select {
    padding: 11px 12px;
    border: 1px solid var(--border-subtle);
    border-radius: 12px;
    font-size: 0.9rem;
    background: var(--bg-soft);
    color: var(--text-primary);
    cursor: pointer;
    transition: all 0.2s ease;
  }

  form.cari select:focus {
    outline: none;
    background: #ffffff;
    border-color: var(--emerald-bright);
    box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.14);
  }

  .btn-reset {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 11px 14px;
    border-radius: 12px;
    border: 1px solid var(--border-subtle);
    background: #ffffff;
    color: var(--text-secondary);
    text-decoration: none;
    font-size: 0.88rem;
    font-weight: 600;
    transition: all 0.2s ease;
  }

  .btn-reset:hover {
    border-color: var(--gold-main);
    color: var(--gold-main);
    background: #fffbeb;
  }

  .atas {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 14px;
    padding: 0 4px;
  }

  .info-hasil {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    font-size: 0.92rem;
    color: var(--text-secondary);
  }

  .info-hasil strong {
    color: var(--emerald-main);
    font-weight: 800;
  }

  .chip-filter {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: var(--emerald-tint);
    color: var(--emerald-main);
    border: 1px solid rgba(6, 95, 70, 0.2);
    font-size: 0.78rem;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 999px;
  }

  .toolbar-kanan {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }

  .btn-export-bar {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 12px;
    border-radius: 10px;
    font-size: 0.82rem;
    font-weight: 700;
    text-decoration: none;
    background: var(--emerald-main);
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(6, 95, 70, 0.22);
    transition: transform 0.18s ease, filter 0.18s ease;
  }

  .btn-export-bar:hover {
    transform: translateY(-1px);
    filter: brightness(1.06);
  }

  .btn-export-bar.pdf {
    background: #b45309;
    box-shadow: 0 4px 12px rgba(180, 83, 9, 0.22);
  }

  .view-switcher {
    display: inline-flex;
    background: #ffffff;
    border: 1px solid var(--border-subtle);
    border-radius: 11px;
    padding: 3px;
    gap: 3px;
  }

  .view-btn {
    border: none;
    background: transparent;
    color: var(--text-muted);
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 0.84rem;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s ease;
  }

  .view-btn.aktif {
    background: var(--emerald-main);
    color: #ffffff;
    box-shadow: 0 3px 10px rgba(6, 95, 70, 0.25);
  }

  mark.sorot-kata {
    background: linear-gradient(120deg, #fef08a 0%, #fde047 100%);
    color: #1e293b;
    padding: 1px 4px;
    border-radius: 4px;
    font-weight: 700;
    box-shadow: 0 1px 0 rgba(217, 119, 6, 0.35);
  }

  .tabel-wrap {
    background: rgba(255, 255, 255, 0.96);
    backdrop-filter: blur(8px);
    border: 1px solid var(--border-subtle);
    border-radius: 18px;
    box-shadow: var(--shadow-card);
    overflow: hidden;
  }

  .tabel-scroll { overflow-x: auto; }

  table.data-berkas {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
  }

  table.data-berkas thead th {
    background: #f8fafc;
    color: var(--text-secondary);
    font-size: 0.76rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 14px 12px;
    border-bottom: 1px solid var(--border-subtle);
    white-space: nowrap;
  }

  table.data-berkas thead th.th-aksi {
    text-align: right;
  }

  table.data-berkas tbody tr {
    border-bottom: 1px solid #f1f5f9;
    transition: background-color 0.2s ease, transform 0.2s ease;
    animation: rowFadeIn 0.4s ease both;
  }

  @keyframes rowFadeIn {
    from { opacity: 0; transform: translateY(8px); }
    to   { opacity: 1; transform: translateY(0); }
  }

  table.data-berkas tbody tr:hover { background: #f6fcf9; }

  table.data-berkas tbody td {
    padding: 13px 12px;
    vertical-align: top;
    font-size: 0.88rem;
    color: var(--text-primary);
  }

  .nomor-box {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.81rem;
    font-weight: 700;
    color: var(--emerald-dark);
    background: var(--emerald-tint);
    padding: 4px 8px;
    border-radius: 8px;
    border: 1px solid rgba(6, 95, 70, 0.15);
    white-space: nowrap;
  }

  .agenda-box {
    display: inline-block;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.81rem;
    font-weight: 700;
    color: #92400e;
    background: var(--gold-light);
    padding: 4px 8px;
    border-radius: 8px;
    border: 1px solid rgba(217, 119, 6, 0.22);
    white-space: nowrap;
  }

  .btn-salin {
    border: none;
    background: transparent;
    color: var(--text-muted);
    cursor: pointer;
    padding: 2px 4px;
    border-radius: 5px;
    transition: color 0.2s ease, background 0.2s ease;
  }

  .btn-salin:hover {
    color: var(--emerald-main);
    background: rgba(16, 185, 129, 0.15);
  }

  .surat-dari-cell strong {
    display: block;
    font-size: 0.92rem;
    font-weight: 700;
    color: var(--text-primary);
  }

  .hal-cell {
    max-width: 240px;
    line-height: 1.45;
    color: var(--text-primary);
    font-weight: 500;
  }

  .hal-cell small {
    display: block;
    margin-top: 3px;
    font-size: 0.78rem;
    color: var(--text-muted);
  }

  .tgl-cell {
    white-space: nowrap;
    font-size: 0.84rem;
    color: var(--text-secondary);
    font-weight: 600;
  }

  .badge-sifat {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 0.76rem;
    font-weight: 700;
    white-space: nowrap;
  }
  .badge-sifat.segera {
    background: #e0f2fe;
    color: #0369a1;
  }
  .badge-sifat.sangat-segera {
    background: #fef3c7;
    color: #b45309;
  }
  .badge-sifat.rahasia {
    background: #fee2e2;
    color: #b91c1c;
  }

  .diteruskan-teks {
    display: inline-flex;
    align-items: flex-start;
    gap: 6px;
    font-size: 0.84rem;
    font-weight: 600;
    color: var(--emerald-dark);
  }

  .diteruskan-teks i {
    color: var(--emerald-bright);
    margin-top: 3px;
  }

  .aksi {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 6px;
    flex-wrap: wrap;
  }

  .aksi-kartu {
    margin-top: 12px;
    justify-content: flex-start;
  }

  .aksi-btn, .aksi form { margin: 0; }

  .aksi-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 10px;
    border-radius: 8px;
    font-size: 0.78rem;
    font-weight: 700;
    text-decoration: none;
    border: 1px solid transparent;
    cursor: pointer;
    transition: all 0.18s ease;
    background: #f8fafc;
    color: var(--text-secondary);
  }

  .aksi-btn:hover { transform: translateY(-1px); }

  .aksi-btn.unduh {
    border-color: rgba(6, 95, 70, 0.25);
    color: var(--emerald-main);
    background: var(--emerald-tint);
  }

  .aksi-btn.unduh:hover {
    background: var(--emerald-main);
    color: #ffffff;
  }

  .aksi-btn.ubah:hover {
    border-color: var(--gold-main);
    color: #b45309;
    background: #fffbeb;
  }

  .aksi-btn.hapus {
    border-color: #fecaca;
    color: var(--danger-text);
    background: #fff5f5;
  }

  .aksi-btn.hapus:hover {
    background: #dc2626;
    color: #ffffff;
    border-color: #dc2626;
  }

  .grid-berkas {
    display: none;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 16px;
  }

  .grid-berkas.aktif { display: grid; }
  .tabel-wrap.tersembunyi { display: none; }

  .kartu-berkas {
    background: rgba(255, 255, 255, 0.96);
    backdrop-filter: blur(8px);
    border: 1px solid var(--border-subtle);
    border-radius: 18px;
    padding: 18px;
    box-shadow: var(--shadow-card);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 14px;
    transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
  }

  .kartu-berkas:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-hover);
    border-color: rgba(16, 185, 129, 0.45);
  }

  .kartu-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
  }

  .kartu-judul {
    font-size: 1rem;
    font-weight: 800;
    color: var(--text-primary);
    margin: 10px 0 6px;
  }

  .kartu-ket {
    font-size: 0.83rem;
    color: var(--text-muted);
    line-height: 1.55;
  }

  .kartu-meta {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: 0.82rem;
    color: var(--text-secondary);
    padding-top: 10px;
    border-top: 1px dashed var(--border-subtle);
  }

  .kosong-box {
    background: rgba(255, 255, 255, 0.95);
    border: 1px dashed #cbd5e1;
    border-radius: 20px;
    padding: 46px 24px;
    text-align: center;
    box-shadow: var(--shadow-card);
  }

  .kosong-box i {
    font-size: 2.4rem;
    color: var(--emerald-bright);
    margin-bottom: 12px;
  }

  .kosong-box h2 {
    font-size: 1.15rem;
    font-weight: 800;
    color: var(--text-primary);
    margin-bottom: 6px;
  }

  .kosong-box p {
    color: var(--text-muted);
    font-size: 0.92rem;
  }

  nav.hal {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
    margin-top: 24px;
  }

  nav.hal a {
    min-width: 38px;
    height: 38px;
    padding: 0 11px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    background: #ffffff;
    border: 1px solid var(--border-subtle);
    color: var(--text-secondary);
    text-decoration: none;
    font-weight: 700;
    font-size: 0.88rem;
    transition: all 0.18s ease;
  }

  nav.hal a:hover {
    border-color: var(--emerald-bright);
    color: var(--emerald-main);
    transform: translateY(-1px);
  }

  nav.hal a.aktif {
    background: linear-gradient(135deg, var(--emerald-main), var(--emerald-mid));
    color: #ffffff;
    border-color: var(--emerald-main);
    box-shadow: 0 6px 14px rgba(6, 95, 70, 0.25);
  }

  .toast-salin {
    position: fixed;
    right: 22px;
    bottom: 22px;
    background: var(--emerald-dark);
    color: #ffffff;
    padding: 12px 16px;
    border-radius: 12px;
    font-size: 0.88rem;
    font-weight: 600;
    box-shadow: 0 14px 30px rgba(6, 78, 59, 0.3);
    display: flex;
    align-items: center;
    gap: 8px;
    opacity: 0;
    transform: translateY(14px);
    pointer-events: none;
    transition: opacity 0.25s ease, transform 0.25s ease;
    z-index: 9500;
  }

  .toast-salin.show {
    opacity: 1;
    transform: translateY(0);
  }

  @media (max-width: 1120px) {
    form.cari { grid-template-columns: 1fr 1fr; }
    .cari-input-wrap { grid-column: 1 / -1; }
  }

  @media (max-width: 560px) {
    form.cari { grid-template-columns: 1fr; }
    .hero-arsip { padding: 20px; }
  }

  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
      animation-duration: 0.01ms !important;
      animation-iteration-count: 1 !important;
      transition-duration: 0.01ms !important;
    }
    .search-rise-badge { opacity: 1; transform: none; }
    .bg-disdik-photo { opacity: 0.2; transform: none; }
  }
</style>

<div class="bg-disdik-backdrop" aria-hidden="true">
  <img src="assets/logo.webp" alt="" class="bg-disdik-photo" onerror="this.classList.add('is-broken');">
  <div class="bg-disdik-tint"></div>
</div>

<div class="green-orbs-container" id="greenOrbsContainer" aria-hidden="true"></div>

<div class="arsip-shell">
  <section class="hero-arsip" aria-label="Ringkasan Arsip">
    <div class="hero-top">
      <div class="hero-brand">
        <div class="hero-badge-logo" title="Tut Wuri Handayani">
          <?= logo_tut_wuri() ?>
        </div>
        <div class="hero-title-group">
          <h1>
            Arsip &amp; Disposisi Dinas Pendidikan
            <span class="pill-instansi">Kabupaten Sumba Timur</span>
          </h1>
          <p>Pencatatan surat masuk, nomor agenda, sifat surat, dan disposisi pejabat terkait.</p>
        </div>
      </div>

      <div class="hero-actions">
        <a class="btn-tambah-utama btn-surat-utama" href="surat.php">
          <i class="fa-solid fa-envelope-open-text"></i> Surat Masuk &amp; Keluar
        </a>

        <a class="btn-tambah-utama" href="form.php">
          <i class="fa-solid fa-plus"></i> Tambah Surat / Berkas
        </a>

        <form method="post" action="logout.php" class="logout-inline-form" onsubmit="return confirm('Yakin ingin keluar dari sesi admin?')">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <button type="submit" class="btn-keluar-keren" title="Keluar dari akun admin">
            <i class="fa-solid fa-right-from-bracket"></i> Keluar
          </button>
        </form>
      </div>
    </div>
  </section>

  <section class="stats-grid" aria-label="Statistik Berkas">
    <div class="stat-card" data-spotlight>
      <div class="stat-icon"><i class="fa-solid fa-database"></i></div>
      <div>
        <div class="stat-label">Total Seluruh Surat</div>
        <div class="stat-value"><?= number_format($total_semua, 0, ',', '.') ?></div>
      </div>
    </div>
  </section>

  <div class="search-logo-stage" aria-hidden="true">
    <div class="search-rise-badge" id="searchRiseBadge">
      <div class="search-logo-orbit">
        <?= logo_tut_wuri() ?>
      </div>
      <span class="search-lens-pill"><i class="fa-solid fa-magnifying-glass"></i></span>
      <div class="search-rise-text">
        <span class="search-rise-title">Pencarian Disposisi &amp; Arsip Aktif</span>
        <span class="search-rise-sub">Dinas Pendidikan Kab. Sumba Timur</span>
      </div>
    </div>
  </div>

  <section class="filter-panel" aria-label="Pencarian dan Filter">
    <form class="cari" method="get" id="formCari">
      <div class="cari-input-wrap">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input
          type="search"
          id="inputCari"
          name="q"
          value="<?= e($q) ?>"
          placeholder="Cari surat dari, nomor surat, hal, nomor agenda, atau tujuan disposisi…"
          autofocus
        >
        <span class="kbd-hint" title="Tekan / untuk fokus">/</span>
      </div>

      <select name="sifat" id="selectSifat" aria-label="Filter Sifat Surat">
        <option value="">Semua Sifat</option>
        <?php foreach ($opsi_sifat as $sf): ?>
          <option value="<?= e($sf) ?>" <?= $sf === $sifat ? 'selected' : '' ?>><?= e($sf) ?></option>
        <?php endforeach; ?>
      </select>

      <select name="diteruskan" id="selectDiteruskan" aria-label="Filter Diteruskan Kepada Sdr">
        <option value="">Diteruskan Kepada (Semua)</option>
        <?php foreach ($opsi_diteruskan as $dt): ?>
          <option value="<?= e($dt) ?>" <?= $dt === $diteruskan ? 'selected' : '' ?>><?= e($dt) ?></option>
        <?php endforeach; ?>
      </select>

      <select name="bulan" id="selectBulan" aria-label="Filter Bulan">
        <option value="">Semua Bulan</option>
        <?php foreach ($nama_bulan as $numBln => $nmBln): ?>
          <option value="<?= $numBln ?>" <?= $numBln === $bln ? 'selected' : '' ?>><?= e($nmBln) ?></option>
        <?php endforeach; ?>
      </select>

      <select name="tahun" id="selectTahun" aria-label="Filter Tahun">
        <option value="">Semua Tahun</option>
        <?php foreach ($tahun_list as $t): ?>
          <option value="<?= (int)$t ?>" <?= (int)$t === $thn ? 'selected' : '' ?>><?= (int)$t ?></option>
        <?php endforeach; ?>
      </select>

      <?php if ($q !== '' || $sifat !== '' || $diteruskan !== '' || $bln > 0 || $thn > 0): ?>
        <a href="index.php" class="btn-reset" title="Hapus semua filter">
          <i class="fa-solid fa-rotate-left"></i> Reset
        </a>
      <?php else: ?>
        <span></span>
      <?php endif; ?>
    </form>
  </section>

  <?php
    $qsCurrentExcel = http_build_query([
      'q'          => $q,
      'sifat'      => $sifat,
      'diteruskan' => $diteruskan,
      'bulan'      => $bln ?: '',
      'tahun'      => $thn ?: '',
      'export'     => 'excel',
    ]);
    $qsCurrentCetak = http_build_query([
      'q'          => $q,
      'sifat'      => $sifat,
      'diteruskan' => $diteruskan,
      'bulan'      => $bln ?: '',
      'tahun'      => $thn ?: '',
      'export'     => 'cetak',
    ]);
  ?>

  <div class="atas">
    <div class="info-hasil">
      <p><strong><?= number_format($total, 0, ',', '.') ?></strong> surat ditemukan</p>
      <?php if ($q !== ''): ?>
        <span class="chip-filter"><i class="fa-solid fa-tag"></i> Kata kunci: "<?= e($q) ?>"</span>
      <?php endif; ?>
      <?php if ($sifat !== ''): ?>
        <span class="chip-filter"><i class="fa-solid fa-flag"></i> Sifat: <?= e($sifat) ?></span>
      <?php endif; ?>
      <?php if ($diteruskan !== ''): ?>
        <span class="chip-filter"><i class="fa-solid fa-share"></i> Sdr. <?= e($diteruskan) ?></span>
      <?php endif; ?>
      <?php if ($bln > 0 && isset($nama_bulan[$bln])): ?>
        <span class="chip-filter"><i class="fa-solid fa-calendar-days"></i> Bulan <?= e($nama_bulan[$bln]) ?></span>
      <?php endif; ?>
      <?php if ($thn > 0): ?>
        <span class="chip-filter"><i class="fa-solid fa-calendar"></i> Tahun <?= $thn ?></span>
      <?php endif; ?>
    </div>

    <?php if ($rows): ?>
      <div class="toolbar-kanan">
        <a href="?<?= e($qsCurrentExcel) ?>" class="btn-export-bar" title="Unduh rekapan data yang tampil saat ini ke Excel">
          <i class="fa-solid fa-file-excel"></i> Unduh Rekap<?= ($bln > 0 && isset($nama_bulan[$bln])) ? ' ' . e($nama_bulan[$bln]) : '' ?>
        </a>
        <a href="?<?= e($qsCurrentCetak) ?>" target="_blank" rel="noopener" class="btn-export-bar pdf" title="Cetak atau simpan PDF rekapan">
          <i class="fa-solid fa-print"></i> Cetak / PDF
        </a>

        <div class="view-switcher" role="group" aria-label="Mode tampilan berkas">
          <button type="button" class="view-btn aktif" id="btnViewTabel" data-view="tabel">
            <i class="fa-solid fa-table-list"></i> Tabel
          </button>
          <button type="button" class="view-btn" id="btnViewGrid" data-view="grid">
            <i class="fa-solid fa-grip"></i> Kartu
          </button>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <?php if (!$rows): ?>
    <div class="kosong-box">
      <i class="fa-regular fa-folder-open"></i>
      <h2>Tidak ada data surat yang cocok</h2>
      <p>Coba kata kunci lain, pilih bulan/tahun berbeda, atau hapus filter yang aktif.</p>
    </div>
  <?php else: ?>
    <div class="tabel-wrap" id="viewTabel">
      <div class="tabel-scroll">
        <table class="data-berkas">
          <thead>
            <tr>
              <th>Surat Dari</th>
              <th>Nomor Surat</th>
              <th>Tanggal Surat</th>
              <th>Hal</th>
              <th>Diterima Tanggal</th>
              <th>Nomor Agenda</th>
              <th>Sifat</th>
              <th>Diteruskan Kepada Sdr.</th>
              <th class="th-aksi">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $idx => $r):
              $valSuratDari   = (string)(($r['surat_dari'] ?? '') !== '' ? $r['surat_dari'] : ($r['judul'] ?? '-'));
              $valNomorSurat  = (string)(($r['nomor_surat'] ?? '') !== '' ? $r['nomor_surat'] : ($r['nomor'] ?? '-'));
              $valTglSurat    = format_tgl_id($r['tanggal_surat'] ?? null);
              $valHal         = (string)(($r['hal'] ?? '') !== '' ? $r['hal'] : ($r['keterangan'] ?? '-'));
              $valDiterimaTgl = format_tgl_id($r['diterima_tanggal'] ?? null);
              $valNoAgenda    = (string)(($r['nomor_agenda'] ?? '') !== '' ? $r['nomor_agenda'] : '-');
              $valSifat       = (string)(($r['sifat'] ?? '') !== '' ? $r['sifat'] : ($r['kategori'] ?? 'Segera'));
              $valDiteruskan  = (string)(($r['diteruskan_kepada'] ?? '') !== '' ? $r['diteruskan_kepada'] : ($r['lokasi_fisik'] ?? '-'));
              $valKeterangan  = (string)($r['keterangan'] ?? '');
              $rowDelay       = min($idx * 25, 350);
            ?>
              <tr style="animation-delay: <?= $rowDelay ?>ms;">
                <td class="surat-dari-cell">
                  <strong><?= tandai($valSuratDari, $q) ?></strong>
                </td>

                <td>
                  <span class="nomor-box">
                    <span><?= tandai($valNomorSurat, $q) ?></span>
                    <button
                      type="button"
                      class="btn-salin"
                      data-copy="<?= e($valNomorSurat) ?>"
                      title="Salin nomor surat"
                      aria-label="Salin nomor surat"
                    >
                      <i class="fa-regular fa-copy"></i>
                    </button>
                  </span>
                </td>

                <td class="tgl-cell">
                  <?= $valTglSurat ?>
                </td>

                <td class="hal-cell">
                  <?= tandai(mb_strimwidth($valHal, 0, 120, '…'), $q) ?>
                  <?php if ($valKeterangan !== '' && $valKeterangan !== $valHal): ?>
                    <small>Catatan: <?= tandai(mb_strimwidth($valKeterangan, 0, 90, '…'), $q) ?></small>
                  <?php endif; ?>
                </td>

                <td class="tgl-cell">
                  <?= $valDiterimaTgl ?>
                </td>

                <td>
                  <span class="agenda-box">
                    <?= tandai($valNoAgenda, $q) ?>
                  </span>
                </td>

                <td>
                  <span class="<?= kelas_badge_sifat($valSifat) ?>">
                    <?= e($valSifat) ?>
                  </span>
                </td>

                <td>
                  <span class="diteruskan-teks">
                    <i class="fa-solid fa-share"></i>
                    <span><?= tandai($valDiteruskan, $q) ?></span>
                  </span>
                </td>

                <td>
                  <div class="aksi">
                    <?php if (!empty($r['nama_file'])): ?>
                      <a class="aksi-btn unduh" href="file.php?id=<?= (int)$r['id'] ?>">
                        <i class="fa-solid fa-download"></i> Unduh
                      </a>
                    <?php endif; ?>
                    <a class="aksi-btn ubah" href="form.php?id=<?= (int)$r['id'] ?>">
                      <i class="fa-regular fa-pen-to-square"></i> Ubah
                    </a>
                    <form method="post" action="file.php" onsubmit="return confirm('Hapus arsip surat ini secara permanen?')">
                      <input type="hidden" name="csrf" value="<?= csrf() ?>">
                      <input type="hidden" name="hapus" value="<?= (int)$r['id'] ?>">
                      <button type="submit" class="aksi-btn hapus">
                        <i class="fa-regular fa-trash-can"></i> Hapus
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="grid-berkas" id="viewGrid">
      <?php foreach ($rows as $r):
        $valSuratDari   = (string)(($r['surat_dari'] ?? '') !== '' ? $r['surat_dari'] : ($r['judul'] ?? '-'));
        $valNomorSurat  = (string)(($r['nomor_surat'] ?? '') !== '' ? $r['nomor_surat'] : ($r['nomor'] ?? '-'));
        $valTglSurat    = format_tgl_id($r['tanggal_surat'] ?? null);
        $valHal         = (string)(($r['hal'] ?? '') !== '' ? $r['hal'] : ($r['keterangan'] ?? '-'));
        $valDiterimaTgl = format_tgl_id($r['diterima_tanggal'] ?? null);
        $valNoAgenda    = (string)(($r['nomor_agenda'] ?? '') !== '' ? $r['nomor_agenda'] : '-');
        $valSifat       = (string)(($r['sifat'] ?? '') !== '' ? $r['sifat'] : ($r['kategori'] ?? 'Segera'));
        $valDiteruskan  = (string)(($r['diteruskan_kepada'] ?? '') !== '' ? $r['diteruskan_kepada'] : ($r['lokasi_fisik'] ?? '-'));
      ?>
        <article class="kartu-berkas" data-spotlight>
          <div>
            <div class="kartu-top">
              <span class="nomor-box"><?= tandai($valNomorSurat, $q) ?></span>
              <span class="<?= kelas_badge_sifat($valSifat) ?>"><?= e($valSifat) ?></span>
            </div>
            <h2 class="kartu-judul">Surat Dari: <?= tandai($valSuratDari, $q) ?></h2>
            <p class="kartu-ket">
              <strong>Hal:</strong> <?= tandai(mb_strimwidth($valHal, 0, 120, '…'), $q) ?><br>
              <strong>Tanggal Surat:</strong> <?= $valTglSurat ?><br>
              <strong>Diterima Tanggal:</strong> <?= $valDiterimaTgl ?> &bull; <strong>No. Agenda:</strong> <?= tandai($valNoAgenda, $q) ?>
            </p>
          </div>

          <div>
            <div class="kartu-meta">
              <span class="diteruskan-teks">
                <i class="fa-solid fa-share"></i>
                Diteruskan Kepada: <?= tandai($valDiteruskan, $q) ?>
              </span>
            </div>

            <div class="aksi aksi-kartu">
              <?php if (!empty($r['nama_file'])): ?>
                <a class="aksi-btn unduh" href="file.php?id=<?= (int)$r['id'] ?>">
                  <i class="fa-solid fa-download"></i> Unduh
                </a>
              <?php endif; ?>
              <a class="aksi-btn ubah" href="form.php?id=<?= (int)$r['id'] ?>">
                <i class="fa-regular fa-pen-to-square"></i> Ubah
              </a>
              <form method="post" action="file.php" onsubmit="return confirm('Hapus arsip surat ini secara permanen?')">
                <input type="hidden" name="csrf" value="<?= csrf() ?>">
                <input type="hidden" name="hapus" value="<?= (int)$r['id'] ?>">
                <button type="submit" class="aksi-btn hapus">
                  <i class="fa-regular fa-trash-can"></i> Hapus
                </button>
              </form>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <?php if ($halaman > 1): ?>
      <nav class="hal" aria-label="Navigasi halaman">
        <?php for ($i = 1; $i <= $halaman; $i++):
          $qs = http_build_query([
            'q'          => $q,
            'sifat'      => $sifat,
            'diteruskan' => $diteruskan,
            'bulan'      => $bln ?: '',
            'tahun'      => $thn ?: '',
            'hal'        => $i,
          ]);
        ?>
          <a href="?<?= e($qs) ?>" class="<?= $i === $hal ? 'aktif' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</div>

<div class="toast-salin" id="toastSalin" role="status" aria-live="polite">
  <i class="fa-solid fa-circle-check"></i>
  <span id="toastPesan">Tersalin ke papan klip</span>
</div>

<script>
  (function bersihkanHeaderAtas() {
    const arsipShell = document.querySelector('.arsip-shell');
    if (!arsipShell) return;
    const namaUser = <?= json_encode($_SESSION['nama'] ?? '') ?>;
    let el = arsipShell.previousElementSibling;
    while (el) {
      if (!el.classList.contains('bg-disdik-backdrop') && !el.classList.contains('green-orbs-container')) {
        el.querySelectorAll('a, button, span, div, nav, form').forEach((child) => {
          const teks = (child.textContent || '').trim();
          if (
            child.children.length === 0 &&
            (teks === 'Administrator' || teks === 'Keluar' || teks === namaUser)
          ) {
            child.remove();
          }
        });
      }
      el = el.previousElementSibling;
    }
  })();

  const orbsContainer = document.getElementById('greenOrbsContainer');
  if (orbsContainer && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    for (let i = 0; i < 18; i++) {
      const orb = document.createElement('div');
      orb.classList.add('green-orb');
      const size = Math.random() * 44 + 16;
      orb.style.width = `${size}px`;
      orb.style.height = `${size}px`;
      orb.style.left = `${Math.random() * 96}%`;
      orb.style.animationDuration = `${Math.random() * 9 + 7}s, ${(Math.random() * 2 + 1.5).toFixed(1)}s`;
      orb.style.animationDelay = `${(Math.random() * 6).toFixed(1)}s, 0s`;
      orbsContainer.appendChild(orb);
    }
  }

  document.querySelectorAll('[data-spotlight]').forEach((card) => {
    card.addEventListener('mousemove', (e) => {
      const rect = card.getBoundingClientRect();
      card.style.setProperty('--mx', `${e.clientX - rect.left}px`);
      card.style.setProperty('--my', `${e.clientY - rect.top}px`);
    });
  });

  const inputCari = document.getElementById('inputCari');
  document.addEventListener('keydown', (e) => {
    const tag = document.activeElement ? document.activeElement.tagName : '';
    if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(tag)) {
      e.preventDefault();
      if (inputCari) inputCari.focus();
    }
  });

  const btnTabel = document.getElementById('btnViewTabel');
  const btnGrid = document.getElementById('btnViewGrid');
  const viewTabel = document.getElementById('viewTabel');
  const viewGrid = document.getElementById('viewGrid');

  function setViewMode(mode) {
    if (!viewTabel || !viewGrid || !btnTabel || !btnGrid) return;
    const isGrid = mode === 'grid';
    viewTabel.classList.toggle('tersembunyi', isGrid);
    viewGrid.classList.toggle('aktif', isGrid);
    btnGrid.classList.toggle('aktif', isGrid);
    btnTabel.classList.toggle('aktif', !isGrid);
    try { localStorage.setItem('disdikArsipViewMode', mode); } catch (_) {}
  }

  if (btnTabel && btnGrid) {
    btnTabel.addEventListener('click', () => setViewMode('tabel'));
    btnGrid.addEventListener('click', () => setViewMode('grid'));
    try {
      const savedMode = localStorage.getItem('disdikArsipViewMode');
      if (savedMode === 'grid' || savedMode === 'tabel') setViewMode(savedMode);
    } catch (_) {}
  }

  const toast = document.getElementById('toastSalin');
  const toastPesan = document.getElementById('toastPesan');
  let toastTimer = null;

  function showToast(msg) {
    if (!toast || !toastPesan) return;
    toastPesan.textContent = msg;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 2200);
  }

  document.querySelectorAll('[data-copy]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const teks = btn.getAttribute('data-copy') || '';
      if (!teks) return;
      try {
        await navigator.clipboard.writeText(teks);
        showToast(`Nomor Surat "${teks}" disalin`);
      } catch (_) {
        showToast('Gagal menyalin otomatis');
      }
    });
  });

  const formCari = document.getElementById('formCari');
  const searchRiseBadge = document.getElementById('searchRiseBadge');
  const selectSifat = document.getElementById('selectSifat');
  const selectDiteruskan = document.getElementById('selectDiteruskan');
  const selectBulan = document.getElementById('selectBulan');
  const selectTahun = document.getElementById('selectTahun');

  function triggerSearchBadge() {
    if (!searchRiseBadge) return;
    searchRiseBadge.classList.remove('is-triggering');
    void searchRiseBadge.offsetWidth;
    searchRiseBadge.classList.add('is-triggering');
  }

  if (formCari) formCari.addEventListener('submit', triggerSearchBadge);
  if (selectSifat && formCari) selectSifat.addEventListener('change', () => formCari.submit());
  if (selectDiteruskan && formCari) selectDiteruskan.addEventListener('change', () => formCari.submit());
  if (selectBulan && formCari) selectBulan.addEventListener('change', () => formCari.submit());
  if (selectTahun && formCari) selectTahun.addEventListener('change', () => formCari.submit());
</script>

<?php foot(); ?>