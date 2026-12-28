<?php

namespace App\Filament\Resources\Pengembalians\Pages;

use App\Filament\Resources\Pengembalians\PengembalianResource;
use Filament\Resources\Pages\ListRecords;

class ListPengembalians extends ListRecords
{
    protected static string $resource = PengembalianResource::class;

    protected function getHeaderActions(): array
    {
        // Baris pengembalian dibuat otomatis saat peminjaman dicatat,
        // sehingga tidak ada aksi "buat" di halaman ini.
        return [];
    }
}
