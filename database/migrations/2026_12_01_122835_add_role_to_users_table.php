<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('anggota');
            });
        }
    }

    public function down(): void
    {
        // Kolom role dibuat di migrasi create_users_table, jadi tidak dihapus di sini.
    }
};