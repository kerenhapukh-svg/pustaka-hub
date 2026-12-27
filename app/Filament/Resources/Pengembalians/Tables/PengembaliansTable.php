<?php

namespace App\Filament\Resources\Pengembalians\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PengembaliansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('peminjaman.anggota.nama')
                    ->label('Anggota')
                    ->searchable(),
                TextColumn::make('peminjaman.tanggal_pinjam')
                    ->label('Tgl Pinjam')
                    ->date('d M Y'),
                TextColumn::make('peminjaman.tanggal_jatuh_tempo')
                    ->label('Jatuh Tempo')
                    ->date('d M Y'),
                TextColumn::make('tanggal_kembali')
                    ->label('Tgl Kembali')
                    ->date('d M Y')
                    ->placeholder('-'),
                TextColumn::make('peminjaman.status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'dipinjam' => 'warning',
                        'dikembalikan' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('denda')
                    ->label('Denda')
                    ->formatStateUsing(fn ($state, $record) => $record->tanggal_kembali
                        ? 'Rp ' . number_format($state, 0, ',', '.')
                        : '-'),
                TextColumn::make('petugas.name')
                    ->label('Petugas')
                    ->placeholder('-'),
            ])
            ->filters([
                Filter::make('belum_dikembalikan')
                    ->label('Belum dikembalikan')
                    ->query(fn (Builder $query): Builder => $query->whereHas(
                        'peminjaman',
                        fn (Builder $q) => $q->where('status', 'dipinjam')
                    ))
                    ->default(),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Proses Pengembalian')
                    ->visible(fn ($record) => $record->peminjaman?->status === 'dipinjam'),
            ])
            ->emptyStateHeading('Tidak ada data pengembalian')
            ->emptyStateDescription('Peminjaman yang belum dikembalikan muncul di sini. Matikan filter untuk melihat yang sudah selesai.')
            ->defaultSort('id', 'desc');
    }
}