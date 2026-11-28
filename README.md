# Sistem Administrasi Surat (PHP + MySQL)

Buku agenda surat masuk & keluar — UNISA Kuningan. Backend: **PHP 8+ (PDO)**, database: **MySQL/MariaDB**.
Tampilan (HTML/CSS/JS) tetap sama; Firebase sudah diganti dengan `api.php` + sesi PHP.

## Instalasi (XAMPP / Laragon / hosting biasa)
1. Salin folder ini ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Buka phpMyAdmin → tab **Import** → pilih `database.sql` (otomatis membuat database `sistem_surat`).
3. Sesuaikan `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` di `config.php`.
4. Buka `http://localhost/<nama-folder>/setup.php` → buat akun **Admin pertama** → lalu **hapus `setup.php`**.
5. Buka `http://localhost/<nama-folder>/` dan masuk.

## Struktur
| File | Fungsi |
|---|---|
| `index.php` | Halaman utama (menyuntikkan status login + token CSRF) |
| `api.php` | Semua endpoint JSON (login, surat, riwayat, pengguna, pulihkan) |
| `config.php` | Koneksi DB, sesi, helper |
| `database.sql` | Skema: `users`, `surat`, `riwayat`, `counters` |
| `setup.php` | Pembuat Admin pertama (hapus setelah dipakai) |
| `script.js`, `style.css`, `docx.js` | Antarmuka & pembuat file Word (berjalan di browser) |

## Catatan
- Kata sandi disimpan dengan `password_hash`; semua query memakai prepared statement; aksi POST dilindungi token CSRF.
- Hak akses dicek di server: User hanya melihat/menambah suratnya sendiri, ubah/hapus/pengguna/riwayat hanya Admin.
- Data disegarkan otomatis tiap 20 detik (pengganti real-time Firestore).
- Admin kini bisa **reset kata sandi** pengguna lewat tombol kunci di menu Pengguna.
- **Pulihkan** menerima file cadangan JSON, termasuk cadangan lama dari versi Firebase (tanpa menggandakan data).
