-- Sistem Administrasi Surat — skema MySQL / MariaDB
CREATE DATABASE IF NOT EXISTS sistem_surat CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sistem_surat;

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama          VARCHAR(150) NOT NULL,
  email         VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','user') NOT NULL DEFAULT 'user',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_by    VARCHAR(190) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS surat (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  jenis      ENUM('Masuk','Keluar') NOT NULL,
  tanggal    DATE NOT NULL,
  nomor      VARCHAR(100) NOT NULL,
  lembaga    VARCHAR(255) NOT NULL DEFAULT '',
  org        VARCHAR(255) NOT NULL DEFAULT '',
  isi        TEXT NOT NULL,
  user_id    INT UNSIGNED NULL,
  by_nama    VARCHAR(150) NULL,
  by_email   VARCHAR(190) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_tanggal (tanggal),
  KEY idx_jenis (jenis),
  KEY idx_user (user_id),
  CONSTRAINT fk_surat_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS riwayat (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  aksi     ENUM('tambah','ubah','hapus') NOT NULL,
  surat_id INT UNSIGNED NULL,
  jenis    ENUM('Masuk','Keluar') NOT NULL,
  nomor    VARCHAR(100) NOT NULL,
  detail   TEXT NOT NULL,
  at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  by_nama  VARCHAR(150) NULL,
  KEY idx_at (at)
) ENGINE=InnoDB;

-- Penghitung nomor agenda otomatis (pengganti meta/counters di Firestore)
CREATE TABLE IF NOT EXISTS counters (
  jenis ENUM('Masuk','Keluar') NOT NULL PRIMARY KEY,
  nilai INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;
INSERT IGNORE INTO counters (jenis, nilai) VALUES ('Masuk', 0), ('Keluar', 0);
