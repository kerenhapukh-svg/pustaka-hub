-- =====================================================================
-- PUSTAKA HUB — 04_view.sql
-- VIEW (Lampiran E) — SQL-07
-- Jalankan setelah 06_function.sql karena dua view memanggil stored function.
-- =====================================================================

-- v_peminjaman_aktif: satu baris per buku yang sedang dipinjam, lengkap dengan
-- nama anggota dan denda berjalan (hari ini) memakai fn_hari_terlambat/fn_hitung_denda.
-- Dipakai aplikasi pada halaman Laporan & Analitik dan widget dashboard.
CREATE OR REPLACE VIEW v_peminjaman_aktif AS
SELECT
    p.id                                        AS peminjaman_id,
    a.kode_anggota                              AS kode_anggota,
    a.nama                                      AS nama_anggota,
    b.judul                                     AS judul,
    d.jumlah                                    AS jumlah,
    p.tanggal_pinjam                            AS tanggal_pinjam,
    p.tanggal_jatuh_tempo                       AS tanggal_jatuh_tempo,
    fn_hari_terlambat(p.tanggal_jatuh_tempo, CURDATE()) AS hari_terlambat_berjalan,
    fn_hitung_denda(p.tanggal_jatuh_tempo, CURDATE())   AS denda_berjalan
FROM peminjamans p
JOIN anggotas a           ON a.id = p.anggota_id
JOIN detail_peminjamans d ON d.peminjaman_id = p.id
JOIN bukus b              ON b.id = d.buku_id
WHERE p.status = 'dipinjam';

-- v_rekap_kategori: rekap jumlah judul dan total stok per kategori, termasuk
-- kategori yang belum punya buku (LEFT JOIN).
CREATE OR REPLACE VIEW v_rekap_kategori AS
SELECT
    k.id                     AS kategori_id,
    k.nama_kategori          AS nama_kategori,
    COUNT(b.id)              AS jumlah_judul,
    COALESCE(SUM(b.stok), 0) AS total_stok
FROM kategoris k
LEFT JOIN bukus b ON b.kategori_id = k.id
GROUP BY k.id, k.nama_kategori;

-- v_statistik_perpustakaan: satu baris ringkasan untuk kartu dashboard.
-- Dipakai StatsPerpustakaan (raw SELECT dari VIEW).
CREATE OR REPLACE VIEW v_statistik_perpustakaan AS
SELECT
    (SELECT COUNT(*) FROM bukus) AS jumlah_buku,
    (SELECT COUNT(*) FROM anggotas) AS jumlah_anggota,
    (SELECT COALESCE(SUM(d.jumlah), 0)
       FROM detail_peminjamans d
       JOIN peminjamans p ON p.id = d.peminjaman_id
      WHERE p.status = 'dipinjam') AS sedang_dipinjam,
    (SELECT COALESCE(SUM(d.jumlah), 0)
       FROM detail_peminjamans d
       JOIN peminjamans p ON p.id = d.peminjaman_id
      WHERE p.status = 'dikembalikan') AS sudah_dikembalikan,
    (SELECT COUNT(*) FROM peminjamans
      WHERE status = 'dipinjam' AND tanggal_jatuh_tempo < CURDATE()) AS peminjaman_terlambat,
    (SELECT COALESCE(SUM(denda), 0) FROM pengembalians) AS total_denda_terkumpul;
