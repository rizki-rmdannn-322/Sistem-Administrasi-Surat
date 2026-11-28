<?php
require __DIR__ . '/config.php';
start_session();
header('Cache-Control: no-store');
try { $me = current_user(); } catch (Throwable $e) { $me = null; }
$boot = ['me' => $me, 'csrf' => csrf_token()];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#1d4ed8">
  <title>Buku Agenda Surat Masuk Dan Keluar</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>

<body>
  <!-- HALAMAN LOGIN (Admin & User) -->
  <section class="login-page" id="login-page" aria-label="Masuk">
    <aside class="login-story" id="login-info">
      <i class="orb o1"></i><i class="orb o2"></i>
      <div class="login-university">
        <span class="logo-tile"><img src="logo unisa.png.jpg" alt="Logo Universitas Islam Al-Ihya Kuningan" onerror="this.style.display='none'"></span>
        <div><strong>UNISA Kuningan</strong><span>Universitas Islam Al-Ihya Kuningan</span></div>
      </div>

      <div class="login-story-copy">
        <span class="login-kicker">SISTEM ADMINISTRASI SURAT MASUK & KELUAR</span>
        <h1>Kelola Administrasi Surat Punya Kamu Jadi Lebih Cepat & Mudah</h1>
        <p>Ruang kerja digital untuk Pencatatan Surat Masuk dan Keluar yang tertata, terlacak, dan kamu siap diunduh dalam bentuk Dokumen Word.</p>
        <ul class="login-points">
          <li><span data-ic="inbox"></span>Catat surat masuk &amp; keluar</li>
          <li><span data-ic="doc"></span>Unduh lembar agenda Surat ke Word</li>
          <li><span data-ic="shield"></span>Akses sesuai peran Admin / User</li>
        </ul>
        <button type="button" class="login-cta" data-scroll="login-main">Kembali ke Login <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 15l-6-6-6 6"/></svg></button>
      </div>

      <div class="login-art" aria-hidden="true">
        <div class="art-card"><div class="art-head"><span data-ic="mail"></span><b></b></div><i></i><i></i><i class="s"></i><em></em></div>
        <div class="art-chip c1"><span data-ic="inbox"></span>Surat Masuk</div>
        <div class="art-chip c2"><span data-ic="send"></span>Surat Keluar</div>
        <div class="art-chip c3"><span data-ic="doc"></span>.docx</div>
      </div>

      <div class="login-story-foot"><span class="status-mark"></span>Sistem Administrasi kampus, kini lebih terhubung</div>
      <button type="button" class="scroll-cue" data-scroll="login-main" aria-label="Kembali ke form masuk"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 15l-6-6-6 6"/></svg><span>Kembali ke login</span></button>
    </aside>

    <main class="login-main" id="login-main">
      <div class="login-mobile-brand">
        <span class="logo-tile"><img src="logo unisa.png.jpg" alt="Logo" onerror="this.style.display='none'"></span>
        <span>UNISA Kuningan</span>
      </div>
      <div class="login-form-wrap">
        <div class="login-app-mark"><span data-ic="mail"></span></div>
        <p class="login-eyebrow">BUKU AGENDA SURAT MASUK & KELUAR</p>
        <h2>Selamat Datang</h2>
        <p class="login-intro">Pilih status akun Kamu, lalu masuk menggunakan email dan kata sandi.</p>

        <div class="role-tab" id="role-tab" data-v="user" role="tablist" aria-label="Status akun">
          <i class="role-pill"></i>
          <button type="button" class="on" data-role-pick="user" role="tab"><span data-ic="user"></span>User</button>
           <button type="button" data-role-pick="admin" role="tab"><span data-ic="shield"></span>Admin</button>
        </div>

        <div class="login-error" id="login-error" role="alert" hidden></div>
        <form id="lg" class="login-form" novalidate>
          <div class="login-field">
            <label for="login-email">Email</label>
            <div class="login-input-wrap"><span data-ic="mail" aria-hidden="true"></span><input id="login-email" type="email" name="email" autocomplete="username" placeholder="contoh:nama@unisa.ac.id" required></div>
            <small class="login-field-error" data-error-for="email" hidden>Masukkan alamat email yang valid.</small>
          </div>
          <div class="login-field">
            <label for="login-password">Kata sandi</label>
            <div class="login-input-wrap"><span data-ic="lock" aria-hidden="true"></span><input id="login-password" type="password" name="pw" autocomplete="current-password" placeholder="Masukkan kata sandi" required><button type="button" class="pwt" aria-label="Tampilkan kata sandi"><span data-ic="eye"></span></button></div>
            <small class="login-field-error" data-error-for="pw" hidden>Masukkan kata sandi Kamu.</small>
          </div>
          <button class="login-submit" type="submit" id="login-submit"><span class="login-spinner" aria-hidden="true"></span><span class="login-submit-label">Masuk sebagai User</span><span class="login-submit-arrow" aria-hidden="true">&#8594;</span></button>
        </form>
        <p class="login-secure"><span data-ic="shield" aria-hidden="true"></span>Akun dibuat &amp; dikelola oleh administrator</p>
      </div>
      <button type="button" class="down-cue" data-scroll="login-info"><span>Tentang sistem</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button>
      <div class="login-copyright">&copy; <span id="login-year"></span> Universitas Islam Al-Ihya Kuningan</div>
    </main>
  </section>

  <!-- APLIKASI -->
  <div id="app-shell" hidden>
    <aside class="side" id="side">
      <div class="sb-brand">
        <span class="logo-tile"><img src="logo unisa.png.jpg" alt="Logo" onerror="this.style.display='none'"></span>
        <div><strong>UNISA Kuningan</strong><span>Buku Agenda Surat</span></div>
      </div>
      <div class="sb-label">MENU</div>
      <nav class="sb-nav" id="side-nav" aria-label="Menu utama"></nav>
      <div class="sb-note" id="side-note"></div>
    </aside>

    <div class="col">
      <header class="top">
        <div class="wrap hd">
          <div class="mb-brand"><span class="logo-tile"><img src="logo unisa.png.jpg" alt="Logo" onerror="this.style.display='none'"></span><strong>Agenda Surat</strong></div>
          <div class="search" id="sbox">
            <span id="sIc"></span>
            <input id="gs" placeholder="Cari nomor agenda, instansi, perihal...   ( tekan / )" autocomplete="off">
            <button id="gc" aria-label="Hapus"></button>
          </div>
          <div class="sp"></div>
          <div class="chip-d" id="dt"></div>
          <div class="me" id="me"></div>
          <button class="ibtn" id="out" title="Keluar akun" aria-label="Keluar akun"></button>
        </div>
      </header>

      <main>
        <div class="wrap">
          <div id="view" class="view"></div>
        </div>
      </main>

      <footer>
        Copyright &copy; <span id="yr"></span> by <strong>Muhamad Rizki Ramdani</strong><br>
        Sistem Administrasi Buku Agenda Surat Masuk dan Keluar
      </footer>
    </div>

    <nav class="dock" id="dock" aria-label="Menu utama (ponsel)"></nav>
    <div class="ov" id="ov">
      <div class="md" id="md"></div>
    </div>
  </div>

  <div class="toasts" id="toasts"></div>
  <input type="file" id="file" accept=".json,application/json" hidden>
  <script>window.BOOT = <?= json_encode($boot, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;</script>
  <script src="docx.js"></script>
  <script src="script.js"></script>
  <script>
    // Gulir halus antar-layar pada halaman masuk
    document.addEventListener("click", function (e) {
      var b = e.target.closest("[data-scroll]");
      if (!b) return;
      var t = document.getElementById(b.dataset.scroll);
      if (t) t.scrollIntoView({ behavior: "smooth", block: "start" });
    });
  </script>
</body>
</html>
