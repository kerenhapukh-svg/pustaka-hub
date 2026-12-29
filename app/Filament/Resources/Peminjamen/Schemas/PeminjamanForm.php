<?php

namespace App\Filament\Resources\Peminjamen\Schemas;

use App\Models\Buku;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PeminjamanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('anggota_id')
                    ->label('Anggota')
                    ->relationship('anggota', 'nama')
                    ->searchable()
                    ->preload()
                    ->required(),
                DatePicker::make('tanggal_pinjam')
                    ->label('Tanggal Pinjam')
                    ->default(now())
                    ->required(),
                DatePicker::make('tanggal_jatuh_tempo')
                    ->label('Tanggal Jatuh Tempo')
                    ->default(now()->addDays(7))
                    ->afterOrEqual('tanggal_pinjam')
                    ->required(),
                // Repeater TANPA ->relationship(): baris detail disimpan sendiri
                // oleh CreatePeminjaman dengan DB::insert (raw SQL), bukan Eloquent.
                Repeater::make('details')
                    ->label('Buku yang Dipinjam')
                    ->schema([
                        Select::make('buku_id')
                            ->label('Buku')
                            ->options(fn () => Buku::query()
                                ->where('stok', '>', 0)
                                ->orderBy('judul')
                                ->get()
                                ->mapWithKeys(fn (Buku $b) => [$b->id => $b->judul.' (stok '.$b->stok.')']))
                            ->searchable()
                            ->required(),
                        TextInput::make('jumlah')
                            ->numeric()
                            ->default(1)
                            ->minValue(1)
                            ->required(),
                    ])
                    ->minItems(1)
                    ->defaultItems(1)
                    ->columnSpanFull(),
            ]);
    }
}
