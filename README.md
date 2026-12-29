# Pustaka Hub

Sistem informasi perpustakaan berbasis **Laravel 13 + Filament 5** dengan **raw SQL** (DDL, DML, JOIN, agregasi, subquery, VIEW, TRIGGER, FUNCTION, PROCEDURE) sesuai pedoman laporan akhir UAS **Perancangan Basis Data**.

- Laporan lengkap: `laporan/Laporan_UAS_PBD_PustakaHub.docx` (PDF: `laporan/Laporan_UAS_PBD_PustakaHub.pdf`)
- Panduan Git untuk tim: [`docs/PANDUAN_GIT.md`](docs/PANDUAN_GIT.md)
- Skrip SQL: folder [`db/`](db/) — lihat [`db/README.md`](db/README.md)

---

## 1. Fitur aplikasi

| Kode | Fitur | Data utama | Operasi basis data |
| --- | --- | --- | --- |
| F-01 | Kelola pengguna (khusus admin) | `users` | INSERT / SELECT / UPDATE / DELETE |
| F-02 | Kelola data anggota | `anggotas` | INSERT / SELECT / UPDATE / DELETE |
| F-03 | Kelola data kategori | `kategoris` | **DELETE raw SQL** + penanganan FK |
| F-04 | Kelola data buku (khusus petugas) | `bukus`, `kategoris` | **UPDATE raw SQL** + CHECK/UNIQUE, unggah foto |
| F-05 | Transaksi peminjaman | `peminjamans`, `detail_peminjamans` | **INSERT raw SQL** + **TRIGGER** stok |
| F-06 | Transaksi pengembalian | `pengembalians`, `detail_peminjamans`, `log_status_peminjamans` | **CALL procedure** + FUNCTION denda + TRIGGER audit |
| F-07 | Riwayat peminjaman | semua tabel transaksi | SELECT + filter status + JOIN |
| F-08 | Dashboard dan Laporan & Analitik | `v_statistik_perpustakaan`, `v_peminjaman_aktif`, `v_rekap_kategori` | **SELECT raw SQL**, JOIN, GROUP BY/HAVING, subquery |

Peran: `admin` dan `petugas` (kolom `users.role`, dijaga CHECK). Anggota tidak memiliki akun login.
Admin mengelola pengguna, anggota, kategori, riwayat, dan laporan; petugas mengelola buku, peminjaman, pengembalian, riwayat, dan laporan.

## 2. Kebutuhan

- PHP 8.3+ (diuji dengan PHP 8.5.14), Composer
- MariaDB 10.4+ / MySQL 8.0+ (diuji dengan MariaDB 10.4.32 XAMPP, port 3307)
- Node.js + npm (aset sudah tersedia di `public/build`)

## 3. Menjalankan aplikasi

```bash
composer install
cp .env.example .env          # sesuaikan DB_HOST/DB_PORT/DB_DATABASE/DB_USERNAME
php artisan key:generate

# Buat database pustaka_hub dan pustaka_hub_test (untuk pengujian)
php artisan migrate:fresh --seed
```

`migrate:fresh --seed` membangun seluruh tabel + constraint + objek SQL (dari `db/*.sql`) dan memuat data uji `db/02_seed.sql`.

```bash
php artisan serve             # http://127.0.0.1:8000/admin
```

### Akun demo (kata sandi semua: `password`)

| Peran | Email |
| --- | --- |
| admin | `admin@pustaka.test` |
| petugas | `petugas1@pustaka.test`, `petugas2@pustaka.test`, `petugas3@pustaka.test`, `petugas4@pustaka.test` |

## 4. Skrip SQL manual

Urutan impor (penting):

| Urutan | Berkas | Isi |
| --- | --- | --- |
| 1 | `db/01_schema.sql` | DDL 8 tabel domain + PK/FK/UNIQUE/CHECK/indeks |
| 2 | `db/02_seed.sql` | data uji sintetis (5 pengguna, 8 anggota, 6 kategori, 13 buku, 14 peminjaman, 26 detail, 14 pengembalian, 6 log) |
| 3 | `db/06_function.sql` | `fn_hari_terlambat`, `fn_hitung_denda` (Rp1.000/hari) |
| 4 | `db/07_procedure.sql` | `sp_proses_pengembalian` |
| 5 | `db/04_view.sql` | `v_peminjaman_aktif`, `v_rekap_kategori`, `v_statistik_perpustakaan` |
| 6 | `db/05_trigger.sql` | `trg_detail_before_insert`, `trg_detail_after_insert`, `trg_peminjaman_after_update` |
| 7 | `db/03_queries.sql` | DML, SELECT filter, JOIN, GROUP BY/HAVING, subquery, VIEW, FUNCTION |
| 8 | `db/08_demo_objek.sql` | demo TRIGGER/PROCEDURE dengan bukti sebelum–sesudah (ROLLBACK di akhir) |

Cara termudah (memakai koneksi aplikasi, mencetak tabel per statement):

```bash
php artisan pustaka:sql db/01_schema.sql
php artisan pustaka:sql db/02_seed.sql
php artisan pustaka:sql db/06_function.sql
php artisan pustaka:sql db/07_procedure.sql
php artisan pustaka:sql db/04_view.sql
php artisan pustaka:sql db/05_trigger.sql
php artisan pustaka:sql db/03_queries.sql
php artisan pustaka:sql db/08_demo_objek.sql --continue
```

## 5. Pengujian

```bash
php artisan test
```

