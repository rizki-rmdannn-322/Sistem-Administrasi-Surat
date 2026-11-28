<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out(array $d, int $code = 200)
{
    http_response_code($code);
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function fail(string $m, int $code = 400) { out(['error' => $m], $code); }

function s($v, int $max): string
{
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}
function cut(string $t, int $n = 70): string
{
    $t = trim(preg_replace('/\s+/u', ' ', $t));
    return mb_strlen($t) > $n ? mb_substr($t, 0, $n) . '…' : $t;
}
function valid_date(string $t): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $t);
    return $d && $d->format('Y-m-d') === $t;
}
function gen_nomor(string $j, string $tgl, int $n): string
{
    $rom = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
    $d = valid_date($tgl) ? new DateTime($tgl) : new DateTime();
    return sprintf('%03d/%s/%s/%d', $n, $j === 'Masuk' ? 'ASM' : 'ASK', $rom[(int)$d->format('n') - 1], (int)$d->format('Y'));
}
function iso(?string $dt): string { return $dt ? date('c', strtotime($dt)) : ''; }

function surat_row(array $r): array
{
    return [
        'id' => (string)$r['id'], 'jenis' => $r['jenis'], 'tanggal' => $r['tanggal'], 'nomor' => $r['nomor'],
        'lembaga' => $r['lembaga'], 'org' => $r['org'], 'isi' => $r['isi'], 'createdAt' => iso($r['created_at']),
        'uid' => (string)($r['user_id'] ?? ''), 'by' => $r['by_nama'] ?? '', 'byEmail' => $r['by_email'] ?? '',
    ];
}
function log_riwayat(string $aksi, ?int $sid, string $jenis, string $nomor, string $detail, array $me): void
{
    db()->prepare('INSERT INTO riwayat (aksi, surat_id, jenis, nomor, detail, at, by_nama) VALUES (?,?,?,?,?,NOW(),?)')
        ->execute([$aksi, $sid, $jenis, $nomor, $detail, $me['nama']]);
}
function need_login(): array
{
    $me = current_user();
    if (!$me) fail('Sesi berakhir. Silakan masuk kembali.', 401);
    return $me;
}
function need_admin(): array
{
    $me = need_login();
    if ($me['role'] !== 'admin') fail('Hanya Admin yang dapat melakukan aksi ini.', 403);
    return $me;
}
function clean_surat(array $in): array
{
    $v = [
        'jenis' => s($in['jenis'] ?? '', 10), 'tanggal' => s($in['tanggal'] ?? '', 10), 'nomor' => s($in['nomor'] ?? '', 100),
        'lembaga' => s($in['lembaga'] ?? '', 255), 'org' => s($in['org'] ?? '', 255), 'isi' => s($in['isi'] ?? '', 2000),
    ];
    if (!in_array($v['jenis'], ['Masuk', 'Keluar'], true)) fail('Jenis surat tidak valid.');
    if (!valid_date($v['tanggal'])) fail('Tanggal tidak valid.');
    if ($v['isi'] === '') fail('Isi surat / perihal wajib diisi.');
    return $v;
}

$action = $_GET['action'] ?? '';
$in = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_decode(file_get_contents('php://input') ?: '[]', true);
    if (!is_array($in)) $in = [];
}
start_session();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action !== 'login') { // login membuat sesi + token baru
    $tok = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!$tok || !hash_equals($_SESSION['csrf'] ?? '', $tok)) fail('Token keamanan tidak valid. Muat ulang halaman.', 403);
}

