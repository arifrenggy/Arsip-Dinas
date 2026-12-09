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
      'assets/logo.webp',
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

$pub_total_berkas = 0;
$pub_total_tahun  = 0;
$pub_kategori_jml = defined('KATEGORI') && is_array(KATEGORI) ? count(KATEGORI) : 0;

try {
  $pub_total_berkas = (int)$pdo->query('SELECT COUNT(*) FROM berkas')->fetchColumn();
  $pub_total_tahun  = (int)$pdo->query('SELECT COUNT(DISTINCT tahun) FROM berkas WHERE tahun IS NOT NULL')->fetchColumn();
} catch (Throwable $e) {
  // Abaikan jika tabel belum siap
}

$sudah_login = !empty($_SESSION['uid']);

head('Selamat Datang - Sistem Arsip Digital Dinas Pendidikan');
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
  :root {
    --lp-emerald-950: #042f2e;
    --lp-emerald-900: #064e3b;
    --lp-emerald-800: #065f46;
    --lp-emerald-600: #059669;
    --lp-emerald-500: #10b981;
    --lp-emerald-50:  #ecfdf5;
    --lp-gold-500:    #f59e0b;
    --lp-gold-400:    #fbbf24;
    --lp-gold-100:    #fef3c7;
    --lp-slate-900:   #0f172a;
    --lp-slate-600:   #475569;
    --lp-slate-500:   #64748b;
    --lp-border:      rgba(6, 95, 70, 0.14);
  }

  body {
    overflow-x: hidden;
    background: #f0f6f3;
    color: var(--lp-slate-900);
  }

  /* Latar Belakang Foto & Partikel Halus */
  .lp-backdrop {
    position: fixed;
    inset: 0;
    z-index: -2;
    pointer-events: none;
    overflow: hidden;
    background: radial-gradient(circle at 15% 15%, #d1fae5 0%, #f0f6f3 48%, #fef3c7 100%);
  }

  .lp-backdrop-photo {
    position: absolute;
    inset: -24px;
    width: calc(100% + 48px);
    height: calc(100% + 48px);
    object-fit: cover;
    opacity: 0.18;
    animation: lpPhotoFloat 11s ease-in-out infinite;
  }

  .lp-backdrop-photo.is-broken { display: none; }

  .lp-backdrop-overlay {
    position: absolute;
    inset: 0;
    background:
      linear-gradient(180deg, rgba(240, 246, 243, 0.72) 0%, rgba(236, 253, 245, 0.84) 55%, rgba(240, 246, 243, 0.94) 100%),
      radial-gradient(circle at 85% 12%, rgba(245, 158, 11, 0.14), transparent 42%);
  }

  @keyframes lpPhotoFloat {
    0%, 100% { transform: scale(1); opacity: 0.14; }
    50%      { transform: scale(1.04); opacity: 0.28; }
  }

  .lp-particles {
    position: fixed;
    inset: 0;
    z-index: -1;
    pointer-events: none;
    overflow: hidden;
  }

  .lp-orb {
    position: absolute;
    bottom: -60px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(16, 185, 129, 0.45), rgba(16, 185, 129, 0) 75%);
    animation: lpOrbRise linear infinite;
  }

  @keyframes lpOrbRise {
    0%   { transform: translateY(0) scale(0.7); opacity: 0; }
    20%  { opacity: 0.75; }
    80%  { opacity: 0.75; }
    100% { transform: translateY(-108vh) scale(1.25); opacity: 0; }
  }

  .lp-wrap {
    max-width: 1180px;
    margin: 0 auto;
    padding: 1.5rem 1.25rem 3.5rem;
  }

  /* Hero Section dengan Topbar Lurus Sejajar di Dalamnya */
  .lp-hero {
    position: relative;
    overflow: hidden;
    padding: clamp(1.5rem, 3.5vw, 2.5rem) clamp(1.5rem, 4.5vw, 3.2rem) clamp(2rem, 4.5vw, 3.2rem);
    border-radius: 28px;
    background: linear-gradient(130deg, var(--lp-emerald-950) 0%, var(--lp-emerald-900) 48%, #0f766e 100%);
    color: #ffffff;
    box-shadow: 0 24px 55px rgba(6, 78, 59, 0.26);
  }

  .lp-hero::before {
    content: "";
    position: absolute;
    width: 420px;
    height: 420px;
    right: -120px;
    top: -140px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(251, 191, 36, 0.24), transparent 70%);
    pointer-events: none;
  }

  .lp-hero::after {
    content: "";
    position: absolute;
    left: 0;
    bottom: 0;
    width: 100%;
    height: 4px;
    background: linear-gradient(90deg, var(--lp-gold-500), var(--lp-gold-400), var(--lp-emerald-500), var(--lp-gold-500));
    background-size: 220% 100%;
    animation: lpBarFlow 6s linear infinite;
  }

  @keyframes lpBarFlow {
    0%   { background-position: 0% 50%; }
    100% { background-position: 220% 50%; }
  }

  .lp-hero-topbar {
    position: relative;
    z-index: 2;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.25rem;
    padding-bottom: 1.45rem;
    margin-bottom: 1.75rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.15);
  }

  .lp-brand-inline {
    display: inline-flex;
    align-items: center;
    gap: 14px;
    text-decoration: none;
    color: #ffffff;
    min-width: 0;
  }

  .lp-nav-logo {
    height: 52px;
    min-width: 52px;
    border-radius: 14px;
    background: #ffffff;
    padding: 4px 8px;
    border: 2px solid rgba(251, 191, 36, 0.75);
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.18);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    overflow: hidden;
  }

  .lp-nav-logo img {
    height: 100%;
    width: auto;
    max-width: 160px;
    object-fit: contain;
    display: block;
  }

  .lp-brand-info {
    display: flex;
    flex-direction: column;
    line-height: 1.25;
  }

  .lp-brand-title {
    font-size: clamp(0.95rem, 1.5vw, 1.12rem);
    font-weight: 800;
    letter-spacing: -0.01em;
    color: #ffffff;
  }

  .lp-brand-sub {
    font-size: 0.74rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #fde68a;
    margin-top: 2px;
  }

  .lp-nav-links {
    display: flex;
    align-items: center;
    gap: 1.35rem;
    flex-shrink: 0;
  }

  .lp-nav-links a.lp-menu {
    color: rgba(255, 255, 255, 0.88);
    text-decoration: none;
    font-size: 0.9rem;
    font-weight: 700;
    white-space: nowrap;
    transition: color 0.2s ease;
  }

  .lp-nav-links a.lp-menu:hover {
    color: var(--lp-gold-400);
  }

  .lp-btn-login {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 0.65rem 1.2rem;
    border-radius: 12px;
    background: linear-gradient(135deg, #fbbf24, #d97706);
    color: #1c1917;
    text-decoration: none;
    font-size: 0.88rem;
    font-weight: 800;
    white-space: nowrap;
    box-shadow: 0 8px 20px rgba(217, 119, 6, 0.36);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }

  .lp-btn-login:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 24px rgba(217, 119, 6, 0.48);
  }

  .lp-hero-body {
    position: relative;
    z-index: 1;
    display: grid;
    grid-template-columns: minmax(0, 1.25fr) minmax(300px, 0.95fr);
    align-items: center;
    gap: 2.2rem;
  }

  .lp-hero-left, .lp-hero-right {
    position: relative;
    z-index: 1;
  }

  .lp-badge-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 0.38rem 0.9rem;
    border-radius: 999px;
    background: rgba(251, 191, 36, 0.16);
    border: 1px solid rgba(251, 191, 36, 0.45);
    color: #fde68a;
    font-size: 0.78rem;
    font-weight: 800;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    margin-bottom: 1.15rem;
  }

  .lp-badge-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--lp-gold-400);
    box-shadow: 0 0 10px var(--lp-gold-400);
    animation: lpPulseDot 1.8s ease-in-out infinite;
  }

  @keyframes lpPulseDot {
    0%, 100% { transform: scale(0.9); opacity: 0.7; }
    50%      { transform: scale(1.25); opacity: 1; }
  }

  .lp-hero h1 {
    margin: 0;
    font-size: clamp(2rem, 4.1vw, 3.15rem);
    font-weight: 800;
    line-height: 1.13;
    letter-spacing: -0.03em;
  }

  .lp-hero h1 .lp-text-gold {
    background: linear-gradient(120deg, #fde68a, #fbbf24);
    background-clip: text;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
  }

  .lp-hero-desc {
    margin: 1.1rem 0 1.75rem;
    max-width: 560px;
    font-size: 1.02rem;
    line-height: 1.65;
    color: rgba(255, 255, 255, 0.86);
  }

  .lp-hero-cta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.85rem;
  }

  .lp-cta-primary {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 0.88rem 1.45rem;
    border-radius: 14px;
    background: linear-gradient(135deg, #fbbf24, #d97706);
    color: #1c1917;
    font-weight: 800;
    font-size: 0.95rem;
    text-decoration: none;
    box-shadow: 0 12px 26px rgba(217, 119, 6, 0.4);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }

  .lp-cta-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 16px 32px rgba(217, 119, 6, 0.5);
  }

  .lp-cta-secondary {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 0.86rem 1.25rem;
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.26);
    color: #ffffff;
    font-weight: 700;
    font-size: 0.92rem;
    text-decoration: none;
    backdrop-filter: blur(8px);
    transition: background 0.2s ease, transform 0.2s ease;
  }

  .lp-cta-secondary:hover {
    background: rgba(255, 255, 255, 0.2);
    transform: translateY(-2px);
  }

  /* Kartu Mockup Interaktif di Kanan Hero */
  .lp-preview-card {
    background: rgba(255, 255, 255, 0.11);
    border: 1px solid rgba(255, 255, 255, 0.22);
    border-radius: 22px;
    padding: 1.35rem;
    backdrop-filter: blur(14px);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.22);
    transform: perspective(900px) rotateY(-3deg);
    transition: transform 0.35s ease;
  }

  .lp-preview-card:hover {
    transform: perspective(900px) rotateY(0deg) translateY(-4px);
  }

  .lp-preview-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 0.9rem;
    margin-bottom: 0.9rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.16);
  }

  .lp-window-dots {
    display: flex;
    gap: 6px;
  }

  .lp-window-dots span {
    width: 10px;
    height: 10px;
    border-radius: 50%;
  }
  .lp-window-dots span:nth-child(1) { background: #f87171; }
  .lp-window-dots span:nth-child(2) { background: #fbbf24; }
  .lp-window-dots span:nth-child(3) { background: #34d399; }

  .lp-preview-tag {
    font-size: 0.72rem;
    font-weight: 700;
    color: #a7f3d0;
    background: rgba(16, 185, 129, 0.22);
    padding: 3px 9px;
    border-radius: 999px;
  }

  .lp-mock-search {
    display: flex;
    align-items: center;
    gap: 8px;
    background: rgba(15, 23, 42, 0.38);
    border: 1px solid rgba(255, 255, 255, 0.18);
    border-radius: 12px;
    padding: 0.6rem 0.85rem;
    font-size: 0.82rem;
    color: #e2e8f0;
    margin-bottom: 0.85rem;
  }

  .lp-mock-search i { color: var(--lp-gold-400); }

  .lp-mock-list {
    display: grid;
    gap: 0.65rem;
  }

  .lp-mock-item {
    background: rgba(255, 255, 255, 0.95);
    color: var(--lp-slate-900);
    border-radius: 13px;
    padding: 0.75rem 0.9rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
  }

  .lp-mock-item strong {
    display: block;
    font-size: 0.83rem;
    color: var(--lp-emerald-900);
  }

  .lp-mock-item small {
    display: block;
    font-size: 0.73rem;
    color: var(--lp-slate-500);
  }

  .lp-mock-rak {
    font-size: 0.7rem;
    font-weight: 800;
    padding: 3px 8px;
    border-radius: 8px;
    background: var(--lp-gold-100);
    color: #92400e;
    white-space: nowrap;
  }

  /* Strip Statistik Langsung */
  .lp-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1rem;
    margin-top: 1.35rem;
  }

  .lp-stat-box {
    background: rgba(255, 255, 255, 0.92);
    backdrop-filter: blur(10px);
    border: 1px solid var(--lp-border);
    border-radius: 18px;
    padding: 1.15rem 1.3rem;
    display: flex;
    align-items: center;
    gap: 14px;
    box-shadow: 0 10px 26px rgba(6, 78, 59, 0.06);
    transition: transform 0.22s ease, box-shadow 0.22s ease;
  }

  .lp-stat-box:hover {
    transform: translateY(-3px);
    box-shadow: 0 16px 32px rgba(6, 78, 59, 0.12);
  }

  .lp-stat-ico {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    flex-shrink: 0;
  }

  .lp-stat-ico.green { background: var(--lp-emerald-50); color: var(--lp-emerald-800); }
  .lp-stat-ico.gold  { background: var(--lp-gold-100); color: #b45309; }
  .lp-stat-ico.blue  { background: #e0f2fe; color: #0369a1; }

  .lp-stat-num {
    font-size: 1.45rem;
    font-weight: 800;
    color: var(--lp-slate-900);
    line-height: 1.1;
  }

  .lp-stat-lbl {
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--lp-slate-500);
    margin-top: 2px;
  }

  /* Section Header */
  .lp-sec-head {
    text-align: center;
    max-width: 640px;
    margin: 3.2rem auto 1.6rem;
  }

  .lp-sec-kicker {
    display: inline-block;
    font-size: 0.76rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--lp-emerald-600);
    background: var(--lp-emerald-50);
    border: 1px solid rgba(16, 185, 129, 0.25);
    padding: 4px 12px;
    border-radius: 999px;
    margin-bottom: 0.55rem;
  }

  .lp-sec-head h2 {
    margin: 0 0 0.45rem;
    font-size: clamp(1.45rem, 2.8vw, 2rem);
    font-weight: 800;
    color: var(--lp-slate-900);
    letter-spacing: -0.02em;
  }

  .lp-sec-head p {
    margin: 0;
    color: var(--lp-slate-600);
    font-size: 0.96rem;
  }

  /* Grid Fitur Utama */
  .lp-features {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1.15rem;
  }

  .lp-feat-card {
    background: rgba(255, 255, 255, 0.94);
    border: 1px solid var(--lp-border);
    border-radius: 20px;
    padding: 1.55rem;
    box-shadow: 0 10px 28px rgba(6, 78, 59, 0.05);
    transition: transform 0.24s ease, box-shadow 0.24s ease, border-color 0.24s ease;
  }

  .lp-feat-card:hover {
    transform: translateY(-5px);
    border-color: rgba(16, 185, 129, 0.45);
    box-shadow: 0 18px 36px rgba(6, 78, 59, 0.12);
  }

  .lp-feat-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: linear-gradient(135deg, var(--lp-emerald-800), var(--lp-emerald-500));
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
    margin-bottom: 1rem;
    box-shadow: 0 8px 18px rgba(16, 185, 129, 0.26);
  }

  .lp-feat-card h3 {
    margin: 0 0 0.45rem;
    font-size: 1.08rem;
    font-weight: 800;
    color: var(--lp-slate-900);
  }

  .lp-feat-card p {
    margin: 0;
    font-size: 0.91rem;
    line-height: 1.6;
    color: var(--lp-slate-600);
  }

  /* Alur Kerja 3 Langkah */
  .lp-steps {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1.15rem;
    margin-top: 1rem;
  }

  .lp-step {
    position: relative;
    background: rgba(255, 255, 255, 0.9);
    border: 1px dashed rgba(6, 95, 70, 0.28);
    border-radius: 18px;
    padding: 1.35rem 1.4rem;
  }

  .lp-step-num {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: 9px;
    background: var(--lp-gold-100);
    color: #92400e;
    font-weight: 800;
    font-size: 0.85rem;
    margin-bottom: 0.7rem;
  }

  .lp-step h3 {
    margin: 0 0 0.35rem;
    font-size: 1rem;
    font-weight: 800;
    color: var(--lp-emerald-900);
  }

  .lp-step p {
    margin: 0;
    font-size: 0.88rem;
    color: var(--lp-slate-600);
    line-height: 1.55;
  }

  .lp-footer {
    margin-top: 2.8rem;
    padding-top: 1.2rem;
    border-top: 1px solid rgba(6, 95, 70, 0.12);
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    color: var(--lp-slate-500);
    font-size: 0.85rem;
  }

  @media (max-width: 860px) {
    .lp-hero-body {
      grid-template-columns: 1fr;
    }
    .lp-preview-card {
      transform: none;
    }
    .lp-features, .lp-steps, .lp-stats {
      grid-template-columns: 1fr;
    }
  }

  @media (max-width: 680px) {
    .lp-nav-links a.lp-menu {
      display: none;
    }
    .lp-brand-sub {
      display: none;
    }
    .lp-hero {
      padding: 1.35rem;
    }
  }
</style>

<div class="lp-backdrop" aria-hidden="true">
  <img src="assets/logo.webp" alt="" class="lp-backdrop-photo" onerror="this.classList.add('is-broken');">
  <div class="lp-backdrop-overlay"></div>
</div>
<div class="lp-particles" id="lpParticles" aria-hidden="true"></div>

<div class="lp-wrap">
  <section class="lp-hero" aria-labelledby="lp-hero-title">
    <header class="lp-hero-topbar">
      <a href="dashboard.php" class="lp-brand-inline" title="Dinas Pendidikan Kabupaten Sumba Timur">
        <div class="lp-nav-logo"><?= logo_tut_wuri() ?></div>
        <div class="lp-brand-info">
          <span class="lp-brand-title">Selamat Datang di Website Dinas Pendidikan</span>
          <span class="lp-brand-sub">Kabupaten Sumba Timur</span>
        </div>
      </a>

      <nav class="lp-nav-links" aria-label="Navigasi Utama">
        <a href="#fitur" class="lp-menu">Fitur Utama</a>
        <a href="#alur" class="lp-menu">Cara Kerja</a>
        <?php if ($sudah_login): ?>
          <a href="index.php" class="lp-btn-login">
            <i class="fa-solid fa-folder-open"></i> Kelola Arsip
          </a>
        <?php else: ?>
          <a href="login.php" class="lp-btn-login">
            <i class="fa-solid fa-right-to-bracket"></i> Masuk Admin
          </a>
        <?php endif; ?>
      </nav>
    </header>

    <div class="lp-hero-body">
      <div class="lp-hero-left">
        <div class="lp-badge-pill">
          <span class="lp-badge-dot"></span>
          Portal Kearsipan Resmi
        </div>

        <h1 id="lp-hero-title">
          Kelola &amp; Temukan Berkas Dinas dalam <span class="lp-text-gold">Hitungan Detik.</span>
        </h1>

        <p class="lp-hero-desc">
          Sistem informasi manajemen arsip digital Dinas Pendidikan Kabupaten Sumba Timur.
          Lacak nomor surat, lokasi rak penyimpanan, hingga unduh salinan dokumen secara terpusat.
        </p>

        <div class="lp-hero-cta">
          <?php if ($sudah_login): ?>
            <a href="index.php" class="lp-cta-primary">
              <i class="fa-solid fa-folder-open"></i> Buka Halaman Kelola Arsip
            </a>
          <?php else: ?>
            <a href="login.php" class="lp-cta-primary">
              <i class="fa-solid fa-shield-halved"></i> Masuk ke Dashboard Admin
            </a>
          <?php endif; ?>
          <a href="#fitur" class="lp-cta-secondary">
            <i class="fa-solid fa-compass"></i> Jelajahi Fitur
          </a>
        </div>
      </div>

      <div class="lp-hero-right" aria-hidden="true">
        <div class="lp-preview-card">
          <div class="lp-preview-head">
            <div class="lp-window-dots">
              <span></span><span></span><span></span>
            </div>
            <span class="lp-preview-tag"><i class="fa-solid fa-circle-check"></i> Terindeks Cepat</span>
          </div>

          <div class="lp-mock-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <span>SK Mutasi Guru / Rak A-02 / 2026...</span>
          </div>

          <div class="lp-mock-list">
            <div class="lp-mock-item">
              <div>
                <strong>421.2/108/DISDIK/2026</strong>
                <small>Surat Keputusan Penetapan Kurikulum</small>
              </div>
              <span class="lp-mock-rak"><i class="fa-solid fa-location-dot"></i> Rak A-01</span>
            </div>

            <div class="lp-mock-item">
              <div>
                <strong>800/054/KEPEG/2026</strong>
                <small>Berkas Administrasi Tenaga Pendidik</small>
              </div>
              <span class="lp-mock-rak"><i class="fa-solid fa-location-dot"></i> Lemari B-04</span>
            </div>

            <div class="lp-mock-item">
              <div>
                <strong>900/219/KEU/2025</strong>
                <small>Laporan Realisasi Anggaran Pendidikan</small>
              </div>
              <span class="lp-mock-rak"><i class="fa-solid fa-file-pdf"></i> PDF Siap</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="lp-stats" aria-label="Ringkasan Data Arsip">
    <div class="lp-stat-box">
      <div class="lp-stat-ico green"><i class="fa-solid fa-folder-tree"></i></div>
      <div>
        <div class="lp-stat-num"><?= number_format($pub_total_berkas, 0, ',', '.') ?></div>
        <div class="lp-stat-lbl">Total Berkas Terarsip</div>
      </div>
    </div>

    <div class="lp-stat-box">
      <div class="lp-stat-ico gold"><i class="fa-solid fa-layer-group"></i></div>
      <div>
        <div class="lp-stat-num"><?= $pub_kategori_jml > 0 ? $pub_kategori_jml : 'Multi' ?></div>
        <div class="lp-stat-lbl">Kategori Dokumen Dinas</div>
      </div>
    </div>

    <div class="lp-stat-box">
      <div class="lp-stat-ico blue"><i class="fa-solid fa-calendar-check"></i></div>
      <div>
        <div class="lp-stat-num"><?= $pub_total_tahun > 0 ? $pub_total_tahun . ' Tahun' : 'Terstruktur' ?></div>
        <div class="lp-stat-lbl">Rentang Periode Arsip</div>
      </div>
    </div>
  </section>

  <section id="fitur">
    <div class="lp-sec-head">
      <span class="lp-sec-kicker">Keunggulan Sistem</span>
      <h2>Dirancang untuk Efisiensi Administrasi</h2>
      <p>Menggabungkan pencatatan lokasi rak fisik dan penyimpanan lampiran digital dalam satu sistem terpadu.</p>
    </div>

    <div class="lp-features">
      <article class="lp-feat-card">
        <div class="lp-feat-icon"><i class="fa-solid fa-bolt"></i></div>
        <h3>Pencarian Multi-Kata Kunci</h3>
        <p>Cari arsip berdasarkan nomor surat, perihal judul, keterangan, nama file asli, maupun kode lokasi fisik dengan sorotan hasil otomatis.</p>
      </article>

      <article class="lp-feat-card">
        <div class="lp-feat-icon"><i class="fa-solid fa-map-pin"></i></div>
        <h3>Pelacakan Lokasi Rak Fisik</h3>
        <p>Setiap arsip mencatat posisi lemari, map, atau rak penyimpanan sehingga dokumen fisik mudah ditemukan kembali saat dibutuhkan.</p>
      </article>

      <article class="lp-feat-card">
        <div class="lp-feat-icon"><i class="fa-solid fa-lock"></i></div>
        <h3>Keamanan Sesi Terkendali</h3>
        <p>Dilengkapi autentikasi admin dan proteksi token keamanan pada setiap proses perubahan maupun penghapusan data arsip.</p>
      </article>
    </div>
  </section>

  <section id="alur">
    <div class="lp-sec-head">
      <span class="lp-sec-kicker">Alur Pengelolaan</span>
      <h2>Tiga Langkah Mudah Mengarsipkan Berkas</h2>
    </div>

    <div class="lp-steps">
      <div class="lp-step">
        <span class="lp-step-num">01</span>
        <h3>Masuk Akun Admin</h3>
        <p>Autentikasi menggunakan akun petugas arsip yang terdaftar untuk membuka akses pengelolaan penuh.</p>
      </div>
      <div class="lp-step">
        <span class="lp-step-num">02</span>
        <h3>Input Metadata &amp; Lampiran</h3>
        <p>Catat nomor berkas, kategori, tahun, serta unggah salinan digital berkas.</p>
      </div>
      <div class="lp-step">
        <span class="lp-step-num">03</span>
        <h3>Cari, Tinjau &amp; Unduh</h3>
        <p>Gunakan filter kategori atau tahun untuk menemukan dokumen secara instan kapan saja.</p>
      </div>
    </div>
  </section>

  <footer class="lp-footer">
    <span>&copy; <?= date('Y') ?> Dinas Pendidikan Kabupaten Sumba Timur</span>
    <span>Sistem Informasi Kearsipan Digital</span>
  </footer>
</div>

<script>
  const lpParticles = document.getElementById('lpParticles');
  if (lpParticles && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    for (let i = 0; i < 14; i++) {
      const orb = document.createElement('div');
      orb.className = 'lp-orb';
      const size = Math.random() * 38 + 14;
      orb.style.width = `${size}px`;
      orb.style.height = `${size}px`;
      orb.style.left = `${Math.random() * 96}%`;
      orb.style.animationDuration = `${(Math.random() * 8 + 7).toFixed(1)}s`;
      orb.style.animationDelay = `${(Math.random() * 5).toFixed(1)}s`;
      lpParticles.appendChild(orb);
    }
  }
</script>
<?php foot(); ?>