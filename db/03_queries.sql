-- =====================================================================
-- PUSTAKA HUB — 03_queries.sql
-- Kumpulan query untuk bukti SQL-02 s.d. SQL-07 (Lampiran D)
-- Aman dijalankan berulang: DML di Bagian A menghapus kembali data ujinya.
-- Data acuan: db/02_seed.sql (tanggal acuan 22-12-2026).
-- =====================================================================

-- =====================================================================
-- BAGIAN A — DML (SQL-02)
-- =====================================================================

-- A1. INSERT terkontrol: menambah kategori uji yang belum dipakai buku.
SELECT COUNT(*) AS jumlah_kategori_sebelum FROM kategoris;

INSERT INTO kategoris (nama_kategori, created_at, updated_at)
VALUES ('KATEGORI UJI', NOW(), NOW());

SELECT id, nama_kategori, created_at
  FROM kategoris
 WHERE nama_kategori = 'KATEGORI UJI';

-- A2. UPDATE terarah: ganti nama satu baris berdasarkan kondisi lama yang unik.
SELECT id, nama_kategori
  FROM kategoris
 WHERE nama_kategori = 'KATEGORI UJI';

UPDATE kategoris
   SET nama_kategori = 'KATEGORI UJI (DIUBAH)', updated_at = NOW()
 WHERE nama_kategori = 'KATEGORI UJI';

SELECT id, nama_kategori, updated_at
  FROM kategoris
 WHERE nama_kategori = 'KATEGORI UJI (DIUBAH)';

-- A3. DELETE terarah: hapus baris uji yang sama, lalu buktikan sudah tidak ada.
DELETE FROM kategoris
 WHERE nama_kategori = 'KATEGORI UJI (DIUBAH)';

SELECT COUNT(*) AS sisa_baris_uji
  FROM kategoris
 WHERE nama_kategori LIKE 'KATEGORI UJI%';

SELECT COUNT(*) AS jumlah_kategori_sesudah FROM kategoris;

-- =====================================================================
-- BAGIAN B — SELECT, FROM, WHERE, ORDER BY (SQL-03)
-- =====================================================================

-- B1. Filter dua kondisi dengan AND + BETWEEN + ORDER BY multi-kolom.
SELECT id, judul, pengarang, tahun_terbit, stok
  FROM bukus
 WHERE stok > 0
   AND tahun_terbit BETWEEN 2015 AND 2022
 ORDER BY tahun_terbit DESC, judul ASC;

-- B2. Variasi LIKE, OR, IN: buku bertema "basis" atau pengarang "Agus"
--     pada kategori SAINS/SEJARAH/TEKNOLOGI.
SELECT b.id, b.judul, b.pengarang, k.nama_kategori, b.stok
  FROM bukus b
  JOIN kategoris k ON k.id = b.kategori_id
 WHERE (b.judul LIKE '%basis%' OR b.pengarang LIKE '%agus%')
   AND b.kategori_id IN (1, 3, 4)
 ORDER BY b.judul;

-- B3. Operator IS NULL: pengembalian yang belum diproses (baris sudah ada
--     tetapi tanggal_kembali masih NULL).
SELECT pg.id, pg.peminjaman_id, pg.tanggal_kembali, pg.denda
  FROM pengembalians pg
 WHERE pg.tanggal_kembali IS NULL
 ORDER BY pg.id;

-- B4. Perbandingan penuh: buku berstok 0 (semua eksemplar sedang dipinjam).
SELECT id, judul, pengarang, stok
  FROM bukus
 WHERE stok = 0;

-- B5. Kondisi buku per rincian pengembalian yang sudah selesai.
SELECT d.peminjaman_id, b.judul, d.jumlah, d.kondisi_kembali
  FROM detail_peminjamans d
  JOIN bukus b ON b.id = d.buku_id
 WHERE d.kondisi_kembali IS NOT NULL
 ORDER BY d.peminjaman_id, b.judul;

