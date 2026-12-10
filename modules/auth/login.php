<?php

/**
 * UI MODUL AUTH - HALAMAN LOGIN
 * File: modules/auth/login.php
 * Fungsi: Menampilkan antarmuka form login.
 * Aksi Form: Mengarah ke process/login.php (Method POST)
 */

// Panggil bootstrap untuk mengecek session
require_once '../../config/bootstrap.php';

// Jika user sudah login, jangan biarkan masuk ke halaman login lagi
if (isset($_SESSION['id_user'])) {
  header("Location: " . BASE_URL . "modules/dashboard/index.php");
  exit();
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login · SI-DRIPP MKP Store</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../../assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../../assets/css/style.css') ?: '1' ?>">
</head>

<body class="login-body">

  <div class="login-shell">

    <div class="login-art">
      <div class="brand">
        <span class="brand-mark">
          <img src="../../assets/img/siDrippLogo.png" alt="Logo CV. Mitra Kembar Pradipta" class="brand-logo" onerror="this.classList.add('is-hidden'); this.nextElementSibling.classList.add('is-active');">
          <span class="brand-fallback-box">MKP</span>
        </span>
        <span class="brand-text">
          <strong class="text-white">SI-DRIPP</strong>
          <span>MKP Store · Malang</span>
        </span>
      </div>

      <div>
        <h2>Sistem Inventaris &amp; POS Grosir HORECA</h2>
        <p>Pengelolaan stok gudang real-time, kasir Point of Sales, dan pemantauan piutang (TOP) terpusat untuk CV Mitra Kembar Pradipta.</p>
      </div>

      <div class="login-art-copy">
        &copy; 2026 CV Mitra Kembar Pradipta · SI-DRIPP
      </div>
    </div>

    <div class="login-form">
      <h1>Masuk ke Sistem</h1>
      <p>Masukkan kredensial akun pegawai Anda untuk melanjutkan.</p>

      <!-- Tangkap Pesan Error / Info dari Backend (Jika ada) -->
      <?php if (isset($_GET['error'])): ?>
        <div class="callout danger">
          <strong>Gagal Masuk:</strong> <?= str_replace('_', ' ', htmlspecialchars($_GET['error'])) ?>
        </div>
      <?php endif; ?>
      <?php if (isset($_GET['pesan'])): ?>
        <div class="callout success">
          <?= str_replace('_', ' ', htmlspecialchars($_GET['pesan'])) ?>
        </div>
      <?php endif; ?>

      <form action="process/login.php" method="POST">
        <div class="field">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" class="input" placeholder="Masukkan username anda..." required>
        </div>

        <div class="field">
          <label for="password">Password</label>
          <div class="password-input-wrap">
            <input type="password" id="password" name="password" class="input" placeholder="********" required>
            <button type="button" class="btn-toggle-password" id="btn-toggle-password" aria-label="Tampilkan kata sandi" aria-pressed="false">
              <svg class="icon-eye-show" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                <circle cx="12" cy="12" r="3"></circle>
              </svg>
              <svg class="icon-eye-hide is-hidden" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                <line x1="1" y1="1" x2="23" y2="23"></line>
              </svg>
            </button>
          </div>
          <div class="text-right mt-2">
            <a href="forgot_password.php" class="text-xs text-primary fw-semibold">Lupa Password?</a>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block mt-2">Masuk ke Sistem</button>
      </form>

      <div class="login-foot">
        <a href="../../index.php" class="text-primary fw-semibold">&larr; Halaman Utama</a>
        <div class="mt-2">&copy; 2026 SI-DRIPP Project Based Learning</div>
      </div>
    </div>

  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      var btnToggle = document.getElementById('btn-toggle-password');
      var passwordInput = document.getElementById('password');
      if (!btnToggle || !passwordInput) return;

      var eyeShow = btnToggle.querySelector('.icon-eye-show');
      var eyeHide = btnToggle.querySelector('.icon-eye-hide');

      btnToggle.addEventListener('click', function () {
        var isPassword = passwordInput.getAttribute('type') === 'password';
        if (isPassword) {
          passwordInput.setAttribute('type', 'text');
          btnToggle.setAttribute('aria-label', 'Sembunyikan kata sandi');
          btnToggle.setAttribute('aria-pressed', 'true');
          if (eyeShow) eyeShow.classList.add('is-hidden');
          if (eyeHide) eyeHide.classList.remove('is-hidden');
        } else {
          passwordInput.setAttribute('type', 'password');
          btnToggle.setAttribute('aria-label', 'Tampilkan kata sandi');
          btnToggle.setAttribute('aria-pressed', 'false');
          if (eyeShow) eyeShow.classList.remove('is-hidden');
          if (eyeHide) eyeHide.classList.add('is-hidden');
        }
      });
    });
  </script>
</body>

</html>
