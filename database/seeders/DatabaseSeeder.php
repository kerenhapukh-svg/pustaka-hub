<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Mengisi data uji dari skrip SQL yang sama dengan Lampiran C (db/02_seed.sql)
     * sehingga data aplikasi dan data laporan selalu identik.
     */
    public function run(): void
    {
        if (DB::table('users')->exists()) {
            $this->command?->info('Data uji sudah ada, seeder dilewati.');

            return;
        }

        $path = base_path('db/02_seed.sql');

        if (! is_file($path)) {
            throw new \RuntimeException("Berkas data uji tidak ditemukan: {$path}");
        }

        DB::unprepared(file_get_contents($path));

        $this->command?->info('Data uji db/02_seed.sql berhasil dimuat.');
    }
}
