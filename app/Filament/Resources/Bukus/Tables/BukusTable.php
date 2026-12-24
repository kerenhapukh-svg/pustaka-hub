<?php

namespace App\Filament\Resources\Bukus\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use App\Support\Peran;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;

class BukusTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('judul')
                    ->searchable(),
                TextColumn::make('pengarang')
                    ->searchable(),
                TextColumn::make('kategori.nama_kategori')
                    ->label('Kategori')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('stok'),
                TextColumn::make('lokasi_rak')
                    ->label('Lokasi Rak')
                    ->searchable()
                    ->placeholder('-'),
                ImageColumn::make('foto')
                    ->label('Foto')
                    ->disk('public')
                    ->imageHeight(64),
            ])

            ->emptyStateHeading('Buku tidak ditemukan')
            ->emptyStateDescription('Coba kata kunci lain, misalnya judul, pengarang, atau lokasi rak.')
            ->emptyStateIcon(Heroicon::OutlinedBookOpen)
            ->recordActions([
                EditAction::make()
                    ->visible(fn () => Peran::adalah('petugas')),
                DeleteAction::make()
                    ->visible(fn () => Peran::adalah('petugas')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ])->visible(fn () => Peran::adalah('petugas')),
            ]);

            
            
    }
}