try {
    switch ($action) {

        /* ---------- Autentikasi ---------- */
        case 'login':
            if (($_SESSION['lock_until'] ?? 0) > time()) fail('Terlalu banyak percobaan. Coba lagi beberapa saat.', 429);
            $email = s($in['email'] ?? '', 190);
            $pw = is_string($in['pw'] ?? null) ? $in['pw'] : '';
            $role = ($in['role'] ?? '') === 'admin' ? 'admin' : 'user';
            $st = db()->prepare('SELECT * FROM users WHERE email = ?');
            $st->execute([$email]);
            $u = $st->fetch();
            $ok = password_verify($pw, $u['password_hash'] ?? '$2y$10$usesomesillystringforsaltuQ3GJ0Qq0Xk1vYk1Zx0q3oYb8T3o6e');
            if (!$u || !$ok) {
                $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
                if ($_SESSION['fails'] >= 5) { $_SESSION['lock_until'] = time() + 60; $_SESSION['fails'] = 0; }
                usleep(300000);
                fail('Email atau kata sandi salah', 401);
            }
            if ($u['role'] !== $role) {
                $n = $u['role'] === 'admin' ? 'Admin' : 'User';
                fail("Akun ini terdaftar sebagai $n. Pilih tab \"$n\" lalu masuk kembali.", 403);
            }
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$u['id'];
            $_SESSION['fails'] = 0;
            out(['me' => current_user(), 'csrf' => csrf_token()]);

        case 'logout':
            $_SESSION = [];
            session_destroy();
            out(['ok' => true]);

        /* ---------- Muat data ---------- */
        case 'bootstrap':
            $me = need_login();
            $pdo = db();
            if ($me['role'] === 'admin') {
                $rows = $pdo->query('SELECT * FROM surat')->fetchAll();
            } else {
                $st = $pdo->prepare('SELECT * FROM surat WHERE user_id = ?');
                $st->execute([$me['uid']]);
                $rows = $st->fetchAll();
            }
            $d = ['me' => $me, 'surat' => array_map('surat_row', $rows)];
            if ($me['role'] === 'admin') {
                $d['riwayat'] = array_map(fn($r) => [
                    'id' => (string)$r['id'], 'aksi' => $r['aksi'], 'sid' => (string)($r['surat_id'] ?? ''), 'jenis' => $r['jenis'],
                    'nomor' => $r['nomor'], 'detail' => $r['detail'], 'at' => iso($r['at']), 'by' => $r['by_nama'] ?? '',
                ], $pdo->query('SELECT * FROM riwayat ORDER BY at DESC, id DESC LIMIT 300')->fetchAll());
                $d['users'] = array_map(fn($r) => [
                    'id' => (string)$r['id'], 'nama' => $r['nama'], 'email' => $r['email'], 'role' => $r['role'], 'createdAt' => iso($r['created_at']),
                ], $pdo->query('SELECT id, nama, email, role, created_at FROM users')->fetchAll());
            }
            out($d);

        /* ---------- Surat ---------- */
        case 'next_nomor':
            need_login();
            $j = s($_GET['jenis'] ?? '', 10);
            if (!in_array($j, ['Masuk', 'Keluar'], true)) fail('Jenis surat tidak valid.');
            $st = db()->prepare('SELECT nilai FROM counters WHERE jenis = ?');
            $st->execute([$j]);
            out(['nomor' => gen_nomor($j, s($_GET['tanggal'] ?? '', 10), (int)$st->fetchColumn() + 1)]);

        case 'surat_save':
            $me = need_login();
            $pdo = db();
            $id = (int)($in['id'] ?? 0);
            $v = clean_surat($in);

            if ($id) { // ubah (Admin)
                need_admin();
                $st = $pdo->prepare('SELECT * FROM surat WHERE id = ?');
                $st->execute([$id]);
                $old = $st->fetch();
                if (!$old) fail('Surat tidak ditemukan.', 404);
                if ($v['nomor'] === '') fail('Nomor agenda wajib diisi.');
                $label = ['jenis' => 'Jenis Surat', 'tanggal' => 'Tanggal', 'nomor' => 'Nomor Agenda', 'lembaga' => 'Lembaga/Instansi', 'org' => 'Organisasi/Perorangan', 'isi' => 'Perihal'];
                $ch = [];
                foreach ($label as $k => $l) if ((string)$old[$k] !== $v[$k]) $ch[] = $l;
                $pdo->prepare('UPDATE surat SET jenis=?, tanggal=?, nomor=?, lembaga=?, org=?, isi=? WHERE id=?')
                    ->execute([$v['jenis'], $v['tanggal'], $v['nomor'], $v['lembaga'], $v['org'], $v['isi'], $id]);
                log_riwayat('ubah', $id, $v['jenis'], $v['nomor'], $ch ? 'Mengubah ' . implode(', ', $ch) : 'Disimpan tanpa perubahan data', $me);
                out(['id' => (string)$id]);
            }

            // tambah — nomor urut dikunci di dalam transaksi agar tidak bentrok
            $pdo->beginTransaction();
            try {
                $st = $pdo->prepare('SELECT nilai FROM counters WHERE jenis = ? FOR UPDATE');
                $st->execute([$v['jenis']]);
                $n = (int)$st->fetchColumn() + 1;
                $pdo->prepare('INSERT INTO counters (jenis, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = ?')->execute([$v['jenis'], $n, $n]);
                $nomor = $v['nomor'] !== '' ? $v['nomor'] : gen_nomor($v['jenis'], $v['tanggal'], $n);
                $pdo->prepare('INSERT INTO surat (jenis, tanggal, nomor, lembaga, org, isi, user_id, by_nama, by_email, created_at) VALUES (?,?,?,?,?,?,?,?,?,NOW())')
                    ->execute([$v['jenis'], $v['tanggal'], $nomor, $v['lembaga'], $v['org'], $v['isi'], $me['uid'], $me['nama'], $me['email']]);
                $new = (int)$pdo->lastInsertId();
                log_riwayat('tambah', $new, $v['jenis'], $nomor, 'Menambahkan surat ' . mb_strtolower($v['jenis']) . ': ' . cut($v['isi']), $me);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            out(['id' => (string)$new], 201);

        case 'surat_delete':
            $me = need_admin();
            $id = (int)($in['id'] ?? 0);
            $st = db()->prepare('SELECT * FROM surat WHERE id = ?');
            $st->execute([$id]);
            $r = $st->fetch();
            if (!$r) fail('Surat tidak ditemukan.', 404);
            db()->prepare('DELETE FROM surat WHERE id = ?')->execute([$id]);
            $who = trim($r['lembaga'] . ' ' . $r['org']);
            log_riwayat('hapus', $id, $r['jenis'], $r['nomor'],
                'Menghapus surat ' . mb_strtolower($r['jenis']) . ($who !== '' ? ' (' . cut($who, 50) . ')' : '') . ': ' . cut($r['isi'], 60), $me);
            out(['ok' => true]);

        case 'riwayat_clear':
            need_admin();
            db()->exec('DELETE FROM riwayat');
            out(['ok' => true]);

        /* ---------- Pengguna (Admin) ---------- */
        case 'user_create':
            $me = need_admin();
            $nama = s($in['nama'] ?? '', 150);
            $email = s($in['email'] ?? '', 190);
            $pw = is_string($in['pw'] ?? null) ? $in['pw'] : '';
            $role = ($in['role'] ?? '') === 'admin' ? 'admin' : 'user';
            if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Data belum lengkap atau email tidak valid.');
            if (mb_strlen($pw) < 6) fail('Kata sandi minimal 6 karakter.');
            try {
                db()->prepare('INSERT INTO users (nama, email, password_hash, role, created_by) VALUES (?,?,?,?,?)')
                    ->execute([$nama, $email, password_hash($pw, PASSWORD_DEFAULT), $role, $me['email']]);
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) === 1062) fail('Email sudah terdaftar.', 409);
                throw $e;
            }
            out(['ok' => true], 201);

        case 'user_role':
            $me = need_admin();
            $id = (int)($in['id'] ?? 0);
            if ((string)$id === $me['uid']) fail('Tidak dapat mengubah peran akun sendiri.');
            $role = ($in['role'] ?? '') === 'admin' ? 'admin' : 'user';
            db()->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $id]);
            out(['ok' => true]);

        case 'user_password':
            need_admin();
            $pw = is_string($in['pw'] ?? null) ? $in['pw'] : '';
            if (mb_strlen($pw) < 6) fail('Kata sandi minimal 6 karakter.');
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), (int)($in['id'] ?? 0)]);
            out(['ok' => true]);

        case 'user_delete':
            $me = need_admin();
            $id = (int)($in['id'] ?? 0);
            if ((string)$id === $me['uid']) fail('Tidak dapat menghapus akun sendiri.');
            db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]); // surat tetap ada (user_id → NULL)
            out(['ok' => true]);

        /* ---------- Pulihkan dari cadangan JSON (juga menerima cadangan versi Firebase) ---------- */
        case 'restore':
            $me = need_admin();
            if (!is_array($in['surat'] ?? null)) fail('File cadangan tidak valid.');
            $pdo = db();
            $baru = $upd = 0;
            $pdo->beginTransaction();
            try {
                foreach ($in['surat'] as $r) {
                    if (!is_array($r)) continue;
                    $v = [
                        'jenis' => s($r['jenis'] ?? '', 10), 'tanggal' => s($r['tanggal'] ?? '', 10), 'nomor' => s($r['nomor'] ?? '', 100),
                        'lembaga' => s($r['lembaga'] ?? '', 255), 'org' => s($r['org'] ?? '', 255), 'isi' => s($r['isi'] ?? '', 2000),
                    ];
                    if (!in_array($v['jenis'], ['Masuk', 'Keluar'], true) || !valid_date($v['tanggal']) || $v['isi'] === '' || $v['nomor'] === '') continue;
                    $ex = null;
                    if (isset($r['id']) && ctype_digit((string)$r['id'])) {
                        $st = $pdo->prepare('SELECT id FROM surat WHERE id = ?');
                        $st->execute([(int)$r['id']]);
                        $ex = $st->fetchColumn();
                    }
                    if (!$ex) {
                        $st = $pdo->prepare('SELECT id FROM surat WHERE jenis = ? AND nomor = ? AND tanggal = ? AND isi = ? LIMIT 1');
                        $st->execute([$v['jenis'], $v['nomor'], $v['tanggal'], $v['isi']]);
                        $ex = $st->fetchColumn();
                    }
                    if ($ex) {
                        $pdo->prepare('UPDATE surat SET jenis=?, tanggal=?, nomor=?, lembaga=?, org=?, isi=? WHERE id=?')
                            ->execute([$v['jenis'], $v['tanggal'], $v['nomor'], $v['lembaga'], $v['org'], $v['isi'], $ex]);
                        $upd++;
                    } else {
                        $ts = isset($r['createdAt']) ? strtotime((string)$r['createdAt']) : false;
                        $pdo->prepare('INSERT INTO surat (jenis, tanggal, nomor, lembaga, org, isi, user_id, by_nama, by_email, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)')
                            ->execute([$v['jenis'], $v['tanggal'], $v['nomor'], $v['lembaga'], $v['org'], $v['isi'], $me['uid'],
                                s($r['by'] ?? '', 150) ?: 'Impor data', s($r['byEmail'] ?? '', 190), date('Y-m-d H:i:s', $ts ?: time())]);
                        $baru++;
                    }
                }
                foreach (is_array($in['riwayat'] ?? null) ? $in['riwayat'] : [] as $a) {
                    if (!is_array($a) || !in_array($a['aksi'] ?? '', ['tambah', 'ubah', 'hapus'], true) || !in_array($a['jenis'] ?? '', ['Masuk', 'Keluar'], true)) continue;
                    $at = date('Y-m-d H:i:s', strtotime((string)($a['at'] ?? '')) ?: time());
                    $st = $pdo->prepare('SELECT 1 FROM riwayat WHERE aksi = ? AND nomor = ? AND at = ? LIMIT 1');
                    $st->execute([$a['aksi'], s($a['nomor'] ?? '', 100), $at]);
                    if ($st->fetchColumn()) continue;
                    $pdo->prepare('INSERT INTO riwayat (aksi, surat_id, jenis, nomor, detail, at, by_nama) VALUES (?,?,?,?,?,?,?)')
                        ->execute([$a['aksi'], null, $a['jenis'], s($a['nomor'] ?? '', 100), s($a['detail'] ?? '', 2000), $at, s($a['by'] ?? '', 150) ?: 'Impor data']);
                }
                // pastikan penghitung nomor otomatis tidak lebih kecil dari jumlah surat
                $pdo->exec('UPDATE counters SET nilai = GREATEST(nilai, (SELECT COUNT(*) FROM surat WHERE surat.jenis = counters.jenis))');
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            out(['baru' => $baru, 'diperbarui' => $upd]);

        default:
            fail('Aksi tidak dikenal.', 404);
    }
} catch (PDOException $e) {
    error_log('[agenda-surat] ' . $e->getMessage());
    fail('Kesalahan database. Periksa config.php dan pastikan database.sql sudah diimpor.', 500);
} catch (Throwable $e) {
    error_log('[agenda-surat] ' . $e->getMessage());
    fail('Terjadi kesalahan pada server.', 500);
}
