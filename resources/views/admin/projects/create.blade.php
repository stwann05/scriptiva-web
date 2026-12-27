<x-admin.layout title="Buat proyek">
    <x-slot:actions><a href="{{ route('admin.projects.index') }}" class="btn-outline">Kembali</a></x-slot:actions>
    <form method="POST" action="{{ route('admin.projects.store') }}" class="card space-y-4 max-w-3xl">
        @csrf
        <x-admin.select name="consultation_id" label="Klien Sepakat / Berjalan" :options="$consultations->pluck('name','id')->all()" placeholder="Pilih klien" required />
        <x-admin.input name="title" label="Judul proyek" required maxlength="200" />
        <x-admin.textarea name="description" label="Ruang lingkup" maxlength="4000" />
        <x-admin.select name="owner_id" label="Penanggung jawab operasional" :options="$staff->pluck('name','id')->all()" placeholder="Pilih petugas" required />
        <x-admin.input name="due_date" type="date" label="Deadline" />
        <button class="btn-primary">Buat proyek</button>
        @if ($consultations->isEmpty())<p class="text-sm text-navy/60">Belum ada klien Sepakat atau Berjalan yang belum memiliki proyek. Buka menu Konsultasi untuk meninjau status.</p>@endif
    </form>
</x-admin.layout>
