<?php

namespace App\Filament\Pages;

use App\Support\Peran;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

/**
 * Halaman Laporan & Analitik — memakai raw SQL (DB::select) untuk
 *   - SELECT berfilter (LIKE, OR, AND, ORDER BY)          -> filter buku
 *   - JOIN (INNER JOIN / LEFT JOIN)                       -> buku+kategori, rekap, anggota belum meminjam
 *   - GROUP BY + HAVING                                   -> rekap kategori
 *   - Subquery scalar berkorelasi + IN/NOT EXISTS + scalar -> analitik
 *   - VIEW (v_peminjaman_aktif)                           -> peminjaman aktif & denda berjalan
 * Masing-masing query adalah jalur integrasi raw SQL yang terdokumentasi
 * di Lampiran F laporan.
 */
class LaporanPustaka extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Laporan & Analitik';

    protected static ?string $title = 'Laporan & Analitik Pustaka';

    protected static ?string $slug = 'laporan-pustaka';

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.pages.laporan-pustaka';

    public string $kataKunci = '';

    public string $kategoriId = '';

    public string $ketersediaan = 'semua';

    public static function canAccess(): bool
    {
        return Peran::adalah('admin', 'petugas');
    }

    public function resetFilter(): void
    {
        $this->kataKunci = '';
        $this->kategoriId = '';
        $this->ketersediaan = 'semua';
    }

    protected function getViewData(): array
    {
        $kunci = '%'.trim($this->kataKunci).'%';

        // 1) SELECT berfilter: LIKE/OR + AND + ORDER BY, seluruh nilai lewat parameter (?) 
        $sqlBuku = 'SELECT b.id, b.judul, b.pengarang, b.penerbit, b.tahun_terbit,
                           b.stok, b.lokasi_rak, k.nama_kategori
                      FROM bukus b
                INNER JOIN kategoris k ON k.id = b.kategori_id
                     WHERE (b.judul LIKE ? OR b.pengarang LIKE ?)';
        $bind = [$kunci, $kunci];

        if ($this->kategoriId !== '') {
            $sqlBuku .= ' AND b.kategori_id = ?';
            $bind[] = (int) $this->kategoriId;
        }

        if ($this->ketersediaan === 'tersedia') {
            $sqlBuku .= ' AND b.stok > 0';
        } elseif ($this->ketersediaan === 'habis') {
            $sqlBuku .= ' AND b.stok = 0';
        }

        $sqlBuku .= ' ORDER BY b.judul ASC';

        // 2) VIEW: peminjaman aktif + denda berjalan (memanggil stored function)
        $peminjamanAktif = DB::select(
            'SELECT peminjaman_id, kode_anggota, nama_anggota, judul, jumlah,
                    tanggal_pinjam, tanggal_jatuh_tempo,
                    hari_terlambat_berjalan, denda_berjalan
               FROM v_peminjaman_aktif
              ORDER BY hari_terlambat_berjalan DESC, tanggal_jatuh_tempo ASC, judul ASC'
        );

        // 3) LEFT JOIN + GROUP BY + HAVING: kategori dengan total stok minimal 5
        $rekapKategori = DB::select(
            'SELECT k.nama_kategori, COUNT(b.id) AS jumlah_judul, SUM(b.stok) AS total_stok
               FROM kategoris k
          LEFT JOIN bukus b ON b.kategori_id = k.id
           GROUP BY k.id, k.nama_kategori
             HAVING SUM(b.stok) >= 5
              ORDER BY total_stok DESC, k.nama_kategori'
        );

        // 4) Subquery scalar berkorelasi: jumlah peminjaman tiap anggota
        $perAnggota = DB::select(
            'SELECT a.kode_anggota, a.nama,
                    (SELECT COUNT(*) FROM peminjamans p WHERE p.anggota_id = a.id) AS jumlah_peminjaman,
                    (SELECT COUNT(*) FROM peminjamans p
                      WHERE p.anggota_id = a.id AND p.status = \'dipinjam\') AS sedang_dipinjam
               FROM anggotas a
              ORDER BY jumlah_peminjaman DESC, a.kode_anggota ASC'
        );

        // 5) Subquery NOT EXISTS: buku yang belum pernah dipinjam
        $belumPernahDipinjam = DB::select(
            'SELECT b.id, b.judul, b.pengarang, b.stok
               FROM bukus b
              WHERE NOT EXISTS (SELECT 1 FROM detail_peminjamans d WHERE d.buku_id = b.id)
              ORDER BY b.judul'
        );

        // 6) LEFT JOIN + IS NULL: anggota yang belum pernah meminjam
        $anggotaBelumPinjam = DB::select(
            'SELECT a.kode_anggota, a.nama
               FROM anggotas a
          LEFT JOIN peminjamans p ON p.anggota_id = a.id
              WHERE p.id IS NULL
              ORDER BY a.kode_anggota'
        );

        // 7) Subquery scalar di WHERE: buku dengan stok di atas rata-rata
        $diAtasRata = DB::select(
            'SELECT b.judul, b.stok
               FROM bukus b
              WHERE b.stok > (SELECT AVG(stok) FROM bukus)
              ORDER BY b.stok DESC, b.judul'
        );

        $rataStok = DB::selectOne('SELECT AVG(stok) AS rata FROM bukus');

        return [
            'buku' => DB::select($sqlBuku, $bind),
            'kategoriOptions' => DB::select('SELECT id, nama_kategori FROM kategoris ORDER BY nama_kategori'),
            'peminjamanAktif' => $peminjamanAktif,
            'rekapKategori' => $rekapKategori,
            'perAnggota' => $perAnggota,
            'belumPernahDipinjam' => $belumPernahDipinjam,
            'anggotaBelumPinjam' => $anggotaBelumPinjam,
            'diAtasRata' => $diAtasRata,
            'rataStok' => $rataStok?->rata,
        ];
    }
}
