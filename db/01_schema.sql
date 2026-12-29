-- =====================================================================
-- PUSTAKA HUB — 01_schema.sql
-- DDL lengkap basis data (Lampiran B pedoman laporan UAS)
-- DBMS uji : MariaDB 10.4.32 (XAMPP) — kompatibel MySQL 8.x
-- Urutan impor: 01_schema -> 02_seed -> 06_function -> 07_procedure
--               -> 04_view -> 05_trigger -> 03_queries
-- Catatan: tabel pendukung framework (sessions, cache, jobs, migrations)
--          dibuat oleh `php artisan migrate` dan tidak termasuk domain.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS pustaka_hub
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pustaka_hub;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS log_status_peminjamans;
DROP TABLE IF EXISTS pengembalians;
DROP TABLE IF EXISTS detail_peminjamans;
DROP TABLE IF EXISTS peminjamans;
DROP TABLE IF EXISTS bukus;
DROP TABLE IF EXISTS kategoris;
DROP TABLE IF EXISTS anggotas;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. users — akun login panel. Sejak revisi 28 Desember 2026 anggota tidak
--    lagi memiliki akun login; peran hanya admin dan petugas.
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name               VARCHAR(255)    NOT NULL,
    email              VARCHAR(255)    NOT NULL,
    email_verified_at  TIMESTAMP       NULL DEFAULT NULL,
    password           VARCHAR(255)    NOT NULL,             -- hash bcrypt, bukan teks asli
    role               VARCHAR(255)    NOT NULL DEFAULT 'petugas',
    remember_token     VARCHAR(100)    NULL DEFAULT NULL,
    created_at         TIMESTAMP       NULL DEFAULT NULL,
    updated_at         TIMESTAMP       NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY users_email_unique (email),
    CONSTRAINT chk_users_role CHECK (role IN ('admin', 'petugas'))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. anggotas — data keanggotaan perpustakaan (master).
