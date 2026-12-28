<x-admin.layout title="Tambah kelas">
    <x-slot:actions><a class="btn-outline" href="{{ route('admin.webinars.index') }}">Kembali</a></x-slot:actions>
    <form method="POST" action="{{ route('admin.webinars.store') }}" class="card max-w-3xl space-y-4">
        @csrf
        <x-admin.input name="title" label="Nama kelas" required maxlength="200" />
        <x-admin.input name="slug" label="Slug URL (huruf, angka, tanda hubung)" required maxlength="100" />
        <x-admin.textarea name="description" label="Deskripsi" maxlength="5000" />
        <button class="btn-primary">Simpan draf</button>
    </form>
</x-admin.layout>
