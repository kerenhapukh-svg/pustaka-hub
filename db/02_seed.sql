-- =====================================================================
-- PUSTAKA HUB — 02_seed.sql
-- Data uji sintetis (Lampiran C pedoman laporan UAS)
-- Tanggal acuan skenario: 22 Desember 2026
-- Semua akun memakai kata sandi demo: password
--   admin@pustaka.test / petugas1@pustaka.test / petugas2@pustaka.test
--   petugas3@pustaka.test / petugas4@pustaka.test
-- Anggota tidak memiliki akun login (role hanya admin dan petugas).
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- users (5 baris: 1 admin, 4 petugas)
-- ---------------------------------------------------------------------
INSERT INTO users (id, name, email, email_verified_at, password, role, remember_token, created_at, updated_at) VALUES
(1, 'Admin Pustaka',   'admin@pustaka.test',    NULL, '$2y$12$.FFrAQILIgJ469u7aI.vmeblAORHW1fJtuC4qiELbHTu1bPN2O8Uu', 'admin',   NULL, '2026-11-01 08:00:00', '2026-11-01 08:00:00'),
(2, 'Petugas Satu',    'petugas1@pustaka.test', NULL, '$2y$12$.FFrAQILIgJ469u7aI.vmeblAORHW1fJtuC4qiELbHTu1bPN2O8Uu', 'petugas', NULL, '2026-11-01 08:00:00', '2026-11-01 08:00:00'),
(3, 'Petugas Dua',     'petugas2@pustaka.test', NULL, '$2y$12$.FFrAQILIgJ469u7aI.vmeblAORHW1fJtuC4qiELbHTu1bPN2O8Uu', 'petugas', NULL, '2026-11-01 08:00:00', '2026-11-01 08:00:00'),
(4, 'Petugas Tiga',    'petugas3@pustaka.test', NULL, '$2y$12$.FFrAQILIgJ469u7aI.vmeblAORHW1fJtuC4qiELbHTu1bPN2O8Uu', 'petugas', NULL, '2026-11-01 08:00:00', '2026-11-01 08:00:00'),
(5, 'Petugas Empat',   'petugas4@pustaka.test', NULL, '$2y$12$.FFrAQILIgJ469u7aI.vmeblAORHW1fJtuC4qiELbHTu1bPN2O8Uu', 'petugas', NULL, '2026-11-01 08:00:00', '2026-11-01 08:00:00');

-- ---------------------------------------------------------------------
-- anggotas (8 baris; tanpa akun login)
-- ---------------------------------------------------------------------
INSERT INTO anggotas (id, kode_anggota, nama, alamat, no_hp, created_at, updated_at) VALUES
(1, 'A001', 'Rina Kusuma',   'Jl. Mawar No. 2, Sleman',         '081234560001', '2026-11-01 08:05:00', '2026-11-01 08:05:00'),
(2, 'A002', 'Bagas Pratama', 'Jl. Melati No. 7, Yogyakarta',    '081234560002', '2026-11-01 08:05:00', '2026-11-01 08:05:00'),
(3, 'A003', 'Sinta Dewi',    'Jl. Kenanga No. 3, Bantul',       '081234560003', '2026-11-01 08:05:00', '2026-11-01 08:05:00'),
(4, 'A004', 'Yusuf Hidayat', 'Jl. Anggrek No. 12, Sleman',      '081234560004', '2026-11-01 08:05:00', '2026-11-01 08:05:00'),
(5, 'A005', 'Marta Lestari', 'Jl. Flamboyan No. 5, Yogyakarta', '081234560005', '2026-11-01 08:05:00', '2026-11-01 08:05:00'),
(6, 'A006', 'Andi Saputra',  'Jl. Cendana No. 9, Bantul',       '081234560006', '2026-11-02 09:00:00', '2026-11-02 09:00:00'),
(7, 'A007', 'Nur Aini',      'Jl. Teratai No. 4, Sleman',       '081234560007', '2026-11-02 09:00:00', '2026-11-02 09:00:00'),
(8, 'A008', 'Fajar Nugroho', 'Jl. Seroja No. 1, Yogyakarta',    '081234560008', '2026-11-02 09:00:00', '2026-11-02 09:00:00');

