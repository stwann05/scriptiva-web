<x-admin.layout :title="'Edit layanan: '.$service->title">
    <x-slot:actions>
        <a href="{{ route('services.show', $service) }}" target="_blank" class="mr-2 text-sm text-ocean">Lihat halaman ↗</a>
        <a href="{{ route('admin.services.index') }}" class="text-sm font-semibold text-ocean">← Semua layanan</a>
    </x-slot:actions>

    {{-- Data layanan --}}
    <form method="POST" action="{{ route('admin.services.update', $service) }}" class="grid gap-6 lg:grid-cols-3">
        @csrf
        @method('PUT')

        <div class="card space-y-5 lg:col-span-2">
            <x-admin.input name="title" label="Nama layanan *" :value="$service->title" required />
            <x-admin.textarea name="excerpt" label="Ringkasan *" :value="$service->excerpt" rows="2" help="Tampil di kartu layanan dan header halaman." required />
            <x-admin.textarea name="features" label="Cakupan pendampingan" :value="implode(PHP_EOL, $service->features ?? [])" rows="6" help="Satu poin per baris." />
            <x-admin.textarea name="body" label="Isi halaman (HTML)" :value="$service->body" rows="10" class="font-mono" help="Gunakan <p>, <h2>, <ul><li>, <strong>." />
        </div>

        <div class="space-y-6">
            <div class="card space-y-4">
                <x-admin.checkbox name="is_active" label="Tampilkan di website" :checked="$service->is_active" />
                <x-admin.select name="icon" label="Ikon" :options="array_combine($icons, $icons)" :value="$service->icon" />
                <x-admin.input name="sort_order" type="number" min="0" label="Urutan" :value="$service->sort_order" />
                <p class="text-xs text-navy/50">Alamat <code>/layanan/{{ $service->slug }}</code> tidak bisa diubah karena dipakai kalkulator estimasi.</p>
                <button class="btn-primary w-full">Simpan layanan</button>
            </div>
            <div class="card space-y-4">
                <h2 class="text-base">SEO</h2>
                <x-admin.input name="meta_title" label="Meta title" :value="$service->meta_title" />
                <x-admin.textarea name="meta_description" label="Meta description" :value="$service->meta_description" rows="3" />
            </div>
        </div>
    </form>

    {{-- Paket & harga --}}
    <h2 class="mt-12 text-xl">Paket &amp; harga</h2>
    <p class="mt-1 text-sm text-navy/60">Harga diisi angka tanpa titik, mis. <code>1500000</code>. Kosongkan "harga sampai" jika hanya satu harga.</p>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        @foreach ($service->packages as $package)
            <form method="POST" action="{{ route('admin.packages.update', $package) }}" class="card space-y-4">
                @csrf
                @method('PUT')
                <div class="flex items-center justify-between">
                    <h3 class="text-base">{{ $package->name }}</h3>
                    <span class="text-sm font-semibold text-royal">{{ $package->price_label }}</span>
                </div>
                @include('admin.services.package-fields', ['package' => $package])
                <div class="flex items-center justify-between">
                    <button class="btn-primary !py-2">Simpan paket</button>
                </div>
            </form>
        @endforeach

        <form method="POST" action="{{ route('admin.packages.store', $service) }}" class="card space-y-4 border-dashed !border-royal/40">
            @csrf
            <h3 class="text-base">+ Tambah paket baru</h3>
            @include('admin.services.package-fields', ['package' => new \App\Models\Package])
            <button class="btn-accent !py-2">Tambah paket</button>
        </form>
    </div>

    {{-- Tombol hapus paket (di luar form edit agar tidak bertumpuk) --}}
    @if ($service->packages->isNotEmpty())
        <div class="card mt-6">
            <p class="text-sm font-semibold">Hapus paket</p>
            <div class="mt-3 flex flex-wrap gap-x-6 gap-y-2">
                @foreach ($service->packages as $package)
                    <x-admin.delete-button :action="route('admin.packages.destroy', $package)" :label="'Hapus “'.$package->name.'”'" :confirm="'Hapus paket '.$package->name.'?'" />
                @endforeach
            </div>
        </div>
    @endif
</x-admin.layout>
