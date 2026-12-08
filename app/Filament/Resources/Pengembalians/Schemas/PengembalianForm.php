<?php

namespace App\Filament\Resources\Pengembalians\Schemas;

use App\Models\Peminjaman;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class PengembalianForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('peminjaman_id')
                    ->label('Peminjaman')
                    ->options(function () {
                        return Peminjaman::with('anggota')
                            ->where('status', 'dipinjam')
                            ->get()
                            ->mapWithKeys(fn ($p) => [
                                $p->id => '#' . $p->id . ' - ' . $p->anggota->nama
                                    . ' (jatuh tempo '
                                    . Carbon::parse($p->tanggal_jatuh_tempo)->format('d M Y')
                                    . ')',
                            ]);
                    })
                    ->searchable()
                    ->required(),
                DatePicker::make('tanggal_kembali')
                    ->label('Tanggal Kembali')
                    ->default(now())
                    ->required(),
                Select::make('kondisi_buku')
                    ->label('Kondisi Buku')
                    ->options([
                        'baik' => 'Baik',
                        'rusak' => 'Rusak',
                        'hilang' => 'Hilang',
                    ])
                    ->default('baik')
                    ->required(),
            ]);
    }
}