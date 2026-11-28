<?php
/* Pembuatan Admin pertama. Hanya bisa dipakai saat tabel users masih kosong.
   Setelah selesai, HAPUS file ini dari server. */
require __DIR__ . '/config.php';
start_session();
header('Content-Type: text/html; charset=utf-8');
$msg = ''; $done = false;
try {
    $pdo = db();
    $kosong = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0;
} catch (Throwable $e) {
    exit('Database belum siap. Periksa config.php dan impor database.sql terlebih dahulu.');
}
if ($kosong && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) exit('Token tidak valid.');
    $nama = trim($_POST['nama'] ?? ''); $email = trim($_POST['email'] ?? ''); $pw = $_POST['pw'] ?? '';
    if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $msg = 'Nama / email tidak valid.';
    elseif (mb_strlen($pw) < 8) $msg = 'Kata sandi minimal 8 karakter.';
    else {
        $pdo->prepare("INSERT INTO users (nama, email, password_hash, role, created_by) VALUES (?,?,?,'admin','setup')")
            ->execute([$nama, $email, password_hash($pw, PASSWORD_DEFAULT)]);
        $done = true;
    }
}
?>
<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Setup Admin</title>
<style>body{font-family:system-ui,sans-serif;background:#eef3fb;display:grid;place-items:center;min-height:100vh;margin:0}
.c{background:#fff;padding:28px;border-radius:14px;box-shadow:0 8px 30px #1e3a8a22;width:min(380px,92vw)}
input,button{width:100%;padding:11px;margin:6px 0 12px;border:1px solid #cbd5e1;border-radius:8px;font:inherit;box-sizing:border-box}
button{background:#1d4ed8;color:#fff;border:0;cursor:pointer}.e{color:#b91c1c}.o{color:#15803d}</style></head><body><div class="c">
<h2>Setup Admin Pertama</h2>
<?php if ($done): ?>
  <p class="o">Admin berhasil dibuat. <b>Hapus file setup.php</b> dari server, lalu <a href="index.php">masuk di sini</a>.</p>
<?php elseif (!$kosong): ?>
  <p class="e">Setup sudah pernah dijalankan. Hapus file ini dari server.</p>
<?php else: ?>
  <?php if ($msg): ?><p class="e"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
  <form method="post"><input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
    <label>Nama lengkap</label><input name="nama" required>
    <label>Email</label><input type="email" name="email" required>
    <label>Kata sandi (min. 8 karakter)</label><input type="password" name="pw" required>
    <button>Buat Admin</button></form>
<?php endif; ?>
</div></body></html>