-- ---------------------------------------------------------------------
-- kategoris (6 baris; SENI sengaja tanpa buku -> bahan LEFT JOIN)
-- ---------------------------------------------------------------------
INSERT INTO kategoris (id, nama_kategori, created_at, updated_at) VALUES
(1, 'SAINS',     '2026-11-01 08:10:00', '2026-11-01 08:10:00'),
(2, 'FIKSI',     '2026-11-01 08:10:00', '2026-11-01 08:10:00'),
(3, 'SEJARAH',   '2026-11-01 08:10:00', '2026-11-01 08:10:00'),
(4, 'TEKNOLOGI', '2026-11-01 08:10:00', '2026-11-01 08:10:00'),
(5, 'SASTRA',    '2026-11-01 08:10:00', '2026-11-01 08:10:00'),
(6, 'SENI',      '2026-11-01 08:10:00', '2026-11-01 08:10:00');

-- ---------------------------------------------------------------------
-- bukus (13 baris). Kolom stok di bawah adalah STOK AWAL = stok akhir +
-- total eksemplar pada seluruh baris detail (26), karena bila trigger
-- trg_detail_after_insert sudah aktif stok berkurang setiap detail
-- disisipkan; stok akhir per 22-12-2026 ditetapkan oleh UPDATE
-- penyesuaian di bagian bawah (kedua jalur impor berakhir sama).
-- Buku 10 stok akhir 0 (semua eksemplar sedang dipinjam) -> bahan uji gagal.
-- Buku 13 belum pernah dipinjam -> bahan NOT EXISTS.
-- foto NULL: berkas sampul bersifat opsional dan tidak disertakan di repo.
-- ---------------------------------------------------------------------
INSERT INTO bukus (id, judul, pengarang, penerbit, tahun_terbit, stok, lokasi_rak, foto, kategori_id, created_at, updated_at) VALUES
(1,  'Machine Learning untuk Pemula',          'Agus Santoso',          'Penerbit Nusantara',            2020, 6,  'RAK A-01', NULL, 1, '2026-11-01 08:20:00', '2026-12-20 09:00:00'),
(2,  'Fisika untuk Semua',                     'Dewi Kartika',          'Penerbit Cahaya Ilmu',          2018, 5,  'RAK A-02', NULL, 1, '2026-11-01 08:20:00', '2026-12-20 09:00:00'),
(3,  'Sejarah Nusantara Modern',               'Agus Santoso',          'Penerbit Nusantara',            2019, 4,  'RAK B-01', NULL, 3, '2026-11-01 08:20:00', '2026-12-20 09:00:00'),
(4,  'Sejarah Dunia Singkat',                  'Hendra Wijaya',         'Penerbit Aksara',               2017, 8,  'RAK B-02', NULL, 3, '2026-11-01 08:20:00', '2026-12-20 09:00:00'),
(5,  'Laskar Pelangi',                         'Andrea Hirata',         'Bentang Pustaka',               2005, 10, 'RAK C-01', NULL, 2, '2026-11-01 08:20:00', '2026-12-20 09:00:00'),
(6,  'Bumi Manusia',                           'Pramoedya Ananta Toer', 'Hasta Mitra',                   1980, 5,  'RAK C-02', NULL, 2, '2026-11-01 08:20:00', '2026-12-20 09:00:00'),
(7,  'Pulang',                                 'Leila S. Chudori',      'Kepustakaan Populer Gramedia',  2012, 3,  'RAK C-03', NULL, 5, '2026-11-01 08:20:00', '2026-12-20 09:00:00'),
(8,  'Membangun Aplikasi Web dengan Laravel',  'Rizky Pratama',         'Penerbit Info',                 2022, 7,  'RAK D-01', NULL, 4, '2026-11-01 08:20:00', '2026-12-20 09:00:00'),
(9,  'Dasar-Dasar Basis Data',                 'Fathansyah',            'Informatika Bandung',           2015, 5,  'RAK D-02', NULL, 4, '2026-11-01 08:20:00', '2026-12-20 09:00:00'),
(10, 'Belajar Git dan GitHub',                 'Rangga Aditya',         'Penerbit Info',                 2021, 3,  'RAK D-03', NULL, 4, '2026-11-01 08:20:00', '2026-12-20 09:00:00'),
(11, 'Laut Bercerita',                         'Leila S. Chudori',      'Kepustakaan Populer Gramedia',  2017, 5,  'RAK C-04', NULL, 5, '2026-11-01 08:20:00', '2026-12-20 09:00:00'),
(12, 'Basis Data Lanjutan',                    'Alan Fajar',            'Informatika Bandung',           2016, 4,  'RAK D-04', NULL, 4, '2026-11-01 08:20:00', '2026-12-20 09:00:00'),
(13, 'Pengantar Statistika Terapan',           'Sri Mulyani',           'Penerbit Cahaya Ilmu',          2019, 2,  'RAK A-03', NULL, 1, '2026-11-01 08:20:00', '2026-12-20 09:00:00');

