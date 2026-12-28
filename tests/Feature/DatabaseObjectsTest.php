<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Pengujian objek basis data:
 *  - FUNCTION (SQL-09) — denda Rp1.000 per hari
 *  - VIEW (SQL-07)
 *  - TRIGGER (SQL-08) — stok dan audit status
 *  - CHECK / FK / UNIQUE — aturan integritas
 *  - PROCEDURE (SQL-10) — pengembalian dengan kondisi per buku
 *  - query berparameter, LEFT JOIN, NOT EXISTS, GROUP BY/HAVING
 * Setiap uji dijalankan dalam transaksi yang di-rollback (RefreshDatabase).
 */
class DatabaseObjectsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    // ------------------------------------------------------------------
    // FUNCTION (SQL-09)
    // ------------------------------------------------------------------
    public function test_function_hitung_denda_dua_kasus(): void
    {
        $tepatWaktu = DB::selectOne(
            "SELECT fn_hari_terlambat('2026-12-17', '2026-12-17') AS hari,
                    fn_hitung_denda('2026-12-17', '2026-12-17') AS denda"
        );
        $this->assertSame(0, (int) $tepatWaktu->hari);
        $this->assertSame(0, (int) $tepatWaktu->denda);

        $terlambat = DB::selectOne(
            "SELECT fn_hari_terlambat('2026-12-17', '2026-12-22') AS hari,
                    fn_hitung_denda('2026-12-17', '2026-12-22') AS denda"
        );
        $this->assertSame(5, (int) $terlambat->hari);
        $this->assertSame(5000, (int) $terlambat->denda);

        // kembali lebih awal tidak menghasilkan denda negatif
        $lebihAwal = DB::selectOne("SELECT fn_hitung_denda('2026-12-17', '2026-12-10') AS denda");
        $this->assertSame(0, (int) $lebihAwal->denda);
    }

    // ------------------------------------------------------------------
    // VIEW (SQL-07)
    // ------------------------------------------------------------------
    public function test_view_statistik_dan_rekap_kategori(): void
    {
        $stat = DB::selectOne('SELECT * FROM v_statistik_perpustakaan');

        $this->assertSame(13, (int) $stat->jumlah_buku);
        $this->assertSame(8, (int) $stat->jumlah_anggota);
        $this->assertSame(16, (int) $stat->sedang_dipinjam);
        $this->assertSame(12, (int) $stat->sudah_dikembalikan);
        $this->assertSame(10000, (int) $stat->total_denda_terkumpul);
        $this->assertGreaterThanOrEqual(2, (int) $stat->peminjaman_terlambat); // 7 & 8 + yang jatuh tempo setelah 22-12

        $rekap = collect(DB::select('SELECT * FROM v_rekap_kategori'));
        $sains = $rekap->firstWhere('nama_kategori', 'SAINS');
        $seni = $rekap->firstWhere('nama_kategori', 'SENI');

        $this->assertSame(3, (int) $sains->jumlah_judul);
        $this->assertSame(9, (int) $sains->total_stok);
        // kategori tanpa buku tetap muncul lewat LEFT JOIN di view
        $this->assertSame(0, (int) $seni->jumlah_judul);
        $this->assertSame(0, (int) $seni->total_stok);

        $this->assertSame(14, DB::table('v_peminjaman_aktif')->count());
    }

    // ------------------------------------------------------------------
    // TRIGGER (SQL-08)
    // ------------------------------------------------------------------
    public function test_trigger_after_insert_mengurangi_stok_buku(): void
    {
        $before = (int) DB::table('bukus')->where('id', 1)->value('stok'); // 4

        $peminjamanId = DB::table('peminjamans')->insertGetId([
            'anggota_id' => 1,
            'user_id' => 2,
            'tanggal_pinjam' => '2026-12-22',
            'tanggal_jatuh_tempo' => '2026-12-29',
            'status' => 'dipinjam',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::insert(
            'INSERT INTO detail_peminjamans (peminjaman_id, buku_id, jumlah, created_at, updated_at) VALUES (?, ?, ?, ?, ?)',
            [$peminjamanId, 1, 2, now(), now()]
        );

        $this->assertSame($before - 2, (int) DB::table('bukus')->where('id', 1)->value('stok'));
    }

    public function test_trigger_before_insert_menolak_jumlah_melebihi_stok(): void
    {
        // buku 10 stoknya 0 (semua eksemplar sedang dipinjam)
        $peminjamanId = DB::table('peminjamans')->insertGetId([
            'anggota_id' => 1,
            'user_id' => 2,
            'tanggal_pinjam' => '2026-12-22',
            'tanggal_jatuh_tempo' => '2026-12-29',
            'status' => 'dipinjam',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            DB::insert(
                'INSERT INTO detail_peminjamans (peminjaman_id, buku_id, jumlah, created_at, updated_at) VALUES (?, ?, ?, ?, ?)',
                [$peminjamanId, 10, 1, now(), now()]
            );
            $this->fail('Trigger seharusnya menolak peminjaman melebihi stok.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Stok buku tidak mencukupi', $e->getMessage());
        }

        // stok tidak berubah dan tidak ada detail yang tersimpan
        $this->assertSame(0, (int) DB::table('bukus')->where('id', 10)->value('stok'));
        $this->assertSame(0, DB::table('detail_peminjamans')->where('peminjaman_id', $peminjamanId)->count());
    }

    public function test_trigger_before_insert_menolak_detail_pada_peminjaman_selesai(): void
    {
        // peminjaman 1 sudah berstatus dikembalikan
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('Peminjaman sudah dikembalikan');

        DB::insert(
            'INSERT INTO detail_peminjamans (peminjaman_id, buku_id, jumlah, created_at, updated_at) VALUES (?, ?, ?, ?, ?)',
            [1, 7, 1, now(), now()]
        );
    }

    public function test_trigger_after_update_mencatat_audit_perubahan_status(): void
    {
        $logSebelum = DB::table('log_status_peminjamans')->where('peminjaman_id', 14)->count();
        $this->assertSame(0, $logSebelum);

        DB::update('UPDATE peminjamans SET status = ? WHERE id = ?', ['dikembalikan', 14]);

        $log = DB::table('log_status_peminjamans')->where('peminjaman_id', 14)->first();
        $this->assertNotNull($log);
        $this->assertSame('dipinjam', $log->status_lama);
        $this->assertSame('dikembalikan', $log->status_baru);

        // UPDATE yang tidak mengubah status tidak boleh menambah log
        DB::update('UPDATE peminjamans SET updated_at = NOW() WHERE id = ?', [14]);
        $this->assertSame(1, DB::table('log_status_peminjamans')->where('peminjaman_id', 14)->count());
    }

    // ------------------------------------------------------------------
    // CONSTRAINT: CHECK, FK, UNIQUE
    // ------------------------------------------------------------------
    public function test_check_constraint_menolak_stok_negatif(): void
    {
        $this->expectException(QueryException::class);

        DB::update('UPDATE bukus SET stok = -1 WHERE id = 1');
    }

    public function test_check_constraint_menolak_status_tidak_valid(): void
    {
        $this->expectException(QueryException::class);

        DB::update('UPDATE peminjamans SET status = ? WHERE id = ?', ['hilang', 7]);
    }

    public function test_check_constraint_menolak_kondisi_buku_tidak_valid(): void
    {
        $this->expectException(QueryException::class);

        DB::update('UPDATE detail_peminjamans SET kondisi_kembali = ? WHERE peminjaman_id = ? AND buku_id = ?', ['bagus', 7, 1]);
    }

    public function test_fk_menolak_hapus_kategori_yang_masih_dipakai_buku(): void
    {
        try {
            DB::delete('DELETE FROM kategoris WHERE id = ?', [1]); // SAINS punya 3 buku
            $this->fail('FK seharusnya menolak penghapusan kategori yang dipakai.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('1451', $e->getMessage());
        }

        $this->assertDatabaseHas('kategoris', ['id' => 1]);

        // kategori tanpa buku (SENI) berhasil dihapus
        $terhapus = DB::delete('DELETE FROM kategoris WHERE id = ?', [6]);
        $this->assertSame(1, $terhapus);
        $this->assertDatabaseMissing('kategoris', ['id' => 6]);
    }

    public function test_fk_menolak_peminjaman_dengan_anggota_tidak_ada(): void
    {
        $this->expectException(QueryException::class);

        DB::table('peminjamans')->insert([
            'anggota_id' => 9999,
            'user_id' => 2,
            'tanggal_pinjam' => '2026-12-22',
            'tanggal_jatuh_tempo' => '2026-12-29',
            'status' => 'dipinjam',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_unique_menolak_buku_ganda_dalam_satu_peminjaman(): void
    {
        $this->expectException(QueryException::class);

        // peminjaman 7 sudah memuat buku 1
        DB::insert(
            'INSERT INTO detail_peminjamans (peminjaman_id, buku_id, jumlah, created_at, updated_at) VALUES (?, ?, ?, ?, ?)',
            [7, 1, 1, now(), now()]
        );
    }

    // ------------------------------------------------------------------
    // PROCEDURE (SQL-10)
    // ------------------------------------------------------------------
    public function test_procedure_pengembalian_memproses_status_stok_denda_dan_audit(): void
    {
        // peminjaman 14: buku 7 dan 12, jatuh tempo 2026-12-28, stok masing-masing 2
        $this->assertSame(2, (int) DB::table('bukus')->where('id', 7)->value('stok'));
        $this->assertSame(2, (int) DB::table('bukus')->where('id', 12)->value('stok'));

        // kondisi per buku disimpan pada detail (desain baru)
        DB::update("UPDATE detail_peminjamans SET kondisi_kembali = 'baik' WHERE peminjaman_id = ?", [14]);

        DB::transaction(function () {
            DB::statement('CALL sp_proses_pengembalian(?, ?, ?, @p_hari, @p_denda)', [14, 3, '2026-12-30']);
            $out = DB::selectOne('SELECT @p_hari AS hari, @p_denda AS denda');

            $this->assertSame(2, (int) $out->hari);     // 30 - 28 = 2 hari
            $this->assertSame(2000, (int) $out->denda); // 2 x Rp1.000
        });

        $this->assertDatabaseHas('pengembalians', [
            'peminjaman_id' => 14,
            'user_id' => 3,
            'tanggal_kembali' => '2026-12-30',
            'denda' => 2000,
        ]);

        $this->assertDatabaseHas('peminjamans', ['id' => 14, 'status' => 'dikembalikan']);
        $this->assertDatabaseHas('log_status_peminjamans', [
            'peminjaman_id' => 14,
            'status_lama' => 'dipinjam',
            'status_baru' => 'dikembalikan',
        ]);

        // stok kedua buku kembali bertambah sesuai jumlah di detail
        $this->assertSame(3, (int) DB::table('bukus')->where('id', 7)->value('stok'));
        $this->assertSame(3, (int) DB::table('bukus')->where('id', 12)->value('stok'));
    }

    public function test_procedure_buku_hilang_tidak_menambah_stok(): void
    {
        // peminjaman 8 berisi buku 2 dan 8; buku 2 dinyatakan hilang
        $this->assertSame(3, (int) DB::table('bukus')->where('id', 2)->value('stok'));
        $this->assertSame(4, (int) DB::table('bukus')->where('id', 8)->value('stok'));

        DB::update("UPDATE detail_peminjamans SET kondisi_kembali = 'hilang' WHERE peminjaman_id = ? AND buku_id = ?", [8, 2]);
        DB::update("UPDATE detail_peminjamans SET kondisi_kembali = 'baik' WHERE peminjaman_id = ? AND buku_id = ?", [8, 8]);

        DB::statement('CALL sp_proses_pengembalian(?, ?, ?, @p_hari, @p_denda)', [8, 2, '2026-12-30']);

        // buku hilang tidak dikembalikan ke stok; buku baik bertambah 1
        $this->assertSame(3, (int) DB::table('bukus')->where('id', 2)->value('stok'));
        $this->assertSame(5, (int) DB::table('bukus')->where('id', 8)->value('stok'));
    }

    public function test_procedure_menolak_pengembalian_ganda(): void
    {
        DB::update("UPDATE detail_peminjamans SET kondisi_kembali = 'baik' WHERE peminjaman_id = ?", [14]);
        DB::statement('CALL sp_proses_pengembalian(?, ?, ?, @p_hari, @p_denda)', [14, 3, '2026-12-29']);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('Peminjaman ini sudah dikembalikan');

        DB::statement('CALL sp_proses_pengembalian(?, ?, ?, @p_hari, @p_denda)', [14, 3, '2026-12-30']);
    }

    public function test_procedure_menolak_tanggal_kembali_sebelum_tanggal_pinjam(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('Tanggal kembali tidak boleh sebelum tanggal pinjam');

        DB::statement('CALL sp_proses_pengembalian(?, ?, ?, @p_hari, @p_denda)', [14, 3, '2026-12-01']);
    }

    public function test_procedure_menolak_kondisi_buku_yang_belum_diisi(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('Kondisi setiap buku wajib diisi');

        // peminjaman 14 belum mengisi kondisi_kembali pada detailnya
        DB::statement('CALL sp_proses_pengembalian(?, ?, ?, @p_hari, @p_denda)', [14, 3, '2026-12-30']);
    }

    // ------------------------------------------------------------------
    // Raw query berparameter (SQL-03 / SQL-06)
    // ------------------------------------------------------------------
    public function test_raw_select_berparameter_dan_aman_dari_injeksi(): void
    {
        $hasil = DB::select(
            "SELECT b.judul FROM bukus b
              WHERE (b.judul LIKE ? OR b.pengarang LIKE ?) AND b.kategori_id = ?
              ORDER BY b.judul",
            ['%basis%', '%basis%', 4]
        );

        $this->assertSame(
            ['Basis Data Lanjutan', 'Dasar-Dasar Basis Data'],
            array_map(fn ($r) => $r->judul, $hasil)
        );

        // upaya injeksi diperlakukan sebagai teks biasa: 0 baris
        $injeksi = DB::select(
            'SELECT b.id FROM bukus b WHERE b.judul LIKE ?',
            ["' OR 1=1 -- "]
        );
        $this->assertCount(0, $injeksi);
    }

    public function test_left_join_dan_subquery_not_exists(): void
    {
        $belumPernah = DB::select(
            'SELECT b.judul FROM bukus b
              WHERE NOT EXISTS (SELECT 1 FROM detail_peminjamans d WHERE d.buku_id = b.id)
              ORDER BY b.judul'
        );
        $this->assertSame(['Pengantar Statistika Terapan'], array_map(fn ($r) => $r->judul, $belumPernah));

        $anggotaTanpaPinjaman = DB::select(
            'SELECT a.kode_anggota FROM anggotas a
              LEFT JOIN peminjamans p ON p.anggota_id = a.id
              WHERE p.id IS NULL ORDER BY a.kode_anggota'
        );
        $this->assertSame(['A006', 'A007', 'A008'], array_map(fn ($r) => $r->kode_anggota, $anggotaTanpaPinjaman));
    }

    public function test_group_by_having_menyaring_kelompok_setelah_agregasi(): void
    {
        $lolos = DB::select(
            'SELECT k.nama_kategori, SUM(b.stok) AS total_stok
               FROM kategoris k LEFT JOIN bukus b ON b.kategori_id = k.id
              GROUP BY k.id, k.nama_kategori
             HAVING SUM(b.stok) >= 5
              ORDER BY total_stok DESC'
        );

        $nama = array_map(fn ($r) => $r->nama_kategori, $lolos);
        $this->assertContains('SASTRA', $nama);       // tepat 5 -> lolos
        $this->assertNotContains('SENI', $nama);      // 0 -> tersaring HAVING
    }
}
