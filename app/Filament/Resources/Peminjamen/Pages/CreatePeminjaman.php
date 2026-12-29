<?php

namespace App\Filament\Resources\Peminjamen\Pages;

use App\Filament\Resources\Peminjamen\PeminjamanResource;
use App\Models\Peminjaman;
use App\Support\PesanDb;
use Carbon\Carbon;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreatePeminjaman extends CreateRecord
{
    protected static string $resource = PeminjamanResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = Auth::id();

        return $data;
    }

    /**
     * Raw SQL — jalur INSERT.
     * Header peminjaman, seluruh detailnya, dan baris pengembalian kosong
     * ditulis dengan DB::insert dalam satu transaksi. Pengurangan stok TIDAK
     * dilakukan di sini: itu tugas trigger trg_detail_after_insert, sedangkan
     * penolakan stok kurang berasal dari trigger trg_detail_before_insert.
     */
    protected function handleRecordCreation(array $data): Model
    {
        $details = collect($data['details'] ?? [])
            ->filter(fn ($d) => ! empty($d['buku_id']))
            ->values();

        try {
            $id = DB::transaction(function () use ($data, $details) {
                DB::insert(
                    'INSERT INTO peminjamans
                        (anggota_id, user_id, tanggal_pinjam, tanggal_jatuh_tempo, status, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [
                        $data['anggota_id'],
                        $data['user_id'],
                        Carbon::parse($data['tanggal_pinjam'])->toDateString(),
                        Carbon::parse($data['tanggal_jatuh_tempo'])->toDateString(),
                        'dipinjam',
                        now(),
                        now(),
                    ]
                );

                $peminjamanId = (int) DB::getPdo()->lastInsertId();

                foreach ($details as $detail) {
                    DB::insert(
                        'INSERT INTO detail_peminjamans
                            (peminjaman_id, buku_id, jumlah, created_at, updated_at)
                         VALUES (?, ?, ?, ?, ?)',
                        [
                            $peminjamanId,
                            $detail['buku_id'],
                            max(1, (int) ($detail['jumlah'] ?? 1)),
                            now(),
                            now(),
                        ]
                    );
                }

                // Baris pengembalian dibuat kosong (belum diproses).
                DB::insert(
                    'INSERT INTO pengembalians (peminjaman_id, denda, created_at, updated_at)
                     VALUES (?, 0, ?, ?)',
                    [$peminjamanId, now(), now()]
                );

                return $peminjamanId;
            });
        } catch (QueryException $e) {
            throw ValidationException::withMessages([
                'data.details' => PesanDb::ramah($e),
            ]);
        }

        return Peminjaman::findOrFail($id);
    }
}
