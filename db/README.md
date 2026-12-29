# Skrip SQL Pustaka Hub

Semua berkas memakai dialek **MariaDB 10.4+ / MySQL 8.0+**. Basis data uji: `pustaka_hub`.

## Urutan impor

| Urutan | Berkas | Keterangan |
| --- | --- | --- |
| 1 | `01_schema.sql` | `CREATE DATABASE IF NOT EXISTS pustaka_hub`, DROP + CREATE 8 tabel domain, PK/FK/UNIQUE/CHECK/indeks |
| 2 | `02_seed.sql` | data uji sintetis; akun demo kata sandi `password` (admin & petugas) |
| 3 | `06_function.sql` | `fn_hari_terlambat`, `fn_hitung_denda` (denda Rp1.000/hari) |
| 4 | `07_procedure.sql` | `sp_proses_pengembalian` (validasi, hitung denda, isi pengembalian, ubah status, kembalikan stok kecuali buku hilang) |
| 5 | `04_view.sql` | `v_peminjaman_aktif`, `v_rekap_kategori`, `v_statistik_perpustakaan` (memakai function) |
| 6 | `05_trigger.sql` | `trg_detail_before_insert`, `trg_detail_after_insert`, `trg_peminjaman_after_update` |
| 7 | `03_queries.sql` | bukti SQL-02 s.d. SQL-07 + pemanggilan function |
| 8 | `08_demo_objek.sql` | demo TRIGGER/PROCEDURE dengan bukti sebelum–sesudah, ditutup `ROLLBACK` |

> Trigger sengaja dibuat **setelah** seed: `02_seed.sql` disusun agar hasil akhirnya identik baik bila trigger sudah aktif (jalur `php artisan migrate:fresh --seed`) maupun belum (impor manual berurutan). Bila menjalankan ulang, mulai lagi dari `01_schema.sql`.

## Cara menjalankan

```bash
# cara 1 — memakai koneksi aplikasi (ada output tabel per statement)
php artisan pustaka:sql db/01_schema.sql
php artisan pustaka:sql db/02_seed.sql
php artisan pustaka:sql db/06_function.sql
php artisan pustaka:sql db/07_procedure.sql
php artisan pustaka:sql db/04_view.sql
php artisan pustaka:sql db/05_trigger.sql
php artisan pustaka:sql db/03_queries.sql
php artisan pustaka:sql db/08_demo_objek.sql --continue

# cara 2 — klien mysql CLI
mysql -u root -p pustaka_hub < db/01_schema.sql
mysql -u root -p pustaka_hub < db/02_seed.sql
mysql -u root -p pustaka_hub < db/06_function.sql
mysql -u root -p pustaka_hub < db/07_procedure.sql
mysql -u root -p pustaka_hub < db/04_view.sql
mysql -u root -p pustaka_hub < db/05_trigger.sql
mysql -u root -p pustaka_hub < db/03_queries.sql
mysql -u root -p pustaka_hub < db/08_demo_objek.sql
```

`08_demo_objek.sql` sengaja menghasilkan beberapa error (`SQLSTATE 45000`) sebagai bukti uji kegagalan trigger/procedure; itulah sebabnya pemanggilan pertama memakai `--continue` dan keluar dengan kode 1.

## Sumber yang sama untuk aplikasi

Migrasi Laravel `2026_12_29_000002_create_sql_objects.php` menjalankan `06`, `07`, `04`, `05` dari folder ini, dan `DatabaseSeeder` memuat `02_seed.sql`. Dengan demikian objek dan data pada aplikasi selalu identik dengan skrip laporan.
