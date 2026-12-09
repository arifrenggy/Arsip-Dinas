<?php
require 'config.php';

// Pertama kali dijalankan: buat akun admin awal (admin / admin123). SEGERA ganti passwordnya.
if ($pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() == 0) {
  $pdo->prepare('INSERT INTO users (username,password_hash,nama) VALUES (?,?,?)')
      ->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), 'Administrator']);
}

$error = '';
$old_username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  cek_csrf();
  $old_username = trim($_POST['username'] ?? '');
  $pass = $_POST['password'] ?? '';

  $s = $pdo->prepare('SELECT * FROM users WHERE username=?');
  $s->execute([$old_username]);
  $u = $s->fetch();

  if ($u && password_verify($pass, $u['password_hash'])) {
    session_regenerate_id(true);
    $_SESSION['uid'] = $u['id'];
    $_SESSION['nama'] = $u['nama'];
    header('Location: index.php');
    exit;
  }
  $error = 'Username atau password salah.';
}

head('Masuk - Admin Dinas Pendidikan');
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
  :root {
    --bg-body: #f4f8f5;
    --card-bg: #ffffff;
    --card-border: #e2e8f0;
    --primary-emerald: #065f46;
    --emerald-light: #ecfdf5;
    --gold-accent: #d97706;
    --gold-light: #fef3c7;
    --text-main: #1e293b;
    --text-muted: #64748b;
  }

  *, *::before, *::after {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
  }

  body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: var(--bg-body);
    color: var(--text-main);
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    padding: 24px 20px;
    overflow-x: hidden;
    position: relative;
  }

  /* --- EFEK BOLA-BOLA HIJAU MELAYANG --- */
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
    background: radial-gradient(circle, rgba(16, 185, 129, 0.7) 0%, rgba(5, 150, 105, 0.4) 50%, rgba(6, 95, 70, 0) 80%);
    box-shadow: 0 0 20px rgba(16, 185, 129, 0.5), inset 0 0 15px rgba(255, 255, 255, 0.6);
    backdrop-filter: blur(2px);
    animation: orbFloatUp linear infinite, orbGlowPulse 2.5s ease-in-out infinite alternate;
  }

  @keyframes orbFloatUp {
    0% { transform: translateY(0) translateX(0) scale(0.6); opacity: 0; }
    15% { opacity: 0.85; }
    50% { transform: translateY(-50vh) translateX(30px) scale(1.1); }
    85% { opacity: 0.85; }
    100% { transform: translateY(-110vh) translateX(-20px) scale(1.3); opacity: 0; }
  }

  @keyframes orbGlowPulse {
    0% { filter: drop-shadow(0 0 6px rgba(16, 185, 129, 0.4)); }
    100% { filter: drop-shadow(0 0 22px rgba(52, 211, 153, 0.9)); }
  }

  /* --- SPLASH SCREEN --- */
  #splash-screen {
    position: fixed;
    inset: 0;
    background: linear-gradient(135deg, #064e3b 0%, #065f46 100%);
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    z-index: 9999;
    transition: opacity 0.6s ease, visibility 0.6s ease;
  }

  #splash-screen.fade-out,
  #splash-screen.hidden {
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
  }

  .splash-logo-wrapper {
    position: relative;
    width: 140px;
    height: 140px;
    display: flex;
    justify-content: center;
    align-items: center;
  }

  .ring-glow {
    position: absolute;
    width: 100%;
    height: 100%;
    border-radius: 50%;
    border: 4px solid transparent;
    border-top-color: var(--gold-accent);
    border-right-color: rgba(217, 119, 6, 0.3);
    border-bottom-color: var(--gold-accent);
    animation: spin 1.8s linear infinite, pulseGlow 2s infinite alternate;
  }

  .splash-logo-container {
    width: 100px;
    height: 100px;
    background: #ffffff;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 12px;
    box-shadow: 0 0 25px rgba(217, 119, 6, 0.5);
    animation: bounceIn 1s cubic-bezier(0.68, -0.55, 0.27, 1.55);
    z-index: 2;
  }

  .splash-logo-img {
    width: 100%;
    height: 100%;
    object-fit: contain;
  }

  .splash-text {
    margin-top: 20px;
    color: #ffffff;
    font-size: 1.35em;
    font-weight: 700;
    letter-spacing: 0.5px;
    text-align: center;
    padding: 0 16px;
    animation: fadeInText 1.5s ease-in-out infinite alternate;
  }

  @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
  @keyframes pulseGlow { 0% { box-shadow: 0 0 15px rgba(217, 119, 6, 0.3); } 100% { box-shadow: 0 0 35px rgba(217, 119, 6, 0.8); } }
  @keyframes bounceIn { 0% { transform: scale(0); opacity: 0; } 80% { transform: scale(1.1); } 100% { transform: scale(1); opacity: 1; } }
  @keyframes fadeInText { 0% { opacity: 0.6; } 100% { opacity: 1; } }

  /* --- KARTU LOGIN --- */
  .panel.masuk {
    background: rgba(255, 255, 255, 0.96);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(16, 185, 129, 0.25);
    width: 100%;
    max-width: 430px;
    padding: 36px 35px 38px;
    border-radius: 24px;
    box-shadow: 0 20px 50px rgba(6, 95, 70, 0.15), 0 0 25px rgba(16, 185, 129, 0.1);
    position: relative;
    overflow: hidden;
    text-align: center;
    z-index: 1;
    transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
  }

  .panel.masuk:hover {
    transform: translateY(-6px);
    box-shadow: 0 30px 60px rgba(6, 95, 70, 0.25), 0 0 35px rgba(16, 185, 129, 0.25);
    border-color: var(--primary-emerald);
  }

  .panel.masuk::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 6px;
    background: linear-gradient(90deg, #065f46, #10b981, var(--gold-accent));
    background-size: 200% 200%;
    animation: gradientShift 5s ease infinite;
  }

  @keyframes gradientShift {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
  }

  /* --- TOMBOL KEMBALI KE BERANDA (ATAS KARTU) --- */
  .login-top-bar {
    display: flex;
    justify-content: flex-start;
    margin-bottom: 14px;
  }

  .btn-back-home {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 13px;
    border-radius: 10px;
    background: #f1f5f9;
    border: 1px solid var(--card-border);
    color: var(--text-muted);
    text-decoration: none;
    font-size: 0.84em;
    font-weight: 700;
    transition: all 0.22s ease;
  }

  .btn-back-home i {
    transition: transform 0.22s ease;
  }

  .btn-back-home:hover {
    background: var(--emerald-light);
    border-color: rgba(6, 95, 70, 0.28);
    color: var(--primary-emerald);
  }

  .btn-back-home:hover i {
    transform: translateX(-3px);
  }

  /* --- LOGO TUT WURI HANDAYANI & CINCIN BERUBAH WARNA --- */
  .logo-section {
    position: relative;
    width: 96px;
    height: 96px;
    margin: 0 auto 20px auto;
    display: flex;
    align-items: center;
    justify-content: center;
  }

  .dashed-ring {
    position: absolute;
    inset: -5px;
    border-radius: 50%;
    border: 3.5px dashed #d97706;
    animation: rotateDashed 10s linear infinite, colorChangeRing 6s ease infinite;
    pointer-events: none;
  }

  @keyframes rotateDashed {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }

  @keyframes colorChangeRing {
    0% { border-color: #d97706; box-shadow: 0 0 10px rgba(217, 119, 6, 0.4); }
    33% { border-color: #065f46; box-shadow: 0 0 10px rgba(6, 95, 70, 0.4); }
    66% { border-color: #1e293b; box-shadow: 0 0 10px rgba(30, 41, 59, 0.4); }
    100% { border-color: #d97706; box-shadow: 0 0 10px rgba(217, 119, 6, 0.4); }
  }

  .logo-container {
    width: 84px;
    height: 84px;
    background: #ffffff;
    border-radius: 50%;
    padding: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    animation: floatingLogo 3s ease-in-out infinite;
    position: relative;
    z-index: 2;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.12);
  }

  @keyframes floatingLogo {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-5px); }
  }

  .logo-tutwuri-img {
    width: 100%;
    height: 100%;
    object-fit: contain;
  }

  .logo-fallback {
    display: none;
    font-size: 2.2em;
    color: var(--gold-accent);
  }

  .panel.masuk h1 {
    color: var(--text-main);
    font-size: 1.8em;
    font-weight: 800;
    margin-bottom: 6px;
  }

  .login-welcome {
    color: var(--primary-emerald);
    background: var(--emerald-light);
    border: 1px solid rgba(6, 95, 70, 0.18);
    display: inline-block;
    padding: 6px 14px;
    border-radius: 999px;
    font-size: 0.9em;
    font-weight: 700;
    margin-bottom: 22px;
  }

  .panel.masuk p.galat {
    background: #fee2e2;
    border: 1px solid #fecaca;
    color: #b91c1c;
    padding: 12px 15px;
    border-radius: 12px;
    font-size: 0.9em;
    font-weight: 600;
    margin-bottom: 20px;
    animation: shake 0.4s ease-in-out;
  }

  @keyframes shake {
    0%, 100% { transform: translateX(0); }
    20%, 60% { transform: translateX(-5px); }
    40%, 80% { transform: translateX(5px); }
  }

  .panel.masuk label {
    display: block;
    position: relative;
    margin-bottom: 18px;
    text-align: left;
    font-size: 0.88em;
    font-weight: 600;
    color: var(--text-main);
  }

  .panel.masuk label input {
    width: 100%;
    margin-top: 6px;
    padding: 13px 44px 13px 15px;
    border: 1px solid var(--card-border);
    border-radius: 12px;
    font-size: 1rem;
    font-weight: 400;
    color: var(--text-main);
    background: #f8fafc;
    transition: all 0.25s ease;
  }

  .panel.masuk label input:focus {
    outline: none;
    border-color: #10b981;
    background: #ffffff;
    box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15), 0 4px 12px rgba(6, 95, 70, 0.08);
  }

  .toggle-password {
    position: absolute;
    right: 12px;
    bottom: 11px;
    background: none;
    border: none;
    color: var(--text-muted);
    cursor: pointer;
    padding: 4px;
    font-size: 0.95em;
    transition: color 0.2s ease;
  }

  .toggle-password:hover {
    color: var(--primary-emerald);
  }

  .panel.masuk .btn {
    width: 100%;
    background: linear-gradient(135deg, #065f46, #047857);
    color: #ffffff;
    padding: 14px;
    border: none;
    border-radius: 12px;
    font-size: 1em;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(6, 95, 70, 0.25);
    margin-top: 6px;
  }

  .panel.masuk .btn:hover {
    background: linear-gradient(135deg, #047857, #10b981);
    transform: translateY(-2px);
    box-shadow: 0 6px 22px rgba(16, 185, 129, 0.4);
  }

  .btn-beranda-bawah {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    margin-top: 10px;
    padding: 12px 14px;
    border-radius: 12px;
    border: 1px solid var(--card-border);
    background: #f8fafc;
    color: var(--text-main);
    text-decoration: none;
    font-size: 0.94em;
    font-weight: 700;
    transition: all 0.22s ease;
  }

  .btn-beranda-bawah:hover {
    background: var(--emerald-light);
    border-color: rgba(6, 95, 70, 0.3);
    color: var(--primary-emerald);
    transform: translateY(-1px);
  }

  /* --- HALAMAN / FOOTER COPYRIGHT DI BAWAH --- */
  .copyright-page {
    width: 100%;
    max-width: 430px;
    margin-top: 18px;
    padding: 14px 20px;
    border-radius: 16px;
    background: rgba(255, 255, 255, 0.85);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(16, 185, 129, 0.2);
    box-shadow: 0 10px 25px rgba(6, 95, 70, 0.08);
    text-align: center;
    position: relative;
    z-index: 1;
    font-size: 0.85em;
    color: var(--text-muted);
    line-height: 1.55;
  }

  .copyright-page strong {
    color: var(--primary-emerald);
    font-weight: 700;
  }

  .copyright-links {
    margin-top: 6px;
    display: flex;
    justify-content: center;
    gap: 14px;
    flex-wrap: wrap;
  }

  .copyright-links a {
    color: var(--text-muted);
    text-decoration: none;
    font-weight: 600;
    font-size: 0.92em;
    transition: color 0.2s ease;
  }

  .copyright-links a:hover {
    color: var(--gold-accent);
  }

  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
      animation-duration: 0.01ms !important;
      animation-iteration-count: 1 !important;
      transition-duration: 0.01ms !important;
    }
  }