-- ---------------------------------------------------------------------
-- peminjamans (14 baris). Semua disisipkan berstatus 'dipinjam' lebih dulu;
-- peminjaman 1-6 diubah menjadi 'dikembalikan' setelah detailnya disisipkan
-- (lihat blok UPDATE terkontrol di bawah) agar trigger tidak menolak detail
-- milik peminjaman selesai.
-- ---------------------------------------------------------------------
INSERT INTO peminjamans (id, anggota_id, user_id, tanggal_pinjam, tanggal_jatuh_tempo, status, created_at, updated_at) VALUES
(1,  1, 2, '2026-11-02', '2026-11-09', 'dipinjam', '2026-11-02 09:00:00', '2026-11-02 09:00:00'),
(2,  2, 2, '2026-11-03', '2026-11-10', 'dipinjam', '2026-11-03 09:00:00', '2026-11-03 09:00:00'),
(3,  3, 3, '2026-11-05', '2026-11-12', 'dipinjam', '2026-11-05 09:00:00', '2026-11-05 09:00:00'),
(4,  4, 2, '2026-11-10', '2026-11-17', 'dipinjam', '2026-11-10 09:00:00', '2026-11-10 09:00:00'),
(5,  1, 3, '2026-11-17', '2026-11-24', 'dipinjam', '2026-11-17 09:00:00', '2026-11-17 09:00:00'),
(6,  5, 2, '2026-11-20', '2026-11-27', 'dipinjam', '2026-11-20 09:00:00', '2026-11-20 09:00:00'),
(7,  1, 2, '2026-12-10', '2026-12-17', 'dipinjam', '2026-12-10 09:00:00', '2026-12-10 09:00:00'),
(8,  2, 2, '2026-12-12', '2026-12-19', 'dipinjam', '2026-12-12 09:00:00', '2026-12-12 09:00:00'),
(9,  3, 3, '2026-12-15', '2026-12-22', 'dipinjam', '2026-12-15 09:00:00', '2026-12-15 09:00:00'),
(10, 4, 2, '2026-12-16', '2026-12-23', 'dipinjam', '2026-12-16 09:00:00', '2026-12-16 09:00:00'),
(11, 5, 3, '2026-12-18', '2026-12-25', 'dipinjam', '2026-12-18 09:00:00', '2026-12-18 09:00:00'),
(12, 1, 2, '2026-12-19', '2026-12-26', 'dipinjam', '2026-12-19 09:00:00', '2026-12-19 09:00:00'),
(13, 2, 3, '2026-12-20', '2026-12-27', 'dipinjam', '2026-12-20 09:00:00', '2026-12-20 09:00:00'),
(14, 3, 2, '2026-12-21', '2026-12-28', 'dipinjam', '2026-12-21 09:00:00', '2026-12-21 09:00:00');

