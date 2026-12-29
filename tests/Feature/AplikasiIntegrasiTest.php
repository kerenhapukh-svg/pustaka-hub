<?php

namespace Tests\Feature;

use App\Filament\Resources\Bukus\Pages\EditBuku;
use App\Filament\Resources\Peminjamen\Pages\CreatePeminjaman;
use App\Filament\Resources\Pengembalians\Pages\EditPengembalian;
use App\Models\Peminjaman;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Pengujian integrasi raw SQL di aplikasi:
 *  jalur INSERT (peminjaman), CALL procedure (pengembalian), UPDATE (buku),
 *  DELETE (kategori, diuji pada DatabaseObjectsTest), serta halaman Laporan
 *  (SELECT berfilter, JOIN, GROUP BY/HAVING, subquery, VIEW) via panel Filament.
 */
class AplikasiIntegrasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_halaman_laporan_menampilkan_hasil_raw_query(): void
    {
        $this->actingAs(User::find(1)); // admin

        $this->get('/admin/laporan-pustaka')
            ->assertOk()
            ->assertSee('Katalog Buku')
            ->assertSee('Machine Learning untuk Pemula')
            ->assertSee('Peminjaman Aktif')
            ->assertSee('Pengantar Statistika Terapan') // NOT EXISTS: buku belum pernah dipinjam
            ->assertSee('A006');                       // LEFT JOIN + IS NULL
    }

    public function test_form_peminjaman_menyimpan_lewat_raw_insert_dan_trigger_mengurangi_stok(): void
    {
        $this->actingAs(User::find(2)); // petugas1

        $stokAwal = (int) DB::table('bukus')->where('id', 1)->value('stok');
        $jumlahPeminjamanAwal = DB::table('peminjamans')->count();

        Livewire::test(CreatePeminjaman::class)
            ->fillForm([
                'anggota_id' => 1,
                'tanggal_pinjam' => '2026-12-22',
                'tanggal_jatuh_tempo' => '2026-12-29',
                'details' => [
                    ['buku_id' => 1, 'jumlah' => 2],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame($jumlahPeminjamanAwal + 1, DB::table('peminjamans')->count());

        $peminjaman = Peminjaman::with('details')->latest('id')->first();
        $this->assertSame(1, (int) $peminjaman->anggota_id);
        $this->assertSame(2, (int) $peminjaman->user_id);
        $this->assertSame('dipinjam', $peminjaman->status);
        $this->assertSame(2, (int) $peminjaman->details->first()->jumlah);
        $this->assertSame(1, (int) $peminjaman->details->first()->buku_id);

        // baris pengembalian kosong ikut dibuat
        $this->assertDatabaseHas('pengembalians', ['peminjaman_id' => $peminjaman->id, 'denda' => 0]);

        // stok berkurang oleh TRIGGER trg_detail_after_insert (bukan Eloquent)
        $this->assertSame($stokAwal - 2, (int) DB::table('bukus')->where('id', 1)->value('stok'));
    }

    public function test_form_peminjaman_menolak_stok_kurang_lewat_trigger(): void
    {
        $this->actingAs(User::find(2));

        $jumlahAwal = DB::table('peminjamans')->count();

        $hasil = Livewire::test(CreatePeminjaman::class)
            ->fillForm([
                'anggota_id' => 1,
                'tanggal_pinjam' => '2026-12-22',
                'tanggal_jatuh_tempo' => '2026-12-29',
                'details' => [
                    ['buku_id' => 13, 'jumlah' => 3], // stok buku 13 = 2, diminta 3
                ],
            ])
            ->call('create');

        $hasil->assertHasErrors('data.details');
        $this->assertStringContainsString('Stok tidak mencukupi', $hasil->errors()->first('data.details'));
        // stok buku 13 tidak berubah (trigger membatalkan INSERT)
        $this->assertSame(2, (int) DB::table('bukus')->where('id', 13)->value('stok'));

        // transaksi dibatalkan seluruhnya: tidak ada peminjaman baru
        $this->assertSame($jumlahAwal, DB::table('peminjamans')->count());
    }

    public function test_form_pengembalian_memanggil_procedure_dan_mengembalikan_stok(): void
    {
        $this->actingAs(User::find(3)); // petugas2

        // pengembalian id 7 = peminjaman 7 (jatuh tempo 2026-12-17, detail id 13 & 14)
        Livewire::test(EditPengembalian::class, ['record' => 7])
            ->fillForm([
                'tanggal_kembali' => '2026-12-28',
                'details' => [
                    'record-13' => ['kondisi_kembali' => 'baik'],
                    'record-14' => ['kondisi_kembali' => 'baik'],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        // 28 - 17 = 11 hari x Rp1.000 = 11.000
        $this->assertDatabaseHas('pengembalians', [
            'peminjaman_id' => 7,
            'user_id' => 3,
            'tanggal_kembali' => '2026-12-28',
            'denda' => 11000,
        ]);
        $this->assertDatabaseHas('detail_peminjamans', ['id' => 13, 'kondisi_kembali' => 'baik']);
        $this->assertDatabaseHas('peminjamans', ['id' => 7, 'status' => 'dikembalikan']);
        $this->assertDatabaseHas('log_status_peminjamans', [
            'peminjaman_id' => 7,
            'status_lama' => 'dipinjam',
            'status_baru' => 'dikembalikan',
        ]);
        // stok buku 1 dan 5 bertambah 1
        $this->assertSame(5, (int) DB::table('bukus')->where('id', 1)->value('stok'));
        $this->assertSame(7, (int) DB::table('bukus')->where('id', 5)->value('stok'));
    }

    public function test_form_edit_buku_memakai_raw_update(): void
    {
        $this->actingAs(User::find(2)); // petugas1 (pengelola buku)

        Livewire::test(EditBuku::class, ['record' => 1])
            ->fillForm([
                'judul' => 'Machine Learning untuk Pemula (Edisi 2)',
                'pengarang' => 'Agus Santoso',
                'penerbit' => 'Penerbit Nusantara',
                'tahun_terbit' => '2021',
                'stok' => 7,
                'lokasi_rak' => 'RAK A-09',
                'kategori_id' => 1,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('bukus', [
            'id' => 1,
            'judul' => 'Machine Learning untuk Pemula (Edisi 2)',
            'tahun_terbit' => '2021',
            'stok' => 7,
            'lokasi_rak' => 'RAK A-09',
        ]);
    }
}
