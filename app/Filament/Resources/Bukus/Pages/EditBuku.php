<?php

namespace App\Filament\Resources\Bukus\Pages;

use App\Filament\Resources\Bukus\BukuResource;
use App\Support\PesanDb;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditBuku extends EditRecord
{
    protected static string $resource = BukuResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * Raw SQL — jalur UPDATE.
     * Data buku (termasuk foto sampul) diperbarui dengan DB::update berparameter;
     * CHECK stok/tahun dan UNIQUE (judul, pengarang) tetap dijaga basis data.
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $foto = $data['foto'] ?? null;

        if (is_array($foto)) {
            $foto = reset($foto) ?: null;
        }

        try {
            DB::update(
                'UPDATE bukus
                    SET judul = ?, pengarang = ?, penerbit = ?, tahun_terbit = ?,
                        stok = ?, lokasi_rak = ?, foto = ?, kategori_id = ?, updated_at = ?
                  WHERE id = ?',
                [
                    $data['judul'],
                    $data['pengarang'],
                    $data['penerbit'] ?? null,
                    $data['tahun_terbit'] ?? null,
                    (int) $data['stok'],
                    $data['lokasi_rak'] ?? null,
                    $foto,
                    $data['kategori_id'],
                    now(),
                    $record->getKey(),
                ]
            );
        } catch (QueryException $e) {
            throw ValidationException::withMessages([
                'data.stok' => PesanDb::ramah($e),
            ]);
        }

        return $record->refresh();
    }
}