-- ---------------------------------------------------------------------
-- detail_peminjamans (26 baris; satu buku satu baris per peminjaman).
-- kondisi_kembali hanya terisi untuk peminjaman 1-6 yang sudah selesai:
-- peminjaman 6 bernilai 'rusak' (stok tetap dikembalikan karena bukan hilang).
-- ---------------------------------------------------------------------
INSERT INTO detail_peminjamans (id, peminjaman_id, buku_id, jumlah, kondisi_kembali, created_at, updated_at) VALUES
(1,  1,  1,  1, 'baik',  '2026-11-02 09:00:00', '2026-11-09 10:00:00'),
(2,  1,  5,  1, 'baik',  '2026-11-02 09:00:00', '2026-11-09 10:00:00'),
(3,  2,  2,  1, 'baik',  '2026-11-03 09:00:00', '2026-11-14 10:00:00'),
(4,  2,  8,  1, 'baik',  '2026-11-03 09:00:00', '2026-11-14 10:00:00'),
(5,  3,  3,  1, 'baik',  '2026-11-05 09:00:00', '2026-11-12 10:00:00'),
(6,  4,  4,  1, 'baik',  '2026-11-10 09:00:00', '2026-11-20 10:00:00'),
(7,  4,  9,  1, 'baik',  '2026-11-10 09:00:00', '2026-11-20 10:00:00'),
(8,  4,  10, 1, 'baik',  '2026-11-10 09:00:00', '2026-11-20 10:00:00'),
(9,  5,  5,  1, 'baik',  '2026-11-17 09:00:00', '2026-11-24 10:00:00'),
(10, 5,  6,  1, 'baik',  '2026-11-17 09:00:00', '2026-11-24 10:00:00'),
(11, 6,  11, 1, 'rusak', '2026-11-20 09:00:00', '2026-11-30 10:00:00'),
(12, 6,  12, 1, 'rusak', '2026-11-20 09:00:00', '2026-11-30 10:00:00'),
(13, 7,  1,  1, NULL,    '2026-12-10 09:00:00', '2026-12-10 09:00:00'),
(14, 7,  5,  1, NULL,    '2026-12-10 09:00:00', '2026-12-10 09:00:00'),
(15, 8,  2,  1, NULL,    '2026-12-12 09:00:00', '2026-12-12 09:00:00'),
(16, 8,  8,  1, NULL,    '2026-12-12 09:00:00', '2026-12-12 09:00:00'),
(17, 9,  3,  1, NULL,    '2026-12-15 09:00:00', '2026-12-15 09:00:00'),
(18, 9,  9,  1, NULL,    '2026-12-15 09:00:00', '2026-12-15 09:00:00'),
(19, 10, 4,  2, NULL,    '2026-12-16 09:00:00', '2026-12-16 09:00:00'),
(20, 11, 6,  1, NULL,    '2026-12-18 09:00:00', '2026-12-18 09:00:00'),
(21, 11, 8,  1, NULL,    '2026-12-18 09:00:00', '2026-12-18 09:00:00'),
(22, 12, 10, 2, NULL,    '2026-12-19 09:00:00', '2026-12-19 09:00:00'),
(23, 13, 5,  1, NULL,    '2026-12-20 09:00:00', '2026-12-20 09:00:00'),
(24, 13, 11, 1, NULL,    '2026-12-20 09:00:00', '2026-12-20 09:00:00'),
(25, 14, 7,  1, NULL,    '2026-12-21 09:00:00', '2026-12-21 09:00:00'),
(26, 14, 12, 1, NULL,    '2026-12-21 09:00:00', '2026-12-21 09:00:00');

-- ---------------------------------------------------------------------
-- UPDATE terkontrol: peminjaman 1-6 diselesaikan (status -> dikembalikan).
-- Bila trigger sudah aktif, UPDATE ini menulis 6 baris ke log_status_peminjamans;
-- log kemudian disamakan agar kedua jalur impor identik.
-- ---------------------------------------------------------------------
UPDATE peminjamans
   SET status = 'dikembalikan',
       updated_at = CASE id
           WHEN 1 THEN '2026-11-09 10:00:00'
           WHEN 2 THEN '2026-11-14 10:00:00'
           WHEN 3 THEN '2026-11-12 10:00:00'
           WHEN 4 THEN '2026-11-20 10:00:00'
           WHEN 5 THEN '2026-11-24 10:00:00'
           WHEN 6 THEN '2026-11-30 10:00:00'
       END
 WHERE id IN (1, 2, 3, 4, 5, 6);

