<?php

namespace App\Filament\Resources\Bukus\Schemas;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Forms\Components\FileUpload;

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
                TextInput::make('lokasi_rak')
                    ->label('Lokasi Rak')
                    ->placeholder('Contoh: Rak A-02')
                    ->maxLength(50),
                Select::make('kategori_id')
                ->label('Kategori')
                ->relationship('kategori', 'nama_kategori')
                ->searchable()
                ->preload()
                ->required(),
                FileUpload::make('foto')
                ->label('Foto Sampul')
                ->image()
                ->disk('public')
                ->directory('foto-buku')
                ->visibility('public')
                ->maxSize(2048)
                ->helperText('Format JPG atau PNG, maksimal 2 MB. Boleh dikosongkan.'),
                
            ]);
    }
}
