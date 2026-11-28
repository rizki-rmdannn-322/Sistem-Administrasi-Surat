<?php
declare(strict_types=1);

/* ====== KONFIGURASI (sesuaikan dengan server Anda) ====== */
const DB_HOST = 'localhost';
const DB_NAME = 'sistem_surat';
const DB_USER = 'root';
const DB_PASS = '';
const APP_TZ  = 'Asia/Jakarta';
/* ======================================================== */

date_default_timezone_set(APP_TZ);

function db(): PDO
{
    static $pdo = null;
    if (!$pdo) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $offset = (new DateTime('now', new DateTimeZone(APP_TZ)))->format('P');
        $pdo->exec("SET time_zone = '$offset'");
    }
    return $pdo;
}

function start_session(): void
{
    if (session_status() !== PHP_SESSION_NONE) return;
    session_name('agenda_surat');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

/** Pengguna yang sedang masuk (dibaca ulang dari DB agar perubahan peran/hapus akun langsung berlaku). */
function current_user(): ?array
{
    $id = (int)($_SESSION['uid'] ?? 0);
    if (!$id) return null;
    $st = db()->prepare('SELECT id, nama, email, role FROM users WHERE id = ?');
    $st->execute([$id]);
    $u = $st->fetch();
    if (!$u) { unset($_SESSION['uid']); return null; }
    return ['uid' => (string)$u['id'], 'email' => $u['email'], 'nama' => $u['nama'], 'role' => $u['role']];
}