-- =====================================================================
-- BAGIAN C — INNER JOIN dan LEFT JOIN (SQL-04)
-- =====================================================================

-- C1. INNER JOIN: peminjaman aktif beserta anggota dan petugas pencatat.
SELECT p.id AS id_pinjam, a.kode_anggota, a.nama AS anggota,
       u.name AS petugas, p.tanggal_pinjam, p.tanggal_jatuh_tempo
  FROM peminjamans p
 INNER JOIN anggotas a ON a.id = p.anggota_id
 INNER JOIN users u    ON u.id = p.user_id
 WHERE p.status = 'dipinjam'
 ORDER BY p.tanggal_jatuh_tempo;

-- C2. INNER JOIN tiga tabel transaksi: detail + buku + peminjaman aktif.
SELECT p.id AS id_pinjam, a.nama AS anggota, b.judul, d.jumlah, b.stok AS sisa_stok
  FROM peminjamans p
 INNER JOIN anggotas a           ON a.id = p.anggota_id
 INNER JOIN detail_peminjamans d ON d.peminjaman_id = p.id
 INNER JOIN bukus b              ON b.id = d.buku_id
 WHERE p.status = 'dipinjam'
 ORDER BY p.id, b.judul;

-- C3. LEFT JOIN: semua kategori tetap tampil; SENI tanpa buku -> kolom kanan NULL.
SELECT k.id, k.nama_kategori,
       COUNT(b.id) AS jumlah_judul,
       COALESCE(SUM(b.stok), 0) AS total_stok
  FROM kategoris k
  LEFT JOIN bukus b ON b.kategori_id = k.id
 GROUP BY k.id, k.nama_kategori
 ORDER BY total_stok DESC, k.nama_kategori;

-- C4. LEFT JOIN + IS NULL: anggota yang belum pernah membuat peminjaman.
SELECT a.kode_anggota, a.nama
  FROM anggotas a
  LEFT JOIN peminjamans p ON p.anggota_id = a.id
 WHERE p.id IS NULL
 ORDER BY a.kode_anggota;

-- =====================================================================
-- BAGIAN D — Agregasi, GROUP BY, HAVING (SQL-05)
-- =====================================================================

-- D1. HAVING: kategori dengan total stok minimal 8.
--     SAINS (9), FIKSI (9), TEKNOLOGI (9) lolos; SEJARAH (7), SASTRA (5),
--     SENI (0) tidak lolos.
SELECT k.nama_kategori,
       COUNT(b.id) AS jumlah_judul,
       SUM(b.stok) AS total_stok
  FROM kategoris k
  LEFT JOIN bukus b ON b.kategori_id = k.id
 GROUP BY k.id, k.nama_kategori
HAVING SUM(b.stok) >= 8
 ORDER BY total_stok DESC;

-- D2. COUNT/SUM bersyarat: ringkasan peminjaman per anggota.
--     Anggota 6-8 (tanpa transaksi) tetap tampil berkat LEFT JOIN.
SELECT a.kode_anggota, a.nama,
       COUNT(p.id) AS total_peminjaman,
       COALESCE(SUM(p.status = 'dipinjam'), 0) AS sedang_dipinjam,
       COALESCE(SUM(p.status = 'dikembalikan'), 0) AS sudah_kembali
  FROM anggotas a
  LEFT JOIN peminjamans p ON p.anggota_id = a.id
 GROUP BY a.id, a.kode_anggota, a.nama
 ORDER BY total_peminjaman DESC, a.kode_anggota;

-- D3. HAVING pada hasil agregat join: anggota dengan lebih dari 1 peminjaman.
SELECT a.nama, COUNT(p.id) AS total_peminjaman
  FROM anggotas a
  JOIN peminjamans p ON p.anggota_id = a.id
 GROUP BY a.id, a.nama
HAVING COUNT(p.id) > 1
 ORDER BY total_peminjaman DESC;

