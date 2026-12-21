<?php

namespace App\Filament\Resources\RiwayatPeminjamen\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Carbon\Carbon;

class RiwayatPeminjamenTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with([
                'anggota',
                'details.buku',
                'pengembalian',
            ]))
            ->columns([
                TextColumn::make('anggota.nama')
                    ->label('Anggota')
                    ->searchable(),
                TextColumn::make('details.buku.judul')
                    ->label('Buku')
                    ->listWithLineBreaks()
                    ->bulleted(),
                TextColumn::make('tanggal_pinjam')
                    ->label('Tgl Pinjam')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('tanggal_jatuh_tempo')
                    ->label('Jatuh Tempo')
                    ->date('d M Y'),
                TextColumn::make('pengembalian.tanggal_kembali')
                    ->label('Tgl Kembali')
                    ->date('d M Y')
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'dipinjam' => 'warning',
                        'dikembalikan' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('hari_terlambat')
                    ->label('Hari Terlambat')
                    ->state(function ($record): int {
                        $tempo   = Carbon::parse($record->peminjaman->tanggal_jatuh_tempo)->startOfDay();
                        $kembali = Carbon::parse($record->tanggal_kembali)->startOfDay();

                        return max(0, (int) $tempo->diffInDays($kembali, false));
                    }),
                TextColumn::make('pengembalian.denda')
                    ->label('Denda')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'dipinjam' => 'Dipinjam',
                        'dikembalikan' => 'Dikembalikan',
                    ]),
            ])
            ->defaultSort('tanggal_pinjam', 'desc');
    }
}