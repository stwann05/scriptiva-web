@php($editing = $testimonial->exists)

<x-admin.layout :title="$editing ? 'Edit testimoni' : 'Testimoni baru'">
    <x-slot:actions>
        <a href="{{ route('admin.testimonials.index') }}" class="text-sm font-semibold text-ocean">← Semua testimoni</a>
    </x-slot:actions>

    <form method="POST" action="{{ $editing ? route('admin.testimonials.update', $testimonial) : route('admin.testimonials.store') }}" class="card max-w-2xl space-y-5">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <x-admin.input name="name" label="Nama / inisial *" :value="$testimonial->name" help="Boleh inisial, mis. R. A." required />
            <x-admin.input name="role" label="Peran" :value="$testimonial->role" placeholder="Mahasiswa S2 Manajemen" />
            <x-admin.input name="institution" label="Institusi" :value="$testimonial->institution" placeholder="PTN di Yogyakarta" />
            <x-admin.select name="rating" label="Rating" :options="[5 => '★★★★★ (5)', 4 => '★★★★ (4)', 3 => '★★★ (3)', 2 => '★★ (2)', 1 => '★ (1)']" :value="$testimonial->rating" />
        </div>
        <x-admin.textarea name="quote" label="Isi testimoni *" :value="$testimonial->quote" rows="4" required />
        <x-admin.checkbox name="has_consent" label="Klien sudah memberi izin testimoni ditampilkan" :checked="$testimonial->has_consent" help="Tanpa centang ini testimoni tidak tampil di website." />
        <x-admin.checkbox name="is_featured" label="Unggulan (tampil di Beranda)" :checked="$testimonial->is_featured" />
        <x-admin.input name="sort_order" type="number" min="0" label="Urutan" :value="$testimonial->sort_order ?? 0" class="max-w-40" />

        <button class="btn-primary">{{ $editing ? 'Simpan perubahan' : 'Simpan testimoni' }}</button>
    </form>
</x-admin.layout>
