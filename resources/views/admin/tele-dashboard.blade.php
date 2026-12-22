<x-admin.layout title="Dashboard">
    <section class="card mb-5">
        <p class="text-sm text-ocean">Telemarketing</p>
        <h1 class="mb-2 text-2xl font-bold">Ringkasan konsultasi</h1>
        <p>Selamat datang, {{ auth()->user()->name }}. Pilih ringkasan untuk membuka daftar konsultasi.</p>
    </section>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <a class="card" href="{{ route('admin.consultations.index') }}">Total konsultasi<strong class="mt-3 block text-3xl">{{ number_format($total,0,',','.') }}</strong></a>
        <a class="card !bg-navy text-white" href="{{ route('admin.consultations.index',['status'=>'baru']) }}">Berstatus baru<strong class="mt-3 block text-3xl">{{ number_format($fresh,0,',','.') }}</strong></a>
        <a class="card" href="{{ route('admin.consultations.index', ['status' => 'berjalan']) }}">Klien aktif<strong class="mt-3 block text-3xl">{{ number_format($active,0,',','.') }}</strong></a>
        <div class="card">Masuk hari ini (WIB)<strong class="mt-3 block text-3xl">{{ number_format($today,0,',','.') }}</strong></div>
    </div>
    <a class="btn-primary mt-6" href="{{ route('admin.consultations.index') }}">Buka konsultasi</a>
</x-admin.layout>