--    Kolom user_id dihapus pada 28 Desember 2026 (anggota tidak login).
-- ---------------------------------------------------------------------
CREATE TABLE anggotas (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode_anggota   VARCHAR(255)    NOT NULL,
    nama           VARCHAR(255)    NOT NULL,
    alamat         TEXT            NULL,
    no_hp          VARCHAR(255)    NULL,
    created_at     TIMESTAMP       NULL DEFAULT NULL,
    updated_at     TIMESTAMP       NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY anggotas_kode_anggota_unique (kode_anggota)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. kategoris — master kategori buku
-- ---------------------------------------------------------------------
CREATE TABLE kategoris (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_kategori  VARCHAR(255)    NOT NULL,
    created_at     TIMESTAMP       NULL DEFAULT NULL,
    updated_at     TIMESTAMP       NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY kategoris_nama_kategori_unique (nama_kategori)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. bukus — master buku. foto menyimpan nama berkas sampul (bukan isi
--    gambar); lokasi_rak ditambahkan 17 Desember 2026.
-- ---------------------------------------------------------------------
CREATE TABLE bukus (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    judul          VARCHAR(255)    NOT NULL,
    pengarang      VARCHAR(255)    NOT NULL,
    penerbit       VARCHAR(255)    NULL DEFAULT NULL,
    tahun_terbit   YEAR            NULL DEFAULT NULL,
    stok           INT UNSIGNED    NOT NULL DEFAULT 0,       -- eksemplar siap pinjam
    lokasi_rak     VARCHAR(50)     NULL DEFAULT NULL,
    foto           VARCHAR(255)    NULL DEFAULT NULL,
    kategori_id    BIGINT UNSIGNED NOT NULL,
    created_at     TIMESTAMP       NULL DEFAULT NULL,
    updated_at     TIMESTAMP       NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY bukus_judul_pengarang_unique (judul, pengarang),
    KEY bukus_kategori_id_foreign (kategori_id),
    CONSTRAINT bukus_kategori_id_foreign FOREIGN KEY (kategori_id)
        REFERENCES kategoris (id),
    CONSTRAINT chk_bukus_stok CHECK (stok >= 0),
    CONSTRAINT chk_bukus_tahun CHECK (tahun_terbit IS NULL OR tahun_terbit BETWEEN 1900 AND 2100)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. peminjamans — transaksi peminjaman (header)
-- ---------------------------------------------------------------------
CREATE TABLE peminjamans (
    id                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    anggota_id            BIGINT UNSIGNED NOT NULL,
    user_id               BIGINT UNSIGNED NOT NULL,
    tanggal_pinjam        DATE            NOT NULL,
    tanggal_jatuh_tempo   DATE            NOT NULL,
    status                VARCHAR(255)    NOT NULL DEFAULT 'dipinjam',
    created_at            TIMESTAMP       NULL DEFAULT NULL,
    updated_at            TIMESTAMP       NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY peminjamans_anggota_id_foreign (anggota_id),
    KEY peminjamans_user_id_foreign (user_id),
    KEY idx_peminjaman_status_tempo (status, tanggal_jatuh_tempo),
    KEY idx_peminjaman_tanggal (tanggal_pinjam),
    CONSTRAINT peminjamans_anggota_id_foreign FOREIGN KEY (anggota_id)
        REFERENCES anggotas (id),
    CONSTRAINT peminjamans_user_id_foreign FOREIGN KEY (user_id)
        REFERENCES users (id),
    CONSTRAINT chk_peminjaman_status CHECK (status IN ('dipinjam', 'dikembalikan')),
    CONSTRAINT chk_peminjaman_tanggal CHECK (tanggal_jatuh_tempo >= tanggal_pinjam)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. detail_peminjamans — baris buku per peminjaman.
--    kondisi_kembali dicatat per buku sejak 27 Desember 2026 (sebelumnya
--    satu kondisi untuk seluruh pengembalian); NULL berarti belum kembali.
-- ---------------------------------------------------------------------
CREATE TABLE detail_peminjamans (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    peminjaman_id    BIGINT UNSIGNED NOT NULL,
    buku_id          BIGINT UNSIGNED NOT NULL,
    jumlah           INT UNSIGNED    NOT NULL DEFAULT 1,
    kondisi_kembali  VARCHAR(255)    NULL DEFAULT NULL,
    created_at       TIMESTAMP       NULL DEFAULT NULL,
    updated_at       TIMESTAMP       NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY detail_peminjaman_buku_unique (peminjaman_id, buku_id),
    KEY detail_peminjamans_peminjaman_id_foreign (peminjaman_id),
    KEY detail_peminjamans_buku_id_foreign (buku_id),
    CONSTRAINT detail_peminjamans_peminjaman_id_foreign FOREIGN KEY (peminjaman_id)
        REFERENCES peminjamans (id) ON DELETE CASCADE,
    CONSTRAINT detail_peminjamans_buku_id_foreign FOREIGN KEY (buku_id)
        REFERENCES bukus (id),
    CONSTRAINT chk_detail_jumlah CHECK (jumlah >= 1),
    CONSTRAINT chk_detail_kondisi CHECK (kondisi_kembali IS NULL
        OR kondisi_kembali IN ('baik', 'rusak', 'hilang'))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. pengembalians — satu baris per peminjaman (1:1), dibuat kosong saat
--    peminjaman dicatat lalu diisi ketika buku kembali. tanggal_kembali
--    dan user_id boleh NULL selama belum diproses; denda = hari terlambat
--    x Rp1.000, dihitung procedure. Kolom jumlah_hari_terlambat dihapus
--    pada 21 Desember 2026.
-- ---------------------------------------------------------------------
CREATE TABLE pengembalians (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    peminjaman_id     BIGINT UNSIGNED NOT NULL,
    user_id           BIGINT UNSIGNED NULL DEFAULT NULL,
    tanggal_kembali   DATE            NULL DEFAULT NULL,
    denda             INT UNSIGNED    NOT NULL DEFAULT 0,
    created_at        TIMESTAMP       NULL DEFAULT NULL,
    updated_at        TIMESTAMP       NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY pengembalians_peminjaman_id_unique (peminjaman_id),
    KEY pengembalians_user_id_foreign (user_id),
    CONSTRAINT pengembalians_peminjaman_id_foreign FOREIGN KEY (peminjaman_id)
        REFERENCES peminjamans (id),
    CONSTRAINT pengembalians_user_id_foreign FOREIGN KEY (user_id)
        REFERENCES users (id),
    CONSTRAINT chk_pengembalian_denda CHECK (denda >= 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. log_status_peminjamans — tabel audit yang diisi TRIGGER
--    trg_peminjaman_after_update setiap status peminjaman berubah.
-- ---------------------------------------------------------------------
CREATE TABLE log_status_peminjamans (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    peminjaman_id  BIGINT UNSIGNED NOT NULL,
    status_lama    VARCHAR(15)     NULL DEFAULT NULL,
    status_baru    VARCHAR(15)     NOT NULL,
    diubah_pada    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_log_status_peminjaman (peminjaman_id),
    CONSTRAINT log_status_peminjamans_peminjaman_id_foreign FOREIGN KEY (peminjaman_id)
        REFERENCES peminjamans (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Contoh ALTER terkontrol (lingkungan uji, dijalankan manual saat demo):
--   ALTER TABLE bukus ADD COLUMN edisi VARCHAR(20) NULL AFTER penerbit;
--   ALTER TABLE bukus DROP COLUMN edisi;
-- ---------------------------------------------------------------------
