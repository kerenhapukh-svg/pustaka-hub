<?php

namespace App\Support;

use Illuminate\Database\QueryException;

/**
 * Menerjemahkan pesan error basis data (constraint/trigger/procedure)
 * menjadi kalimat yang dapat dibaca petugas di antarmuka.
 */
class PesanDb
{
    public static function ramah(QueryException $e): string
    {
        $asli = $e->getPrevious()?->getMessage() ?? $e->getMessage();

        foreach ([
            'Stok buku tidak mencukupi' => 'Stok tidak mencukupi: jumlah yang dipinjam melebihi eksemplar yang tersedia.',
            'Peminjaman sudah dikembalikan' => 'Peminjaman ini sudah dikembalikan.',
            'Peminjaman tidak ditemukan' => 'Data peminjaman tidak ditemukan.',
            'Tanggal kembali tidak boleh sebelum tanggal pinjam' => 'Tanggal kembali tidak boleh sebelum tanggal pinjam.',
            'Kondisi setiap buku wajib diisi' => 'Kondisi setiap buku wajib diisi sebelum pengembalian diproses.',
            'chk_peminjaman_tanggal' => 'Tanggal jatuh tempo tidak boleh lebih awal dari tanggal pinjam.',
            'chk_detail_jumlah' => 'Jumlah pinjam minimal 1 eksemplar.',
            'chk_bukus_stok' => 'Stok buku tidak boleh negatif.',
            'chk_bukus_tahun' => 'Tahun terbit tidak valid.',
            'chk_detail_kondisi' => 'Kondisi buku hanya boleh baik, rusak, atau hilang.',
            'chk_peminjaman_status' => 'Status peminjaman tidak valid.',
            'chk_users_role' => 'Peran pengguna tidak valid.',
            'java.lang' => 'Terjadi kesalahan basis data.',
            '1451' => 'Data masih dipakai oleh data lain, sehingga tidak dapat dihapus.',
            '1452' => 'Data rujukan tidak ditemukan (foreign key).',
            '1062' => 'Data sudah ada (duplikat): nilai unik tidak boleh sama.',
        ] as $cari => $pesan) {
            if (str_contains($asli, $cari)) {
                return $pesan;
            }
        }

        return 'Operasi basis data ditolak: '.preg_replace('/^SQLSTATE.*?:\s*/', '', $asli);
    }
}