- `tests/Feature/DatabaseObjectsTest.php` — 20 uji: FUNCTION, VIEW, TRIGGER (stok & audit), CHECK, FK, UNIQUE, PROCEDURE (sukses, buku hilang, ganda, tanggal tidak sah, kondisi kosong), raw query berparameter & aman injeksi, LEFT JOIN, NOT EXISTS, GROUP BY/HAVING.
- `tests/Feature/AplikasiIntegrasiTest.php` — 5 uji: halaman Laporan, form peminjaman (raw INSERT + trigger stok, sukses & gagal), form pengembalian (CALL procedure), edit buku (raw UPDATE).
- Pengujian memakai database `pustaka_hub_test` (lihat `phpunit.xml`); buat dulu database tersebut.
- Hasil terakhir: **27 uji, 101 asersi, lulus**.

## 6. Lokasi raw SQL di kode

| Jalur | Berkas | Query/objek |
| --- | --- | --- |
| INSERT | `app/Filament/Resources/Peminjamen/Pages/CreatePeminjaman.php` | `DB::insert` ke `peminjamans`, `detail_peminjamans`, `pengembalians` dalam `DB::transaction` |
| SELECT berfilter | `app/Filament/Pages/LaporanPustaka.php` (1) | `INNER JOIN` + `LIKE ? OR ?` + filter kategori/ketersediaan + `ORDER BY` |
| UPDATE | `app/Filament/Resources/Bukus/Pages/EditBuku.php` | `DB::update` ke `bukus` (termasuk foto) |
| DELETE | `app/Filament/Resources/Kategoris/Tables/KategorisTable.php` | `DB::delete` dari `kategoris`; kegagalan FK ditangkap → notifikasi |
| JOIN | `app/Filament/Pages/LaporanPustaka.php` (3, 6) | `LEFT JOIN` + `GROUP BY`/`HAVING`, `LEFT JOIN ... IS NULL` |
| Analitik / objek SQL | `app/Filament/Pages/LaporanPustaka.php` (2, 4, 5, 7), `app/Filament/Widgets/StatsPerpustakaan.php` | `SELECT` dari VIEW, subquery scalar berkorelasi, `NOT EXISTS`, subquery scalar `WHERE`, `SELECT` dari `v_statistik_perpustakaan` |
| PROCEDURE | `app/Filament/Resources/Pengembalians/Pages/EditPengembalian.php` | `CALL sp_proses_pengembalian(?, ?, ?, @p_hari, @p_denda)` |

## 7. Struktur basis data

8 tabel domain: `users`, `anggotas`, `kategoris`, `bukus`, `peminjamans`, `detail_peminjamans`, `pengembalians`, `log_status_peminjamans`.
Tabel pendukung framework Laravel (`sessions`, `cache`, `jobs`, `migrations`, dst.) dibuat otomatis oleh `php artisan migrate` dan tidak termasuk domain.

## 8. Aturan bisnis utama

| Kode | Aturan | Implementasi |
| --- | --- | --- |
| RB-01 | Setiap peminjaman milik tepat satu anggota | FK `peminjamans.anggota_id` NOT NULL |
| RB-02 | Setiap peminjaman dicatat tepat satu petugas | FK `peminjamans.user_id` NOT NULL |
| RB-03 | Satu peminjaman berisi ≥1 detail; satu buku satu baris per peminjaman | FK cascade + UNIQUE `(peminjaman_id, buku_id)` |
| RB-04 | Jumlah pinjam tidak boleh melebihi stok; stok berkurang otomatis | TRIGGER `trg_detail_before_insert` & `trg_detail_after_insert` + CHECK `stok >= 0` |
| RB-05 | Setiap buku termasuk tepat satu kategori | FK `bukus.kategori_id` |
| RB-06 | Satu peminjaman hanya dapat dikembalikan sekali | UNIQUE `pengembalians.peminjaman_id` + validasi `sp_proses_pengembalian` |
| RB-07 | Pengembalian diproses tepat satu petugas | FK `pengembalians.user_id` (NULL sebelum diproses) |
| RB-08 | Kondisi buku dicatat per buku (baik/rusak/hilang); buku hilang tidak menambah stok | CHECK `chk_detail_kondisi` + procedure |
| RB-09 | Denda = hari terlambat × Rp1.000 | `fn_hari_terlambat` + `fn_hitung_denda` |
| RB-10 | Status hanya `dipinjam`/`dikembalikan`; perubahan status dicatat | CHECK + TRIGGER `trg_peminjaman_after_update` → `log_status_peminjamans` |
| RB-11 | Jatuh tempo tidak boleh mendahului tanggal pinjam | CHECK `chk_peminjaman_tanggal` |
| RB-12 | Kategori unik; buku unik per (judul, pengarang) | UNIQUE `kategoris.nama_kategori`, UNIQUE `bukus(judul, pengarang)` |

## 9. Bukti pengujian

Hasil eksekusi tersimpan di [`laporan/bukti/`](laporan/bukti/):

- `03_queries_output.txt` — output 33 statement `db/03_queries.sql`
- `08_demo_objek_output.txt` — bukti TRIGGER/PROCEDURE/FUNCTION sebelum–sesudah (4 kegagalan diharapkan)
- `phpunit_output.txt` — ringkasan `php artisan test`
- `screenshots/` — dashboard, halaman Laporan & Analitik (tiga bagian), form peminjaman, form pengembalian, dan DDL phpMyAdmin
