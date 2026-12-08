<?php

namespace App\Filament\Resources\Bukus\Schemas;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BukuForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('judul')
                    ->required(),
                TextInput::make('pengarang')
                    ->required(),
                TextInput::make('penerbit'),
                TextInput::make('tahun_terbit'),
                TextInput::make('stok')
                    ->required()
                    ->numeric()
                    ->default(0),
                Select::make('kategori_id')
                ->label('Kategori')
                ->relationship('kategori', 'nama_kategori')
                ->searchable()
                ->preload()
                ->required(),
                Select::make('kategori_id')
                ->label('Kategori')
                ->relationship('kategori', 'nama_kategori')
                ->searchable()
                ->preload()
                ->required(),
            ]);
    }
}
