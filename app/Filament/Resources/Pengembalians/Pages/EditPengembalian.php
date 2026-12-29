<?php

namespace App\Filament\Resources\Pengembalians\Pages;

use App\Filament\Resources\Pengembalians\PengembalianResource;
use App\Support\PesanDb;
use Carbon\Carbon;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditPengembalian extends EditRecord
{
    protected static string $resource = PengembalianResource::class;

    /**
     * Form menyimpan tanggal_kembali dan kondisi tiap buku (repeater
     * detail_peminjamans.kondisi_kembali) lebih dulu. Proses pengembalian
     * selebihnya dijalankan stored PROCEDURE: validasi, hitung denda lewat
     * stored FUNCTION, isi baris pengembalian, ubah status, dan kembalikan
     * stok (buku berkondisi 'hilang' tidak menambah stok).
     */
    protected function afterSave(): void
    {
        $peminjaman = $this->record->peminjaman;

        try {
            DB::transaction(function () use ($peminjaman) {
                DB::statement('CALL sp_proses_pengembalian(?, ?, ?, @p_hari, @p_denda)', [
                    $peminjaman->id,
                    Auth::id(),
                    Carbon::parse($this->record->tanggal_kembali)->toDateString(),
                ]);

                DB::selectOne('SELECT @p_hari AS hari_terlambat, @p_denda AS denda');
            });
        } catch (QueryException $e) {
            throw ValidationException::withMessages([
                'data.tanggal_kembali' => PesanDb::ramah($e),
            ]);
        }

        $this->record->refresh();
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Pengembalian berhasil diproses';
    }
}
