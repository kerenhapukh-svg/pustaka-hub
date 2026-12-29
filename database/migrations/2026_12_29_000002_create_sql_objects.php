<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Objek SQL (FUNCTION, PROCEDURE, VIEW, TRIGGER) dibuat dari berkas db/*.sql
     * supaya objek yang dipakai aplikasi sama persis dengan yang dilampirkan
     * pada laporan.
     */
    public function up(): void
    {
        if (! $this->didukung()) {
            return;
        }

        // Urutan penting: FUNCTION -> PROCEDURE -> VIEW (memakai function) -> TRIGGER
        foreach ([
            '06_function.sql',
            '07_procedure.sql',
            '04_view.sql',
            '05_trigger.sql',
        ] as $file) {
            $this->jalankanBerkas($file);
        }
    }

    public function down(): void
    {
        if (! $this->didukung()) {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS trg_detail_before_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_detail_after_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_peminjaman_after_update');
        DB::unprepared('DROP VIEW IF EXISTS v_statistik_perpustakaan');
        DB::unprepared('DROP VIEW IF EXISTS v_rekap_kategori');
        DB::unprepared('DROP VIEW IF EXISTS v_peminjaman_aktif');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_proses_pengembalian');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_hitung_denda');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_hari_terlambat');
    }

    private function didukung(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }

    private function jalankanBerkas(string $file): void
    {
        $path = base_path('db/'.$file);

        if (! is_file($path)) {
            throw new RuntimeException("Berkas SQL tidak ditemukan: {$path}");
        }

        $sql = file_get_contents($path);

        // Buang perintah DELIMITER (khusus klien mysql CLI) dan pakai '$$' sebagai pemisah
        $sql = preg_replace('/^\s*DELIMITER\s+\S+\s*$/mi', '', $sql);
        $sql = str_replace('$$', ';', $sql);

        DB::unprepared($sql);
    }
};
