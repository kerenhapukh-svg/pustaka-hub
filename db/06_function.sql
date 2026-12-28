-- =====================================================================
-- PUSTAKA HUB — 06_function.sql
-- Stored FUNCTION (Lampiran E pedoman laporan UAS) — SQL-09
-- Jalankan setelah 01_schema.sql (dan 02_seed.sql).
-- Tarif denda mengikuti aturan bisnis aplikasi: Rp1.000 per hari terlambat.
-- =====================================================================

DELIMITER $$

-- fn_hari_terlambat: selisih hari antara jatuh tempo dan tanggal kembali.
-- Bernilai 0 bila kembali tepat waktu atau lebih awal (GREATEST memotong
-- DATEDIFF yang negatif). Parameter DATE sehingga tidak tergantung jam server.
CREATE OR REPLACE FUNCTION fn_hari_terlambat(p_jatuh_tempo DATE, p_tanggal_kembali DATE)
RETURNS INT
DETERMINISTIC
NO SQL
COMMENT 'Jumlah hari terlambat; 0 bila tidak terlambat'
BEGIN
    RETURN GREATEST(DATEDIFF(p_tanggal_kembali, p_jatuh_tempo), 0);
END$$

-- fn_hitung_denda: aturan bisnis RB-09, denda = hari terlambat x Rp1.000.
-- Tarif disimpan di satu tempat agar aplikasi dan basis data tidak berbeda.
CREATE OR REPLACE FUNCTION fn_hitung_denda(p_jatuh_tempo DATE, p_tanggal_kembali DATE)
RETURNS INT
DETERMINISTIC
NO SQL
COMMENT 'Denda keterlambatan = hari terlambat x Rp1.000'
BEGIN
    RETURN fn_hari_terlambat(p_jatuh_tempo, p_tanggal_kembali) * 1000;
END$$

DELIMITER ;
