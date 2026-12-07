<?php

namespace App\Filament\Resources\Peminjamen\Schemas;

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
                    ->required(),
                Repeater::make('details')
                    ->label('Buku yang Dipinjam')
                    ->relationship()
                    ->schema([
                        Select::make('buku_id')
                            ->label('Buku')
                            ->relationship(
                                'buku',
                                'judul',
                                fn ($query) => $query->where('stok', '>', 0)
                            )
                            ->searchable()
                            ->preload()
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