-- D4. Agregasi lintas transaksi: jumlah pengembalian, total denda, dan
--     rata-rata denda per petugas yang memproses pengembalian.
SELECT u.name AS petugas,
       COUNT(pg.id) AS jumlah_pengembalian,
       SUM(pg.denda) AS total_denda,
       ROUND(AVG(pg.denda), 2) AS rata_rata_denda
  FROM pengembalians pg
  JOIN users u ON u.id = pg.user_id
 GROUP BY u.id, u.name
 ORDER BY total_denda DESC;

-- D5. Perbandingan WHERE vs HAVING: WHERE menyaring baris sebelum dikelompokkan
--     (hanya buku berstok > 0), HAVING menyaring kelompok setelah agregasi.
SELECT k.nama_kategori, COUNT(b.id) AS jumlah_judul_tersedia
  FROM kategoris k
  JOIN bukus b ON b.kategori_id = k.id
 WHERE b.stok > 0
 GROUP BY k.id, k.nama_kategori
HAVING COUNT(b.id) >= 2
 ORDER BY jumlah_judul_tersedia DESC;

-- =====================================================================
-- BAGIAN E — Subquery (SQL-06)
-- =====================================================================

-- E1. Subquery IN: buku yang sedang dipinjam pada transaksi aktif.
SELECT b.id, b.judul
  FROM bukus b
 WHERE b.id IN (
       SELECT d.buku_id
         FROM detail_peminjamans d
         JOIN peminjamans p ON p.id = d.peminjaman_id
        WHERE p.status = 'dipinjam'
 )
 ORDER BY b.judul;

-- E2. Subquery NOT EXISTS: buku yang belum pernah dipinjam sama sekali.
SELECT b.id, b.judul, b.stok
  FROM bukus b
 WHERE NOT EXISTS (
       SELECT 1 FROM detail_peminjamans d WHERE d.buku_id = b.id
 )
 ORDER BY b.judul;

-- E3. Subquery EXISTS: anggota yang masih memiliki pinjaman aktif.
SELECT a.kode_anggota, a.nama
  FROM anggotas a
 WHERE EXISTS (
       SELECT 1 FROM peminjamans p
        WHERE p.anggota_id = a.id AND p.status = 'dipinjam'
 )
 ORDER BY a.kode_anggota;

-- E4. Subquery scalar berkorelasi: jumlah peminjaman tiap anggota sebagai kolom.
SELECT a.kode_anggota, a.nama,
       (SELECT COUNT(*) FROM peminjamans p WHERE p.anggota_id = a.id) AS jumlah_peminjaman
  FROM anggotas a
 ORDER BY jumlah_peminjaman DESC, a.kode_anggota;

-- E5. Subquery scalar di WHERE: buku dengan stok di atas rata-rata stok.
SELECT b.judul, b.stok
  FROM bukus b
 WHERE b.stok > (SELECT AVG(stok) FROM bukus)
 ORDER BY b.stok DESC;

-- =====================================================================
-- BAGIAN F — SELECT dari VIEW (SQL-07)
-- =====================================================================

SELECT * FROM v_peminjaman_aktif ORDER BY hari_terlambat_berjalan DESC, judul;

SELECT * FROM v_rekap_kategori ORDER BY total_stok DESC;

SELECT * FROM v_statistik_perpustakaan;

-- =====================================================================
-- BAGIAN G — Pemanggilan stored FUNCTION (SQL-09)
-- =====================================================================

-- Dua kasus uji: tepat waktu (0 hari) dan terlambat 5 hari.
SELECT fn_hari_terlambat('2026-12-17', '2026-12-17') AS hari_tepat_waktu,
       fn_hitung_denda('2026-12-17', '2026-12-17')   AS denda_tepat_waktu;

SELECT fn_hari_terlambat('2026-12-17', '2026-12-22') AS hari_terlambat,
       fn_hitung_denda('2026-12-17', '2026-12-22')   AS denda_terlambat;
