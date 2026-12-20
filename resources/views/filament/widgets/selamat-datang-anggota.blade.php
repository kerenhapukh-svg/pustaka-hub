<x-filament-widgets::widget>
    <div style="position: relative; overflow: hidden; border-radius: 1rem; min-height: 340px; background: linear-gradient(135deg, #2563eb, #1e3a8a);">

        <div style="position: absolute; inset: 0; background-image: url('{{ asset('images/rak-buku.jpg') }}'); background-size: cover; background-position: center;"></div>

        <div style="position: absolute; inset: 0; background: linear-gradient(90deg, rgba(0, 85, 255, 0.88) 0%, rgb(101, 153, 255) 100%);"></div>

        <div style="position: relative; padding: 3rem 2.5rem; color: #ffffff; max-width: 38rem;">
            <p style="margin: 0 0 0.5rem; font-size: 1rem; opacity: 0.85;">
                Halo, {{ auth()->user()->name }}
            </p>

            <h2 style="margin: 0 0 0.75rem; font-size: 2rem; font-weight: 700; line-height: 1.2;">
                Selamat Datang di Pustaka Hub
            </h2>

            <p style="margin: 0 0 1.75rem; font-size: 1.125rem; line-height: 1.6;">
                Silakan cari buku yang ingin Anda pinjam. Lokasi rak setiap buku tersedia di daftar buku.
            </p>

            <a href="{{ \App\Filament\Resources\Bukus\BukuResource::getUrl('index') }}"
                style="display: inline-block; padding: 0.75rem 1.5rem; background: #ffffff; color: #0044ff; font-weight: 600; border-radius: 0.5rem; text-decoration: none;">
                Cari Buku
            </a>
        </div>
    </div>
</x-filament-widgets::widget>