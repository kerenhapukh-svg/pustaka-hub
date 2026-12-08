<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pengembalians', function (Blueprint $table) {
        $table->id();
        $table->foreignId('peminjaman_id')->unique()->constrained('peminjamans');
        $table->foreignId('user_id')->constrained('users');
        $table->date('tanggal_kembali');
        $table->string('kondisi_buku')->default('baik');
        $table->unsignedInteger('jumlah_hari_terlambat')->default(0);
        $table->unsignedInteger('denda')->default(0);
        $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengembalians');
    }
};
