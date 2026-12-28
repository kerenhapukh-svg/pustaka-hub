-- =====================================================================
-- PUSTAKA HUB — 05_trigger.sql
-- TRIGGER (Lampiran E) — SQL-08
-- Jalankan setelah 01_schema.sql dan 02_seed.sql agar data awal tidak
-- memicu pengurangan stok.
--
-- Aturan yang dijaga:
--   RB-05  jumlah yang dipinjam tidak boleh melebihi stok tersedia;
--          stok berkurang otomatis setiap detail peminjaman disimpan.
--   RB-07  setiap perubahan status peminjaman dicatat di log_status_peminjamans.
-- =====================================================================

DROP TRIGGER IF EXISTS trg_detail_before_insert;
DROP TRIGGER IF EXISTS trg_detail_after_insert;
DROP TRIGGER IF EXISTS trg_peminjaman_after_update;

DELIMITER $$

-- 1) BEFORE INSERT: tolak detail yang melebihi stok atau milik peminjaman
--    yang sudah dikembalikan. Pesan SIGNAL diteruskan ke aplikasi sebagai
--    error yang dapat ditampilkan ke petugas.
CREATE TRIGGER trg_detail_before_insert
BEFORE INSERT ON detail_peminjamans
FOR EACH ROW
BEGIN
    DECLARE v_stok   INT UNSIGNED DEFAULT NULL;
    DECLARE v_status VARCHAR(255) DEFAULT NULL;

    SELECT stok INTO v_stok FROM bukus WHERE id = NEW.buku_id;

    SELECT status INTO v_status FROM peminjamans WHERE id = NEW.peminjaman_id;

    IF v_status = 'dikembalikan' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Peminjaman sudah dikembalikan, detail tidak dapat ditambah';
    ELSEIF v_stok IS NOT NULL AND NEW.jumlah > v_stok THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Stok buku tidak mencukupi';
    END IF;
END$$

-- 2) AFTER INSERT: kurangi stok buku sebesar jumlah yang dipinjam.
--    Dijalankan dalam transaksi yang sama dengan INSERT detail.
CREATE TRIGGER trg_detail_after_insert
AFTER INSERT ON detail_peminjamans
FOR EACH ROW
BEGIN
    UPDATE bukus
       SET stok = stok - NEW.jumlah,
           updated_at = NOW()
     WHERE id = NEW.buku_id;
END$$

-- 3) AFTER UPDATE: catat perubahan status peminjaman ke tabel audit.
CREATE TRIGGER trg_peminjaman_after_update
AFTER UPDATE ON peminjamans
FOR EACH ROW
BEGIN
    IF OLD.status <> NEW.status THEN
        INSERT INTO log_status_peminjamans (peminjaman_id, status_lama, status_baru, diubah_pada)
        VALUES (NEW.id, OLD.status, NEW.status, NOW());
    END IF;
END$$

DELIMITER ;
