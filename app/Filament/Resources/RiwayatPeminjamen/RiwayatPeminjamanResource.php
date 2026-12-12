<?php

namespace App\Filament\Resources\RiwayatPeminjamen;

use App\Models\Anggota;
use App\Support\Peran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;
use App\Filament\Resources\RiwayatPeminjamen\Pages\ListRiwayatPeminjamen;
use App\Filament\Resources\RiwayatPeminjamen\Tables\RiwayatPeminjamenTable;
use App\Models\Peminjaman;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class RiwayatPeminjamanResource extends Resource
{
    protected static ?string $model = Peminjaman::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $navigationLabel = 'Riwayat Peminjaman';

    protected static ?string $modelLabel = 'Riwayat Peminjaman';

    protected static ?string $pluralModelLabel = 'Riwayat Peminjaman';

    protected static ?string $slug = 'riwayat-peminjaman';

    public static function canViewAny(): bool
    {
        return Peran::adalah('admin', 'petugas', 'anggota');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (Peran::adalah('anggota')) {
            $anggotaId = Anggota::where('user_id', Auth::id())->value('id');

            $query->where('anggota_id', $anggotaId);
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return RiwayatPeminjamenTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRiwayatPeminjamen::route('/'),
        ];
    }
}