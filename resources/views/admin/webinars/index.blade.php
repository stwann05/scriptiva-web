<x-admin.layout title="Webinar & Research Class">
    <x-slot:actions>@if (\App\Http\Middleware\AdminAccess::allows(auth()->user()->role,'admin.webinars.create'))<a class="btn-primary" href="{{ route('admin.webinars.create') }}">Tambah kelas</a>@endif</x-slot:actions>
    <div class="grid gap-4 lg:grid-cols-2">
        @forelse ($webinars as $w)
            <article class="card space-y-3">
                <div class="flex justify-between gap-3"><h2 class="text-lg font-semibold">{{ $w->title }}</h2><span class="text-sm">{{ $w->is_published ? 'Terbit' : 'Draf' }}</span></div>
                <p class="text-sm text-navy/60">@if (\App\Http\Middleware\AdminAccess::allows(auth()->user()->role,'admin.webinars.orders.index')){{ $w->orders_count }} pesanan · @endif{{ $w->isOpen() ? 'Pendaftaran dibuka' : 'Pendaftaran ditutup' }}</p>
                <div class="flex flex-wrap gap-2">@if (\App\Http\Middleware\AdminAccess::allows(auth()->user()->role,'admin.webinars.show'))<a class="btn-outline" href="{{ route('admin.webinars.show',$w) }}">Kelola kelas</a>@endif@if (\App\Http\Middleware\AdminAccess::allows(auth()->user()->role,'admin.webinars.orders.index'))<a class="btn-outline" href="{{ route('admin.webinars.orders.index',$w) }}">Peserta</a>@endif</div>
            </article>
        @empty <div class="card">Belum ada kelas.</div> @endforelse
    </div>
    {{ $webinars->links() }}
</x-admin.layout>
