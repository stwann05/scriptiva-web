<x-admin.layout title="Webinar & Research Class">
    <x-slot:actions><a class="btn-primary" href="{{ route('admin.webinars.create') }}">Tambah kelas</a></x-slot:actions>
    <div class="grid gap-4 lg:grid-cols-2">
        @forelse ($webinars as $w)
            <article class="card space-y-3">
                <div class="flex justify-between gap-3"><h2 class="text-lg font-semibold">{{ $w->title }}</h2><span class="text-sm">{{ $w->is_published ? 'Terbit' : 'Draf' }}</span></div>
                <p class="text-sm text-navy/60">{{ $w->orders_count }} pesanan · {{ $w->isOpen() ? 'Pendaftaran dibuka' : 'Pendaftaran ditutup' }}</p>
                <div class="flex flex-wrap gap-2"><a class="btn-outline" href="{{ route('admin.webinars.show',$w) }}">Kelola kelas</a><a class="btn-outline" href="{{ route('admin.webinars.orders.index',$w) }}">Peserta</a></div>
            </article>
        @empty <div class="card">Belum ada kelas.</div> @endforelse
    </div>
    {{ $webinars->links() }}
</x-admin.layout>
