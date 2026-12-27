<?php

namespace App\Filament\Resources\Pengembalians\Pages;

use App\Filament\Resources\Pengembalians\PengembalianResource;
use Carbon\Carbon;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditPengembalian extends EditRecord
{
    protected static string $resource = PengembalianResource::class;

    protected const TARIF_DENDA_PER_HARI = 2000;

    // Kondisi yang TIDAK menambah stok saat buku dikembalikan
    protected const KONDISI_TIDAK_MENAMBAH_STOK = ['hilang'];

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $peminjaman = $this->record->peminjaman;

        $jatuhTempo = Carbon::parse($peminjaman->tanggal_jatuh_tempo)->startOfDay();
        $kembali = Carbon::parse($data['tanggal_kembali'])->startOfDay();

        $hariTerlambat = $kembali->greaterThan($jatuhTempo)
            ? (int) $jatuhTempo->diffInDays($kembali)
            : 0;

        $data['user_id'] = Auth::id();
        $data['denda'] = $hariTerlambat * self::TARIF_DENDA_PER_HARI;

        return $data;
    }

    protected function afterSave(): void
    {
        $peminjaman = $this->record->peminjaman;

        // Pengaman: stok hanya diproses sekali
        if ($peminjaman->status !== 'dipinjam') {
            return;
        }

        foreach ($peminjaman->details()->with('buku')->get() as $detail) {
            if (! in_array($detail->kondisi_kembali, self::KONDISI_TIDAK_MENAMBAH_STOK, true)) {
                $detail->buku->increment('stok', $detail->jumlah);
            }
        }

        $peminjaman->update(['status' => 'dikembalikan']);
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