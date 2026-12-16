@php($editing = $item->exists)

<x-admin.layout :title="$editing ? 'Edit portofolio' : 'Portofolio baru'">
    <x-slot:actions>
        <a href="{{ route('admin.portfolio.index') }}" class="text-sm font-semibold text-ocean">← Semua portofolio</a>
    </x-slot:actions>

    <form method="POST" action="{{ $editing ? route('admin.portfolio.update', $item) : route('admin.portfolio.store') }}" class="card max-w-2xl space-y-5">
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-admin.input name="field" label="Bidang ilmu *" :value="$item->field" placeholder="Manajemen SDM" required />
        <div class="grid gap-4 sm:grid-cols-3">
            <x-admin.input name="level" label="Jenjang" :value="$item->level" placeholder="S1 / S2 / S3 / Jurnal" />
            <x-admin.input name="year" type="number" label="Tahun" :value="$item->year" />
            <x-admin.input name="sort_order" type="number" min="0" label="Urutan" :value="$item->sort_order ?? 0" />
        </div>
        <x-admin.input name="analysis" label="Jenis analisis" :value="$item->analysis" placeholder="SEM-PLS" />
        <x-admin.textarea name="summary" label="Ringkasan singkat" :value="$item->summary" rows="3" help="Opsional. Jangan cantumkan identitas klien." />

        <button class="btn-primary">{{ $editing ? 'Simpan perubahan' : 'Simpan item' }}</button>
    </form>
</x-admin.layout>
