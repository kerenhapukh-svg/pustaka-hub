<?php

namespace App\Filament\Resources\Pengembalians\Pages;

use App\Filament\Resources\Pengembalians\PengembalianResource;
use App\Models\Peminjaman;
use Carbon\Carbon;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreatePengembalian extends CreateRecord
{
    protected static string $resource = PengembalianResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $peminjaman = Peminjaman::findOrFail($data['peminjaman_id']);

        $jatuhTempo = Carbon::parse($peminjaman->tanggal_jatuh_tempo)->startOfDay();
        $kembali = Carbon::parse($data['tanggal_kembali'])->startOfDay();

        $hariTerlambat = $kembali->greaterThan($jatuhTempo)
            ? (int) $jatuhTempo->diffInDays($kembali)
            : 0;

        $data['user_id'] = Auth::id();
        $data['jumlah_hari_terlambat'] = $hariTerlambat;
        $data['denda'] = $hariTerlambat * 1000;

        return $data;
    }

    protected function afterCreate(): void
    {
        $peminjaman = $this->record->peminjaman;

        foreach ($peminjaman->details as $detail) {
            $detail->buku->increment('stok', $detail->jumlah);
        }

        $peminjaman->update(['status' => 'dikembalikan']);
    }
}