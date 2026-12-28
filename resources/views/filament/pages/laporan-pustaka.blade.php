<x-filament-panels::page>
    <style>
        .lap-card { background:#fff; border:1px solid rgba(17,24,39,.1); border-radius:.75rem; padding:1.25rem; margin-bottom:1.25rem; box-shadow:0 1px 2px rgba(17,24,39,.04); }
        .lap-card h2 { font-size:1rem; font-weight:600; margin:0 0 .25rem; }
        .lap-card p.lap-desc { font-size:.8125rem; color:#6b7280; margin:0 0 .75rem; }
        .lap-table { width:100%; border-collapse:collapse; font-size:.8125rem; }
        .lap-table th { text-align:left; padding:.45rem .5rem; border-bottom:1px solid rgba(17,24,39,.15); font-weight:600; white-space:nowrap; }
        .lap-table td { padding:.4rem .5rem; border-bottom:1px solid rgba(17,24,39,.07); vertical-align:top; }
        .lap-table tr:last-child td { border-bottom:none; }
        .lap-num { text-align:right; white-space:nowrap; }
        .lap-empty { font-size:.8125rem; color:#6b7280; }
        .lap-filter { display:flex; flex-wrap:wrap; gap:.75rem; align-items:flex-end; margin-bottom:.9rem; }
        .lap-filter label { display:block; font-size:.75rem; font-weight:600; color:#374151; margin-bottom:.2rem; }
        .lap-filter input, .lap-filter select { border:1px solid rgba(17,24,39,.2); border-radius:.5rem; padding:.4rem .6rem; font-size:.8125rem; background:#fff; min-width:11rem; }
        .lap-btn { border:1px solid rgba(17,24,39,.2); border-radius:.5rem; padding:.42rem .8rem; font-size:.8125rem; background:#f9fafb; cursor:pointer; }
        .lap-badge { display:inline-block; padding:.1rem .45rem; border-radius:9999px; font-size:.7rem; font-weight:600; }
        .lap-badge-danger { background:#fee2e2; color:#b91c1c; }
        .lap-badge-ok { background:#dcfce7; color:#15803d; }
    </style>

    {{-- 1. SELECT berfilter: LIKE/OR + AND + ORDER BY --}}
    <div class="lap-card">
        <h2>1. Katalog Buku (raw SELECT berfilter)</h2>
        <p class="lap-desc">
            <code>INNER JOIN</code> bukus–kategoris, filter <code>judul LIKE ? OR pengarang LIKE ?</code>
            + kategori + ketersediaan, diurutkan dengan <code>ORDER BY</code>. Semua nilai memakai parameter terikat (<code>?</code>).
        </p>

        <div class="lap-filter">
            <div>
                <label for="lap-kunci">Kata kunci judul/pengarang</label>
                <input id="lap-kunci" type="text" wire:model.live.debounce.400ms="kataKunci" placeholder="mis. basis, agus">
            </div>
            <div>
                <label for="lap-kategori">Kategori</label>
                <select id="lap-kategori" wire:model.live="kategoriId">
                    <option value="">Semua kategori</option>
                    @foreach ($kategoriOptions as $k)
                        <option value="{{ $k->id }}">{{ $k->nama_kategori }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="lap-ketersediaan">Ketersediaan</label>
                <select id="lap-ketersediaan" wire:model.live="ketersediaan">
                    <option value="semua">Semua</option>
                    <option value="tersedia">Tersedia (stok &gt; 0)</option>
                    <option value="habis">Habis (stok = 0)</option>
                </select>
            </div>
            <button type="button" class="lap-btn" wire:click="resetFilter">Reset</button>
        </div>

        @if (count($buku) === 0)
            <p class="lap-empty">Tidak ada buku yang cocok dengan filter.</p>
        @else
            <table class="lap-table">
                <thead>
                    <tr>
                        <th>ID</th><th>Judul</th><th>Pengarang</th><th>Kategori</th>
                        <th>Tahun</th><th class="lap-num">Stok</th><th>Lokasi Rak</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($buku as $b)
                        <tr>
                            <td>{{ $b->id }}</td>
                            <td>{{ $b->judul }}</td>
                            <td>{{ $b->pengarang }}</td>
                            <td>{{ $b->nama_kategori }}</td>
                            <td>{{ $b->tahun_terbit }}</td>
                            <td class="lap-num">{{ $b->stok }}</td>
                            <td>{{ $b->lokasi_rak ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="lap-desc" style="margin-top:.6rem;margin-bottom:0">{{ count($buku) }} buku ditampilkan.</p>
        @endif
    </div>

    {{-- 2. VIEW v_peminjaman_aktif --}}
    <div class="lap-card">
        <h2>2. Peminjaman Aktif &amp; Denda Berjalan (VIEW <code>v_peminjaman_aktif</code>)</h2>
        <p class="lap-desc">
            VIEW menggabungkan peminjaman, anggota, detail, dan buku; kolom <code>hari_terlambat_berjalan</code>
            dan <code>denda_berjalan</code> dihitung stored function <code>fn_hari_terlambat</code>/<code>fn_hitung_denda</code>.
        </p>
        <table class="lap-table">
            <thead>
                <tr>
                    <th>ID Pinjam</th><th>Kode</th><th>Anggota</th><th>Judul</th><th class="lap-num">Jml</th>
                    <th>Tgl Pinjam</th><th>Jatuh Tempo</th><th class="lap-num">Terlambat (hari)</th><th class="lap-num">Denda Berjalan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($peminjamanAktif as $p)
                    <tr>
                        <td>{{ $p->peminjaman_id }}</td>
                        <td>{{ $p->kode_anggota }}</td>
                        <td>{{ $p->nama_anggota }}</td>
                        <td>{{ $p->judul }}</td>
                        <td class="lap-num">{{ $p->jumlah }}</td>
                        <td>{{ $p->tanggal_pinjam }}</td>
                        <td>{{ $p->tanggal_jatuh_tempo }}</td>
                        <td class="lap-num">
                            @if ($p->hari_terlambat_berjalan > 0)
                                <span class="lap-badge lap-badge-danger">{{ $p->hari_terlambat_berjalan }}</span>
                            @else
                                <span class="lap-badge lap-badge-ok">0</span>
                            @endif
                        </td>
                        <td class="lap-num">Rp{{ number_format((int) $p->denda_berjalan, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="lap-empty">Tidak ada peminjaman aktif.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- 3. LEFT JOIN + GROUP BY + HAVING --}}
    <div class="lap-card">
        <h2>3. Rekap Kategori dengan Stok Minimal 5 (LEFT JOIN + GROUP BY + HAVING)</h2>
        <p class="lap-desc">
            <code>LEFT JOIN</code> mempertahankan kategori tanpa buku (SENI, total stok 0), lalu
            <code>HAVING SUM(b.stok) &gt;= 5</code> menyaring kelompok setelah agregasi: SENI tersaring,
            sedangkan SASTRA (5) lolos tepat di ambang.
        </p>
        <table class="lap-table">
            <thead>
                <tr><th>Kategori</th><th class="lap-num">Jumlah Judul</th><th class="lap-num">Total Stok</th></tr>
            </thead>
            <tbody>
                @forelse ($rekapKategori as $r)
                    <tr>
                        <td>{{ $r->nama_kategori }}</td>
                        <td class="lap-num">{{ $r->jumlah_judul }}</td>
                        <td class="lap-num">{{ $r->total_stok }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="lap-empty">Tidak ada kategori yang memenuhi ambang.</td></tr>
                @endforelse
            </tbody>
        </table>
        <p class="lap-desc" style="margin-top:.6rem;margin-bottom:0">
            Kategori SENI tidak muncul karena total stoknya (0) di bawah ambang HAVING; kategori tersebut tidak dibuang oleh WHERE.
        </p>
    </div>

    {{-- 4. Subquery scalar berkorelasi --}}
    <div class="lap-card">
        <h2>4. Peminjaman per Anggota (subquery scalar berkorelasi)</h2>
        <p class="lap-desc">
            Dua subquery di daftar <code>SELECT</code> menghitung peminjaman tiap anggota; anggota tanpa transaksi tetap tampil dengan nilai 0.
        </p>
        <table class="lap-table">
            <thead>
                <tr><th>Kode</th><th>Nama</th><th class="lap-num">Total Peminjaman</th><th class="lap-num">Sedang Dipinjam</th></tr>
            </thead>
            <tbody>
                @foreach ($perAnggota as $a)
                    <tr>
                        <td>{{ $a->kode_anggota }}</td>
                        <td>{{ $a->nama }}</td>
                        <td class="lap-num">{{ $a->jumlah_peminjaman }}</td>
                        <td class="lap-num">{{ $a->sedang_dipinjam }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- 5. NOT EXISTS --}}
    <div class="lap-card">
        <h2>5. Buku yang Belum Pernah Dipinjam (subquery <code>NOT EXISTS</code>)</h2>
        <table class="lap-table">
            <thead><tr><th>ID</th><th>Judul</th><th>Pengarang</th><th class="lap-num">Stok</th></tr></thead>
            <tbody>
                @forelse ($belumPernahDipinjam as $b)
                    <tr>
                        <td>{{ $b->id }}</td>
                        <td>{{ $b->judul }}</td>
                        <td>{{ $b->pengarang }}</td>
                        <td class="lap-num">{{ $b->stok }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="lap-empty">Semua buku sudah pernah dipinjam.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- 6. LEFT JOIN + IS NULL --}}
    <div class="lap-card">
        <h2>6. Anggota yang Belum Pernah Meminjam (LEFT JOIN + <code>IS NULL</code>)</h2>
        <table class="lap-table">
            <thead><tr><th>Kode</th><th>Nama</th></tr></thead>
            <tbody>
                @forelse ($anggotaBelumPinjam as $a)
                    <tr><td>{{ $a->kode_anggota }}</td><td>{{ $a->nama }}</td></tr>
                @empty
                    <tr><td colspan="2" class="lap-empty">Semua anggota sudah pernah meminjam.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- 7. Subquery scalar di WHERE --}}
    <div class="lap-card">
        <h2>7. Buku dengan Stok di Atas Rata-rata (subquery scalar di <code>WHERE</code>)</h2>
        <p class="lap-desc">Rata-rata stok seluruh buku: <strong>{{ number_format((float) $rataStok, 2, ',', '.') }}</strong> eksemplar.</p>
        <table class="lap-table">
            <thead><tr><th>Judul</th><th class="lap-num">Stok</th></tr></thead>
            <tbody>
                @foreach ($diAtasRata as $b)
                    <tr><td>{{ $b->judul }}</td><td class="lap-num">{{ $b->stok }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