DELETE FROM log_status_peminjamans;
INSERT INTO log_status_peminjamans (id, peminjaman_id, status_lama, status_baru, diubah_pada) VALUES
(1, 1, 'dipinjam', 'dikembalikan', '2026-11-09 10:00:00'),
(2, 2, 'dipinjam', 'dikembalikan', '2026-11-14 10:00:00'),
(3, 3, 'dipinjam', 'dikembalikan', '2026-11-12 10:00:00'),
(4, 4, 'dipinjam', 'dikembalikan', '2026-11-20 10:00:00'),
(5, 5, 'dipinjam', 'dikembalikan', '2026-11-24 10:00:00'),
(6, 6, 'dipinjam', 'dikembalikan', '2026-11-30 10:00:00');

-- ---------------------------------------------------------------------
-- Penyesuaian stok akhir per 22-12-2026: stok = eksemplar tersedia saat ini.
-- ---------------------------------------------------------------------
UPDATE bukus
   SET stok = CASE id
       WHEN 1  THEN 4  WHEN 2  THEN 3  WHEN 3  THEN 2  WHEN 4  THEN 5
       WHEN 5  THEN 6  WHEN 6  THEN 3  WHEN 7  THEN 2  WHEN 8  THEN 4
       WHEN 9  THEN 3  WHEN 10 THEN 0  WHEN 11 THEN 3  WHEN 12 THEN 2
       WHEN 13 THEN 2
       ELSE stok END;

-- ---------------------------------------------------------------------
-- pengembalians: satu baris per peminjaman (14 baris).
--   1-6  sudah diproses: user_id, tanggal_kembali, denda (hari x Rp1.000)
--   7-14 belum diproses: user_id/tanggal_kembali NULL, denda 0
-- ---------------------------------------------------------------------
INSERT INTO pengembalians (id, peminjaman_id, user_id, tanggal_kembali, denda, created_at, updated_at) VALUES
(1,  1,  2,    '2026-11-09', 0,     '2026-11-09 10:00:00', '2026-11-09 10:00:00'),
(2,  2,  2,    '2026-11-14', 4000,  '2026-11-14 10:00:00', '2026-11-14 10:00:00'),
(3,  3,  3,    '2026-11-12', 0,     '2026-11-12 10:00:00', '2026-11-12 10:00:00'),
(4,  4,  2,    '2026-11-20', 3000,  '2026-11-20 10:00:00', '2026-11-20 10:00:00'),
(5,  5,  3,    '2026-11-24', 0,     '2026-11-24 10:00:00', '2026-11-24 10:00:00'),
(6,  6,  2,    '2026-11-30', 3000,  '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(7,  7,  NULL, NULL,         0,     '2026-12-10 09:00:00', '2026-12-10 09:00:00'),
(8,  8,  NULL, NULL,         0,     '2026-12-12 09:00:00', '2026-12-12 09:00:00'),
(9,  9,  NULL, NULL,         0,     '2026-12-15 09:00:00', '2026-12-15 09:00:00'),
(10, 10, NULL, NULL,         0,     '2026-12-16 09:00:00', '2026-12-16 09:00:00'),
(11, 11, NULL, NULL,         0,     '2026-12-18 09:00:00', '2026-12-18 09:00:00'),
(12, 12, NULL, NULL,         0,     '2026-12-19 09:00:00', '2026-12-19 09:00:00'),
(13, 13, NULL, NULL,         0,     '2026-12-20 09:00:00', '2026-12-20 09:00:00'),
(14, 14, NULL, NULL,         0,     '2026-12-21 09:00:00', '2026-12-21 09:00:00');
