<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan aturan integritas yang tidak dapat dinyatakan lewat Blueprint
     * Laravel (UNIQUE gabungan, CHECK, indeks laporan) serta tabel audit untuk
     * trigger perubahan status peminjaman.
     */
    public function up(): void
    {
        Schema::create('log_status_peminjamans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peminjaman_id')
                ->constrained('peminjamans')
                ->cascadeOnDelete();
            $table->string('status_lama', 15)->nullable();
            $table->string('status_baru', 15);
            $table->timestamp('diubah_pada')->useCurrent();

            $table->index('peminjaman_id', 'idx_log_status_peminjaman');
        });

        // RB-08: nama kategori unik; buku unik per (judul, pengarang).
        DB::statement('ALTER TABLE kategoris ADD CONSTRAINT kategoris_nama_kategori_unique UNIQUE (nama_kategori)');
        DB::statement('ALTER TABLE bukus ADD CONSTRAINT bukus_judul_pengarang_unique UNIQUE (judul, pengarang)');

        // RB-05: satu buku satu baris per peminjaman.
        DB::statement('ALTER TABLE detail_peminjamans ADD CONSTRAINT detail_peminjaman_buku_unique UNIQUE (peminjaman_id, buku_id)');

        // Indeks untuk laporan peminjaman aktif/terlambat dan filter tanggal.
        DB::statement('ALTER TABLE peminjamans ADD INDEX idx_peminjaman_status_tempo (status, tanggal_jatuh_tempo)');
        DB::statement('ALTER TABLE peminjamans ADD INDEX idx_peminjaman_tanggal (tanggal_pinjam)');

        // RB: nilai yang sah untuk kolom-kolom terbatas.
        DB::statement("ALTER TABLE users ADD CONSTRAINT chk_users_role CHECK (role IN ('admin','petugas'))");
        DB::statement('ALTER TABLE bukus ADD CONSTRAINT chk_bukus_stok CHECK (stok >= 0)');
        DB::statement('ALTER TABLE bukus ADD CONSTRAINT chk_bukus_tahun CHECK (tahun_terbit IS NULL OR tahun_terbit BETWEEN 1900 AND 2100)');
        DB::statement("ALTER TABLE peminjamans ADD CONSTRAINT chk_peminjaman_status CHECK (status IN ('dipinjam','dikembalikan'))");
        DB::statement('ALTER TABLE peminjamans ADD CONSTRAINT chk_peminjaman_tanggal CHECK (tanggal_jatuh_tempo >= tanggal_pinjam)');
        DB::statement('ALTER TABLE detail_peminjamans ADD CONSTRAINT chk_detail_jumlah CHECK (jumlah >= 1)');
        DB::statement("ALTER TABLE detail_peminjamans ADD CONSTRAINT chk_detail_kondisi CHECK (kondisi_kembali IS NULL OR kondisi_kembali IN ('baik','rusak','hilang'))");
        DB::statement('ALTER TABLE pengembalians ADD CONSTRAINT chk_pengembalian_denda CHECK (denda >= 0)');
    }

    public function down(): void
    {
        foreach ([
            ['users', 'chk_users_role'],
            ['bukus', 'chk_bukus_stok'],
            ['bukus', 'chk_bukus_tahun'],
            ['peminjamans', 'chk_peminjaman_status'],
            ['peminjamans', 'chk_peminjaman_tanggal'],
            ['detail_peminjamans', 'chk_detail_jumlah'],
            ['detail_peminjamans', 'chk_detail_kondisi'],
            ['pengembalians', 'chk_pengembalian_denda'],
            ['kategoris', 'kategoris_nama_kategori_unique'],
            ['bukus', 'bukus_judul_pengarang_unique'],
            ['detail_peminjamans', 'detail_peminjaman_buku_unique'],
        ] as [$table, $constraint]) {
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$constraint}");
        }

        DB::statement('ALTER TABLE peminjamans DROP INDEX idx_peminjaman_status_tempo');
        DB::statement('ALTER TABLE peminjamans DROP INDEX idx_peminjaman_tanggal');

        Schema::dropIfExists('log_status_peminjamans');
    }
};
