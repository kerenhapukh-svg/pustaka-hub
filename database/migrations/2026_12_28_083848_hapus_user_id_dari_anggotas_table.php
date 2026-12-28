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
        // Hapus trigger hanya jika sebelumnya dibuat (Cara A)
        DB::unprepared('DROP TRIGGER IF EXISTS trg_sinkron_nama_anggota');

        Schema::table('anggotas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });

        // Hapus akun anggota yang tidak pernah mencatat transaksi
        DB::table('users')
            ->where('role', 'anggota')
            ->whereNotIn('id', DB::table('peminjamans')->select('user_id'))
            ->whereNotIn('id', DB::table('pengembalians')->select('user_id'))
            ->delete();

        // Akun anggota yang tersisa (pernah mencatat transaksi) dijadikan petugas
        DB::table('users')->where('role', 'anggota')->update(['role' => 'petugas']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('petugas')->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('anggota')->change();
        });

        Schema::table('anggotas', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->nullOnDelete();
        });
    }
};