</style>

<div class="green-orbs-container" id="greenOrbsContainer"></div>

<div id="splash-screen" <?= !empty($error) ? 'class="hidden"' : '' ?>>
  <div class="splash-logo-wrapper">
    <div class="ring-glow"></div>
    <div class="splash-logo-container">
      <img
        src="assets/logo.webp"
        alt="Logo Tut Wuri Handayani"
        class="splash-logo-img"
        onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block';"
      >
      <i class="fa-solid fa-graduation-cap logo-fallback" aria-hidden="true"></i>
    </div>
  </div>
  <div class="splash-text">Admin Dinas Pendidikan silahkan login</div>
</div>

<form method="post" class="panel masuk" autocomplete="off">

  <div class="logo-section">
    <div class="dashed-ring"></div>
    <div class="logo-container">
      <img
        src="assets/logo.webp"
        alt="Logo Tut Wuri Handayani"
        class="logo-tutwuri-img"
        onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block';"
      >
      <i class="fa-solid fa-graduation-cap logo-fallback" aria-hidden="true"></i>
    </div>
  </div>

  <h1>Masuk</h1>
  <p class="login-welcome">Admin Dinas Pendidikan silahkan login</p>

  <?php if ($error): ?>
    <p class="galat"><?= e($error) ?></p>
  <?php endif; ?>

  <input type="hidden" name="csrf" value="<?= csrf() ?>">

  <label>Username
    <input
      type="text"
      name="username"
      id="usernameInput"
      value=""
      placeholder="Ketik username Anda"
      required
      autocomplete="off"
      readonly
      onfocus="this.removeAttribute('readonly');"
    >
  </label>

  <label>Password
    <input
      type="password"
      name="password"
      id="passwordInput"
      value=""
      placeholder="Ketik password Anda"
      required
      autocomplete="new-password"
      readonly
      onfocus="this.removeAttribute('readonly');"
    >
    <button type="button" class="toggle-password" id="togglePassword" aria-label="Tampilkan atau sembunyikan password">
      <i class="fa-solid fa-eye" id="togglePasswordIcon"></i>
    </button>
  </label>

  <button type="submit" class="btn">Masuk</button>

  <a href="dashboard.php" class="btn-beranda-bawah">
    <i class="fa-solid fa-house"></i> Kembali ke Beranda
  </a>
