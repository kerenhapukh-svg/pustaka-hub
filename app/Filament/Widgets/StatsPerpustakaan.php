<?php

namespace App\Filament\Widgets;

use App\Models\Anggota;
use App\Models\Buku;
use App\Models\DetailPeminjaman;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Support\Peran;

class StatsPerpustakaan extends StatsOverviewWidget
{

    protected static ?int $sort = -10;

    public static function canView(): bool
    {
        return Peran::adalah('admin', 'petugas');
    }

    protected function getStats(): array
    {
        // Jumlah eksemplar buku yang sedang dipinjam
        $sedangDipinjam = DetailPeminjaman::whereHas('peminjaman', function ($query) {
            $query->where('status', 'dipinjam');
        })->sum('jumlah');

        // Jumlah eksemplar buku yang sudah dikembalikan
        $sudahDikembalikan = DetailPeminjaman::whereHas('peminjaman', function ($query) {
            $query->where('status', 'dikembalikan');
        })->sum('jumlah');

        return [
            Stat::make('Jumlah Buku', Buku::count())
                ->description('Judul buku di perpustakaan')
                ->descriptionIcon('heroicon-o-book-open')
                ->color('primary'),

            Stat::make('Jumlah Anggota', Anggota::count())
                ->description('Anggota terdaftar')
                ->descriptionIcon('heroicon-o-users')
                ->color('success'),

            Stat::make('Sedang Dipinjam', $sedangDipinjam)
                ->description('Buku yang belum kembali')
                ->descriptionIcon('heroicon-o-arrow-up-tray')
                ->color('warning'),

            Stat::make('Sudah Dikembalikan', $sudahDikembalikan)
                ->description('Buku yang sudah kembali')
                ->descriptionIcon('heroicon-o-arrow-down-tray')
                ->color('info'),
                
        ];
    }
}