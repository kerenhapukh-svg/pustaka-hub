<?php

namespace App\Filament\Resources\Pengembalians\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PengembaliansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('peminjaman.anggota.nama')
                    ->label('Anggota')
                    ->searchable(),
                TextColumn::make('tanggal_kembali')
                    ->label('Tgl Kembali')
                    ->date('d M Y'),
                TextColumn::make('kondisi_buku')
                    ->label('Kondisi')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'baik' => 'success',
                        'rusak' => 'warning',
                        'hilang' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('jumlah_hari_terlambat')
                    ->label('Hari Terlambat'),
                TextColumn::make('denda')
                    ->label('Denda')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state, 0, ',', '.')),
                TextColumn::make('petugas.name')
                    ->label('Petugas'),
            ])
            ->defaultSort('created_at', 'desc');
    }
}