</form>

<footer class="copyright-page" aria-label="Informasi Hak Cipta">
  <div>
    &copy; <?= date('Y') ?> <strong>Dinas Pendidikan Kabupaten Sumba Timur</strong>. Seluruh hak cipta dilindungi.
  </div>
  <div class="copyright-links">
    <a href="dasboard.php"><i class="fa-solid fa-house"></i> Beranda</a>
    <a href="copyright.php"><i class="fa-solid fa-shield-halved"></i> Kebijakan &amp; Hak Cipta</a>
  </div>
</footer>

<script>
  const container = document.getElementById('greenOrbsContainer');
  if (container) {
    const totalOrbs = 20;
    for (let i = 0; i < totalOrbs; i++) {
      const orb = document.createElement('div');
      orb.classList.add('green-orb');

      const size = Math.random() * 45 + 15;
      orb.style.width = `${size}px`;
      orb.style.height = `${size}px`;
      orb.style.left = `${Math.random() * 96}%`;

      const duration = Math.random() * 9 + 7;
      orb.style.animationDuration = `${duration}s, ${(Math.random() * 2 + 1.5).toFixed(1)}s`;
      orb.style.animationDelay = `${(Math.random() * 6).toFixed(1)}s, 0s`;

      container.appendChild(orb);
    }
  }

  window.addEventListener('load', () => {
    const splash = document.getElementById('splash-screen');
    const userField = document.getElementById('usernameInput');
    const passField = document.getElementById('passwordInput');

    // Pastikan kolom benar-benar kosong saat halaman pertama kali dimuat
    if (userField) userField.value = '';
    if (passField) passField.value = '';

    if (!splash || splash.classList.contains('hidden')) return;

    const alreadySeen = sessionStorage.getItem('disdikSumbaSplashSeen');
    const delay = alreadySeen ? 200 : 1400;

    setTimeout(() => {
      splash.classList.add('fade-out');
      sessionStorage.setItem('disdikSumbaSplashSeen', '1');
    }, delay);
  });

  const toggleBtn = document.getElementById('togglePassword');
  const passwordInput = document.getElementById('passwordInput');
  const toggleIcon = document.getElementById('togglePasswordIcon');

  if (toggleBtn && passwordInput && toggleIcon) {
    toggleBtn.addEventListener('click', () => {
      const isHidden = passwordInput.type === 'password';
      passwordInput.type = isHidden ? 'text' : 'password';
      toggleIcon.classList.toggle('fa-eye', !isHidden);
      toggleIcon.classList.toggle('fa-eye-slash', isHidden);
    });
  }
</script>

<?php foot(); ?>