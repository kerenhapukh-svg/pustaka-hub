<?php

namespace App\Filament\Resources\Kategoris\Pages;

use App\Filament\Resources\Kategoris\KategoriResource;
use Filament\Resources\Pages\EditRecord;

class EditKategori extends EditRecord
{
    protected static string $resource = KategoriResource::class;

    // Penghapusan dilakukan dari tabel (raw SQL di KategorisTable) agar
    // kegagalan FOREIGN KEY dapat ditampilkan sebagai notifikasi.
    protected function getHeaderActions(): array
    {
        return [];
    }
}
