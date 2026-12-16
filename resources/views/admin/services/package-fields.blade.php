{{-- Kolom form paket (dipakai untuk edit & tambah). Tidak memakai old() agar isian antar-form tidak tertukar. --}}
<div class="grid gap-4 sm:grid-cols-2">
    <x-admin.input name="name" label="Nama paket *" :value="$package->name" :use-old="false" required class="sm:col-span-2" />
    <x-admin.input name="price_from" type="number" min="0" step="50000" label="Harga mulai (Rp)" :value="$package->price_from" :use-old="false" />
    <x-admin.input name="price_to" type="number" min="0" step="50000" label="Harga sampai (Rp)" :value="$package->price_to" :use-old="false" />
    <x-admin.input name="price_unit" label="Satuan" :value="$package->price_unit" :use-old="false" placeholder="mis. per bab, per analisis" />
    <x-admin.input name="duration" label="Estimasi durasi" :value="$package->duration" :use-old="false" placeholder="mis. 1–2 bulan" />
    <x-admin.textarea name="features" label="Isi paket" :value="implode(PHP_EOL, $package->features ?? [])" rows="4" :use-old="false" help="Satu poin per baris." class="sm:col-span-2" />
    <x-admin.input name="sort_order" type="number" min="0" label="Urutan" :value="$package->sort_order ?? 0" :use-old="false" />
    <x-admin.checkbox name="is_featured" label="Tandai “Paling diminati”" :checked="$package->is_featured" :use-old="false" class="self-end pb-2" />
</div>
