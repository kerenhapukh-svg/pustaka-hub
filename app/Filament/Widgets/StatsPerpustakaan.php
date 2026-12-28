<?php

namespace App\Filament\Widgets;

use App\Support\Peran;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StatsPerpustakaan extends StatsOverviewWidget
{
    protected static ?int $sort = -10;

    // Kartu statistik dirender langsung (bukan lazy) agar angka dashboard
    // selalu terlihat pada tampilan pertama.
    protected static ?bool $isLazyLoaded = false;

    public static function canView(): bool
    {
        return Peran::adalah('admin', 'petugas');
    }

    /**
     * Raw SQL — SELECT dari VIEW v_statistik_perpustakaan.
     * Satu query mengambil seluruh angka ringkasan (jumlah buku, anggota,
     * eksemplar dipinjam/dikembalikan, peminjaman terlambat, total denda).
     */
    protected function getStats(): array
    {
        $stat = DB::selectOne(
            'SELECT jumlah_buku, jumlah_anggota, sedang_dipinjam, sudah_dikembalikan,
                    peminjaman_terlambat, total_denda_terkumpul
               FROM v_statistik_perpustakaan'
        );

        return [
            Stat::make('Jumlah Buku', (int) $stat->jumlah_buku)
                ->description('Judul buku di perpustakaan')
                ->descriptionIcon('heroicon-o-book-open')
                ->color('primary'),

            Stat::make('Jumlah Anggota', (int) $stat->jumlah_anggota)
                ->description('Anggota terdaftar')
                ->descriptionIcon('heroicon-o-users')
                ->color('success'),

            Stat::make('Sedang Dipinjam', (int) $stat->sedang_dipinjam)
                ->description('Eksemplar yang belum kembali')
                ->descriptionIcon('heroicon-o-arrow-up-tray')
                ->color('warning'),

            Stat::make('Sudah Dikembalikan', (int) $stat->sudah_dikembalikan)
                ->description('Eksemplar yang sudah kembali')
                ->descriptionIcon('heroicon-o-arrow-down-tray')
                ->color('info'),

            Stat::make('Peminjaman Terlambat', (int) $stat->peminjaman_terlambat)
                ->description('Melewati jatuh tempo')
                ->descriptionIcon('heroicon-o-exclamation-triangle')
                ->color('danger'),

            Stat::make('Denda Terkumpul', 'Rp'.number_format((int) $stat->total_denda_terkumpul, 0, ',', '.'))
                ->description('Dari pengembalian yang diproses')
                ->descriptionIcon('heroicon-o-banknotes')
                ->color('gray'),
        ];
    }
}
