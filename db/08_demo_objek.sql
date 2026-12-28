-- =====================================================================
-- PUSTAKA HUB — 08_demo_objek.sql
-- Demonstrasi TRIGGER, PROCEDURE, dan FUNCTION dengan bukti sebelum/sesudah
-- (Lampiran G — bukti eksekusi SQL-08, SQL-09, SQL-10).
-- Seluruh perubahan dibatalkan dengan ROLLBACK di akhir sehingga data uji
-- kembali seperti semula. Jalankan dengan:
--   php artisan pustaka:sql db/08_demo_objek.sql --continue
-- =====================================================================

START TRANSACTION;

-- ---------------------------------------------------------------------
-- UJI-01 TRIGGER stok: insert detail mengurangi stok buku 7 (awal 2)
-- ---------------------------------------------------------------------
SELECT id, judul, stok AS stok_sebelum FROM bukus WHERE id = 7;

INSERT INTO peminjamans (anggota_id, user_id, tanggal_pinjam, tanggal_jatuh_tempo, status, created_at, updated_at)
VALUES (6, 2, '2026-12-22', '2026-12-29', 'dipinjam', NOW(), NOW());
SET @id_uji = LAST_INSERT_ID();
SELECT @id_uji AS id_peminjaman_uji;

INSERT INTO detail_peminjamans (peminjaman_id, buku_id, jumlah, created_at, updated_at)
VALUES (@id_uji, 7, 1, NOW(), NOW());

SELECT id, judul, stok AS stok_sesudah FROM bukus WHERE id = 7;

-- ---------------------------------------------------------------------
-- UJI-02 TRIGGER gagal: jumlah 3 melebihi stok buku 13 (stok 2) -> DITOLAK
-- ---------------------------------------------------------------------
INSERT INTO detail_peminjamans (peminjaman_id, buku_id, jumlah, created_at, updated_at)
VALUES (@id_uji, 13, 3, NOW(), NOW());

-- ---------------------------------------------------------------------
-- UJI-03 TRIGGER gagal: detail pada peminjaman 1 yang sudah dikembalikan -> DITOLAK
-- ---------------------------------------------------------------------
INSERT INTO detail_peminjamans (peminjaman_id, buku_id, jumlah, created_at, updated_at)
VALUES (1, 8, 1, NOW(), NOW());

-- ---------------------------------------------------------------------
-- UJI-04 PROCEDURE pengembalian peminjaman 14 (jatuh tempo 28-12, kembali 30-12)
--        Kondisi tiap buku diisi lebih dulu (desain baru: kondisi per buku).
--        stok buku 7 dan 12 masing-masing 2 -> harus menjadi 3
-- ---------------------------------------------------------------------
UPDATE detail_peminjamans SET kondisi_kembali = 'baik' WHERE peminjaman_id = 14;

SELECT id, status, tanggal_jatuh_tempo FROM peminjamans WHERE id = 14;
SELECT id, judul, stok AS stok_sebelum FROM bukus WHERE id IN (7, 12);

CALL sp_proses_pengembalian(14, 3, '2026-12-30', @hari, @denda);
SELECT @hari AS hari_terlambat, @denda AS denda;

SELECT id, status FROM peminjamans WHERE id = 14;
SELECT peminjaman_id, user_id, tanggal_kembali, denda
  FROM pengembalians WHERE peminjaman_id = 14;
SELECT id, judul, stok AS stok_sesudah FROM bukus WHERE id IN (7, 12);
SELECT peminjaman_id, status_lama, status_baru, diubah_pada
  FROM log_status_peminjamans WHERE peminjaman_id = 14;

-- ---------------------------------------------------------------------
-- UJI-05 PROCEDURE gagal: peminjaman 14 sudah dikembalikan -> DITOLAK
-- ---------------------------------------------------------------------
CALL sp_proses_pengembalian(14, 3, '2026-12-31', @hari, @denda);

-- ---------------------------------------------------------------------
-- UJI-06 PROCEDURE gagal: tanggal kembali sebelum tanggal pinjam -> DITOLAK
-- ---------------------------------------------------------------------
CALL sp_proses_pengembalian(7, 2, '2026-12-01', @hari, @denda);

-- ---------------------------------------------------------------------
-- UJI-07 FUNCTION: denda dua kasus
-- ---------------------------------------------------------------------
SELECT fn_hari_terlambat('2026-12-28', '2026-12-30') AS hari_uji1,
       fn_hitung_denda('2026-12-28', '2026-12-30')   AS denda_uji1;
SELECT fn_hari_terlambat('2026-12-28', '2026-12-28') AS hari_uji2,
       fn_hitung_denda('2026-12-28', '2026-12-28')   AS denda_uji2;

-- ---------------------------------------------------------------------
-- UJI-08 PROCEDURE dengan kondisi berbeda per buku (peminjaman 8):
--        buku 2 'hilang' (stok tetap 3), buku 8 'baik' (stok 4 -> 5)
--        jatuh tempo 19-12, kembali 30-12 -> 11 hari, denda 11.000
-- ---------------------------------------------------------------------
UPDATE detail_peminjamans SET kondisi_kembali = 'hilang' WHERE peminjaman_id = 8 AND buku_id = 2;
UPDATE detail_peminjamans SET kondisi_kembali = 'baik'   WHERE peminjaman_id = 8 AND buku_id = 8;

SELECT id, judul, stok AS stok_sebelum FROM bukus WHERE id IN (2, 8);

CALL sp_proses_pengembalian(8, 2, '2026-12-30', @hari, @denda);
SELECT @hari AS hari_terlambat_uji8, @denda AS denda_uji8;
SELECT id, judul, stok AS stok_sesudah FROM bukus WHERE id IN (2, 8);

-- ---------------------------------------------------------------------
-- Kembalikan data uji ke kondisi semula
-- ---------------------------------------------------------------------
ROLLBACK;

SELECT 'ROLLBACK selesai — data uji kembali seperti semula' AS keterangan;
SELECT id, judul, stok AS stok_setelah_rollback FROM bukus WHERE id IN (2, 7, 8, 12);
SELECT status AS status_peminjaman_14_setelah_rollback FROM peminjamans WHERE id = 14;
