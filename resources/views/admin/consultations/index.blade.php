<x-admin.layout title="Konsultasi">
    <x-slot:actions>
@if (auth()->user()->role !== 'telemarketing')
        <a href="{{ route('admin.consultations.export', request()->only('status', 'q')) }}" class="btn-outline !py-2 text-xs">Ekspor CSV</a>
@endif
    </x-slot:actions>

    {{-- Filter status --}}
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.consultations.index', request()->only('q')) }}" @class(['rounded-full px-4 py-1.5 text-sm font-medium', 'bg-royal text-white' => ! request('status'), 'bg-white' => request('status')])>
            Semua ({{ $counts->sum() }})
        </a>
        @foreach ($statuses as $key => $label)
            <a href="{{ route('admin.consultations.index', ['status' => $key] + request()->only('q')) }}" @class(['rounded-full px-4 py-1.5 text-sm font-medium', 'bg-royal text-white' => request('status') === $key, 'bg-white' => request('status') !== $key])>
                {{ $label }} ({{ $counts[$key] ?? 0 }})
            </a>
        @endforeach
    </div>

    <form method="GET" class="mt-4 flex gap-2">
        @if (request('status'))
            <input type="hidden" name="status" value="{{ request('status') }}">
        @endif
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama, email, WhatsApp, topik, kampus…" class="form-input max-w-md">
        <button class="btn-primary !py-2">Cari</button>
    </form>

    <div class="card mt-6 !p-0">
        @if ($consultations->isEmpty())
            <p class="px-6 py-10 text-center text-navy/50">Tidak ada data.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-mist-50 text-xs uppercase tracking-wider text-navy/60">
                        <tr>
                            <th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Nama</th><th class="px-5 py-3">Kontak</th>
                            <th class="px-5 py-3">Jenjang / Layanan</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-mist/40">
                        @foreach ($consultations as $c)
                            <tr class="align-top hover:bg-mist-50">
                                <td class="whitespace-nowrap px-5 py-3 text-navy/60">{{ $c->created_at->format('d/m/Y') }}<br><span class="text-xs">{{ $c->created_at->format('H:i') }}</span></td>
                                <td class="px-5 py-3">
                                    <a href="{{ route('admin.consultations.show', $c) }}" class="font-semibold text-royal hover:underline">{{ $c->name }}</a>
                                    @if ($c->topic)<p class="mt-0.5 max-w-xs truncate text-xs text-navy/50">{{ $c->topic }}</p>@endif
                                </td>
                                <td class="px-5 py-3">
                                    <a href="{{ $c->whatsapp_link }}" target="_blank" class="text-ocean hover:underline">{{ $c->whatsapp }}</a><br>
                                    <span class="text-xs text-navy/60">{{ $c->email }}</span>
                                </td>
                                <td class="px-5 py-3">{{ \App\Models\Consultation::LEVELS[$c->level] ?? $c->level }}<br><span class="text-xs text-navy/60">{{ $c->service?->title ?? '—' }}</span></td>
                                <td class="px-5 py-3"><x-admin.status-badge :status="$c->status" /></td>
                                <td class="px-5 py-3 text-right"><a href="{{ route('admin.consultations.show', $c) }}" class="text-sm font-semibold text-ocean">Detail</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="mt-6">{{ $consultations->links() }}</div>
</x-admin.layout>
