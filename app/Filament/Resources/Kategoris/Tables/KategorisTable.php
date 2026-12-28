<?php

namespace App\Filament\Resources\Kategoris\Tables;

use App\Models\Kategori;
use App\Support\PesanDb;
use App\Support\Peran;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class KategorisTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_kategori')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),

                // Raw SQL — jalur DELETE.
                // Kategori yang masih dipakai buku ditolak oleh FOREIGN KEY
                // bukus_kategori_id_foreign; pesannya ditampilkan sebagai notifikasi.
                Action::make('hapusKategori')
                    ->label('Hapus')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Hapus kategori')
                    ->modalDescription('Kategori hanya dapat dihapus bila tidak ada buku yang memakainya.')
                    ->visible(fn () => Peran::adalah('admin', 'petugas'))
                    ->action(function (Kategori $record): void {
                        try {
                            $terhapus = DB::delete('DELETE FROM kategoris WHERE id = ?', [$record->getKey()]);

                            Notification::make()
                                ->title($terhapus > 0 ? 'Kategori dihapus' : 'Kategori tidak ditemukan')
                                ->success()
                                ->send();
                        } catch (QueryException $e) {
                            Notification::make()
                                ->title('Kategori tidak dapat dihapus')
                                ->body(PesanDb::ramah($e))
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->toolbarActions([]);
    }
}
