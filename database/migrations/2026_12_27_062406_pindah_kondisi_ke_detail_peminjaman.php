<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Kolom kondisi per buku
        if (! Schema::hasColumn('detail_peminjamans', 'kondisi_kembali')) {
            Schema::table('detail_peminjamans', function (Blueprint $table) {
                $table->string('kondisi_kembali')->nullable()->after('jumlah');
            });
        }

        // 2. Salin kondisi lama (satu nilai per pengembalian) ke tiap buku
        if (Schema::hasColumn('pengembalians', 'kondisi_buku')) {
            DB::unprepared('
                UPDATE detail_peminjamans d
                JOIN pengembalians p ON p.peminjaman_id = d.peminjaman_id
                SET d.kondisi_kembali = p.kondisi_buku
            ');
        }

        // 3. Data pengembalian boleh kosong sampai buku dikembalikan
        Schema::table('pengembalians', function (Blueprint $table) {
            $table->date('tanggal_kembali')->nullable()->change();
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });

        if (Schema::hasColumn('pengembalians', 'kondisi_buku')) {
            Schema::table('pengembalians', function (Blueprint $table) {
                $table->dropColumn('kondisi_buku');
            });
        }

        // 4. Baris pengembalian kosong untuk peminjaman yang belum punya
        DB::unprepared('
            INSERT INTO pengembalians (peminjaman_id, denda, created_at, updated_at)
            SELECT id, 0, NOW(), NOW()
            FROM peminjamans
            WHERE id NOT IN (SELECT peminjaman_id FROM pengembalians)
        ');
    }

    public function down(): void
    {
        if (! Schema::hasColumn('pengembalians', 'kondisi_buku')) {
            Schema::table('pengembalians', function (Blueprint $table) {
                $table->string('kondisi_buku')->default('baik');
            });
        }

        if (Schema::hasColumn('detail_peminjamans', 'kondisi_kembali')) {
            Schema::table('detail_peminjamans', function (Blueprint $table) {
                $table->dropColumn('kondisi_kembali');
            });
        }
    }
};
