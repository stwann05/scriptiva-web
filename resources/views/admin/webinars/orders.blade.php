<x-admin.layout :title="'Peserta: '.$webinar->title">
    <x-slot:actions><a class="btn-outline" href="{{ route('admin.webinars.index') }}">Kembali</a>@if (\App\Http\Middleware\AdminAccess::allows(auth()->user()->role,'admin.webinars.orders.export'))<a class="btn-primary" href="{{ route('admin.webinars.orders.export',$webinar) }}">Ekspor CSV</a>@endif</x-slot:actions>
    <form method="GET" class="card flex flex-wrap items-end gap-3 mb-4">
        <x-admin.input name="q" label="Cari nama, email, Order ID" :value="request('q')" />
        <x-admin.select name="status" label="Status" :options="\App\Models\WebinarOrder::STATUSES" :value="request('status')" placeholder="Semua status" />
        <button class="btn-outline">Filter</button>
    </form>
    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm"><thead><tr><th class="p-3">Order / Peserta</th><th class="p-3">WhatsApp</th><th class="p-3">Total</th><th class="p-3">Status</th><th class="p-3">Aksi</th></tr></thead><tbody class="divide-y divide-mist/40">
            @forelse ($orders as $o)<tr><td class="p-3 font-medium">{{ $o->name }}<p class="font-normal text-xs text-navy/60">{{ $o->code }} · {{ $o->email }}</p></td><td class="p-3">{{ $o->whatsapp }}</td><td class="p-3">Rp{{ number_format($o->total_amount,0,',','.') }}</td><td class="p-3">{{ \App\Models\WebinarOrder::STATUSES[$o->status] }}</td><td class="p-3"><a class="text-royal underline" href="{{ route('admin.webinars.orders.show',[$webinar,$o]) }}">Detail</a></td></tr>
            @empty <tr><td class="p-4" colspan="5">Tidak ada pesanan.</td></tr>@endforelse
        </tbody></table>
    </div>
    {{ $orders->links() }}
</x-admin.layout>
