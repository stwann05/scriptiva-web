<x-admin.layout title="Layanan & Harga">
    <p class="max-w-2xl text-sm text-navy/60">Empat layanan utama mengikuti struktur website. Klik <b>Edit</b> untuk mengubah isi halaman layanan sekaligus paket &amp; harganya.</p>

    <div class="mt-6 grid gap-4 md:grid-cols-2">
        @foreach ($services as $service)
            <div class="card flex flex-col">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="flex size-11 items-center justify-center rounded-xl bg-mist-100 text-royal"><x-icon :name="$service->icon ?? 'document'" /></span>
                        <div>
                            <h2 class="text-base">{{ $service->title }}</h2>
                            <p class="text-xs text-navy/50">/layanan/{{ $service->slug }}</p>
                        </div>
                    </div>
                    @if ($service->is_active)
                        <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-semibold text-green-800">Aktif</span>
                    @else
                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-500">Disembunyikan</span>
                    @endif
                </div>
                <p class="mt-3 flex-1 text-sm text-navy/70">{{ $service->excerpt }}</p>
                <div class="mt-4 flex items-center justify-between text-sm">
                    <span class="text-navy/60">{{ $service->packages_count }} paket</span>
                    <a href="{{ route('admin.services.edit', $service) }}" class="font-semibold text-ocean">Edit →</a>
                </div>
            </div>
        @endforeach
    </div>

    <p class="mt-6 text-xs text-navy/50">Tampil/sembunyi harga di website diatur lewat <code>SCRIPTIVA_SHOW_PRICES</code> di file .env. Tarif kalkulator estimasi diatur di <code>config/scriptiva.php</code>.</p>
</x-admin.layout>
