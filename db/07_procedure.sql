-- =====================================================================
-- PUSTAKA HUB — 07_procedure.sql
-- Stored PROCEDURE (Lampiran E) — SQL-10
-- Proses bisnis pengembalian buku: validasi, hitung denda, isi baris
-- pengembalian, ubah status peminjaman, dan kembalikan stok eksemplar.
--
-- Sejak revisi 27 Desember 2026 kondisi buku dicatat per buku pada
-- detail_peminjamans.kondisi_kembali (bukan satu kondisi untuk seluruh
-- pengembalian). Procedure membaca kolom tersebut; buku berkondisi
-- 'hilang' tidak menambah stok, kondisi lain menambah stok.
-- Parameter OUT dipakai agar pemanggil mendapat hari terlambat dan denda.
-- Atomisitas: pemanggil membungkus CALL dalam transaksi; baris peminjaman
-- dikunci dengan SELECT ... FOR UPDATE.
-- =====================================================================

DELIMITER $$

CREATE OR REPLACE PROCEDURE sp_proses_pengembalian(
    IN  p_peminjaman_id   BIGINT UNSIGNED,
    IN  p_user_id         BIGINT UNSIGNED,
    IN  p_tanggal_kembali DATE,
    OUT p_hari_terlambat  INT,
    OUT p_denda           INT
)
BEGIN
    DECLARE v_status         VARCHAR(255) DEFAULT NULL;
    DECLARE v_tanggal_pinjam DATE         DEFAULT NULL;
    DECLARE v_jatuh_tempo    DATE         DEFAULT NULL;
    DECLARE v_pesan          VARCHAR(128) DEFAULT NULL;
    DECLARE v_kondisi_kosong INT          DEFAULT 0;

    -- kunci baris peminjaman agar dua petugas tidak memproses pengembalian ganda
    SELECT status, tanggal_pinjam, tanggal_jatuh_tempo
      INTO v_status, v_tanggal_pinjam, v_jatuh_tempo
      FROM peminjamans
     WHERE id = p_peminjaman_id
       FOR UPDATE;

    -- validasi aturan bisnis (RB-06: satu peminjaman hanya dikembalikan sekali)
    IF v_status IS NULL THEN
        SET v_pesan = 'Peminjaman tidak ditemukan';
    ELSEIF v_status <> 'dipinjam' THEN
        SET v_pesan = 'Peminjaman ini sudah dikembalikan';
    ELSEIF p_tanggal_kembali IS NULL THEN
        SET v_pesan = 'Tanggal kembali wajib diisi';
    ELSEIF p_tanggal_kembali < v_tanggal_pinjam THEN
        SET v_pesan = 'Tanggal kembali tidak boleh sebelum tanggal pinjam';
    END IF;

    IF v_pesan IS NOT NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
    END IF;

    -- setiap buku dalam peminjaman harus sudah diberi kondisi saat kembali
    SELECT COUNT(*) INTO v_kondisi_kosong
      FROM detail_peminjamans
     WHERE peminjaman_id = p_peminjaman_id
       AND kondisi_kembali IS NULL;

    IF v_kondisi_kosong > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Kondisi setiap buku wajib diisi';
    END IF;

    -- hitung keterlambatan dan denda memakai stored function
    SET p_hari_terlambat = fn_hari_terlambat(v_jatuh_tempo, p_tanggal_kembali);
    SET p_denda          = fn_hitung_denda(v_jatuh_tempo, p_tanggal_kembali);

    -- baris pengembalian sudah dibuat kosong saat peminjaman dicatat;
    -- INSERT ... ON DUPLICATE KEY UPDATE mengisi baris tersebut (atau
    -- membuatnya bila belum ada).
    INSERT INTO pengembalians
        (peminjaman_id, user_id, tanggal_kembali, denda, created_at, updated_at)
    VALUES
        (p_peminjaman_id, p_user_id, p_tanggal_kembali, p_denda, NOW(), NOW())
    ON DUPLICATE KEY UPDATE
        user_id         = VALUES(user_id),
        tanggal_kembali = VALUES(tanggal_kembali),
        denda           = VALUES(denda),
        updated_at      = NOW();

    -- perubahan status ini memicu trg_peminjaman_after_update (tabel audit)
    UPDATE peminjamans
       SET status = 'dikembalikan', updated_at = NOW()
     WHERE id = p_peminjaman_id;

    -- kembalikan eksemplar ke stok, kecuali buku yang dinyatakan hilang
    UPDATE bukus b
      JOIN detail_peminjamans d ON d.buku_id = b.id
       SET b.stok = b.stok + d.jumlah,
           b.updated_at = NOW()
     WHERE d.peminjaman_id = p_peminjaman_id
       AND (d.kondisi_kembali IS NULL OR d.kondisi_kembali <> 'hilang');
END$$

DELIMITER ;
