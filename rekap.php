<?php
require_once 'config.php';

if (empty($_SESSION['uid'])) {
  header('Location: dashboard.php');
  exit;
}

wajib_login();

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

$exprTglPatokan = ($exprDiterimaTgl !== "NULL" && $exprTglSurat !== "NULL")
  ? "COALESCE({$exprDiterimaTgl}, {$exprTglSurat})"
  : ($exprDiterimaTgl !== "NULL" ? $exprDiterimaTgl : $exprTglSurat);

$exprTahun = ($exprTglPatokan !== "NULL")
  ? "COALESCE(YEAR({$exprTglPatokan}), tahun)"
  : "tahun";

$exprBulan = ($exprTglPatokan !== "NULL")
  ? "MONTH({$exprTglPatokan})"
  : "NULL";

$nama_bulan = [
  1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
  5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
  9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

$q          = trim($_GET['q'] ?? '');
$sifat      = trim($_GET['sifat'] ?? '');
$diteruskan = trim($_GET['diteruskan'] ?? '');
$thn        = (int)($_GET['tahun'] ?? 0);
$bln        = (int)($_GET['bulan'] ?? 0);
$format     = trim($_GET['format'] ?? 'excel'); // 'excel' atau 'cetak' / 'pdf'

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

$stmt = $pdo->prepare("SELECT * FROM berkas $where ORDER BY id ASC");
$stmt->execute($p);
$rows = $stmt->fetchAll();

function fmt_tgl_rekap(?string $tgl): string {
  if (!$tgl || $tgl === '0000-00-00') return '-';
  $ts = strtotime($tgl);
  return $ts ? date('d/m/Y', $ts) : $tgl;
}

$labelBulan   = ($bln >= 1 && $bln <= 12) ? $nama_bulan[$bln] : 'Semua_Bulan';
$labelTahun   = ($thn > 0) ? (string)$thn : 'Semua_Tahun';
$periodeJudul = trim((($bln >= 1 && $bln <= 12) ? $nama_bulan[$bln] . ' ' : 'Semua Bulan ') . ($thn > 0 ? $thn : ''));
$namaFilePdf  = "Rekap_Surat_{$labelBulan}_{$labelTahun}.pdf";

// MODE PDF & CETAK OTOMATIS
if ($format === 'cetak' || $format === 'pdf') {
  ?>
  <!doctype html>
  <html lang="id">
  <head>
    <meta charset="utf-8">
    <title>Rekap Agenda & Disposisi Surat - <?= htmlspecialchars($periodeJudul, ENT_QUOTES, 'UTF-8') ?></title>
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
      .toolbar-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
      }
      .status-pdf {
        font-size: 12px;
        font-weight: bold;
        color: #065f46;
      }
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

      .ttd-area {
        margin-top: 26px;
        display: flex;
        justify-content: flex-end;
      }
      .ttd-box {
        width: 260px;
        text-align: center;
        font-size: 11px;
      }
      .ttd-space { height: 58px; }

      @media print {
        body { background: #ffffff; padding: 0; margin: 0; }
        .toolbar { display: none !important; }
        .kertas-pdf { box-shadow: none; padding: 0; max-width: 100%; border-radius: 0; }
      }
    </style>
  </head>
  <body>
    <div class="toolbar">
      <span class="status-pdf" id="statusPdf">Menyiapkan file PDF otomatis...</span>
      <div class="toolbar-actions">
        <button type="button" class="btn btn-gold" id="btnDownloadPdf">Unduh Ulang PDF</button>
        <button type="button" class="btn" onclick="window.print()">Cetak ke Printer</button>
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
        <span>Total Surat: <?= count($rows) ?> berkas &bull; Dicetak pada: <?= date('d/m/Y H:i') ?></span>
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
          <?php if (!$rows): ?>
            <tr><td colspan="9" style="text-align:center; padding:14px;">Tidak ada data surat pada periode ini.</td></tr>
          <?php else: ?>
            <?php foreach ($rows as $i => $r):
              $valSuratDari   = ($r['surat_dari'] ?? '') !== '' ? $r['surat_dari'] : ($r['judul'] ?? '-');
              $valNomorSurat  = ($r['nomor_surat'] ?? '') !== '' ? $r['nomor_surat'] : ($r['nomor'] ?? '-');
              $valTglSurat    = fmt_tgl_rekap($r['tanggal_surat'] ?? null);
              $valHal         = ($r['hal'] ?? '') !== '' ? $r['hal'] : ($r['keterangan'] ?? '-');
              $valDiterimaTgl = fmt_tgl_rekap($r['diterima_tanggal'] ?? null);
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
          if (status) status.textContent = 'Membuka dialog cetak / Simpan sebagai PDF...';
          window.print();
          return;
        }

        if (status) status.textContent = 'Sedang membuat file PDF...';

        const opsi = {
          margin:       [10, 10, 10, 10],
          filename:     namaFilePdf,
          image:        { type: 'jpeg', quality: 0.98 },
          html2canvas:  { scale: 2, useCORS: true, letterRendering: true },
          jsPDF:        { unit: 'mm', format: 'a4', orientation: 'landscape' },
          pagebreak:    { mode: ['avoid-all', 'css', 'legacy'] }
        };

        html2pdf().set(opsi).from(elemen).save().then(function() {
          if (status) status.textContent = 'File PDF berhasil diunduh (' + namaFilePdf + ').';
        }).catch(function() {
          if (status) status.textContent = 'Silakan gunakan tombol Cetak ke Printer -> Save as PDF.';
          window.print();
        });
      }

      document.getElementById('btnDownloadPdf').addEventListener('click', buatDanUnduhPdf);
      window.addEventListener('load', function() {
        setTimeout(buatDanUnduhPdf, 350);
      });
    </script>
  </body>
  </html>
  <?php
  exit;
}

// MODE UNDUH EXCEL (.xls)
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
    <tr>
      <td colspan="10" class="judul">REKAPITULASI AGENDA &amp; DISPOSISI SURAT &mdash; DINAS PENDIDIKAN KAB. SUMBA TIMUR</td>
    </tr>
    <tr>
      <td colspan="10" class="subjudul">Periode: <?= htmlspecialchars($periodeJudul, ENT_QUOTES, 'UTF-8') ?> | Total Berkas: <?= count($rows) ?> | Diunduh: <?= date('d/m/Y H:i') ?></td>
    </tr>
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
      <?php if (!$rows): ?>
        <tr><td colspan="10" style="text-align:center;">Tidak ada data surat pada periode ini.</td></tr>
      <?php else: ?>
        <?php foreach ($rows as $i => $r):
          $valSuratDari   = ($r['surat_dari'] ?? '') !== '' ? $r['surat_dari'] : ($r['judul'] ?? '-');
          $valNomorSurat  = ($r['nomor_surat'] ?? '') !== '' ? $r['nomor_surat'] : ($r['nomor'] ?? '-');
          $valTglSurat    = fmt_tgl_rekap($r['tanggal_surat'] ?? null);
          $valHal         = ($r['hal'] ?? '') !== '' ? $r['hal'] : ($r['keterangan'] ?? '-');
          $valDiterimaTgl = fmt_tgl_rekap($r['diterima_tanggal'] ?? null);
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