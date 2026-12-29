<x-admin.layout :title="$archived ? 'Arsip konsultasi' : 'Konsultasi'">
    <x-slot:actions>
        @if ($archived)
            <a href="{{ route('admin.consultations.index') }}" class="btn-outline !py-2 text-xs">Daftar konsultasi</a>
        @else
            @if (\App\Http\Middleware\AdminAccess::allows(auth()->user()->role, 'admin.consultations.restore'))
                <a href="{{ route('admin.consultations.index', ['archived' => 1]) }}" class="btn-outline !py-2 text-xs">Arsip</a>
            @endif
        @if (\App\Http\Middleware\AdminAccess::allows(auth()->user()->role,'admin.consultations.create'))<a href="{{ route('admin.consultations.create') }}" class="btn-primary !py-2 text-xs">Tambah / impor klien</a>@endif
@if (\App\Http\Middleware\AdminAccess::allows(auth()->user()->role, 'admin.consultations.export'))
        <a href="{{ route('admin.consultations.export', request()->only('status', 'q')) }}" class="btn-outline !py-2 text-xs">Ekspor CSV</a>
@endif
        @endif
    </x-slot:actions>

    {{-- Filter status --}}
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.consultations.index', request()->only('q', 'archived')) }}" @class(['rounded-full px-4 py-1.5 text-sm font-medium', 'bg-royal text-white' => ! request('status'), 'bg-white' => request('status')])>
            Semua ({{ $counts->sum() }})
        </a>
        @foreach ($statuses as $key => $label)
            <a href="{{ route('admin.consultations.index', ['status' => $key] + request()->only('q', 'archived')) }}" @class(['rounded-full px-4 py-1.5 text-sm font-medium', 'bg-royal text-white' => request('status') === $key, 'bg-white' => request('status') !== $key])>
                {{ $label }} ({{ $counts[$key] ?? 0 }})
            </a>
        @endforeach
    </div>

    <form method="GET" class="mt-4 flex gap-2">
        @if ($archived)<input type="hidden" name="archived" value="1">@endif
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
                            <th class="px-5 py-3">Jenjang / Layanan</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-mist/40">
                        @foreach ($consultations as $c)
                            <tr class="align-top hover:bg-mist-50">
                                <td class="whitespace-nowrap px-5 py-3 text-navy/60">{{ $c->created_at->format('d/m/Y') }}<br><span class="text-xs">{{ $c->created_at->format('H:i') }}</span></td>
                                <td class="px-5 py-3">
                                    @if ($archived)
                                        <p class="font-semibold">{{ $c->name }}</p>
                                        <p class="text-xs text-navy/60">Diarsipkan {{ $c->deleted_at->format('d/m/Y H:i') }}</p>
                                    @else
                                        <a href="{{ route('admin.consultations.show', $c) }}" class="font-semibold text-royal hover:underline">{{ $c->name }}</a>
                                    @endif
                                    @if ($c->source === 'whatsapp')<p class="text-xs text-ocean">WhatsApp</p>@endif
                                    @if ($c->topic)<p class="mt-0.5 max-w-xs truncate text-xs text-navy/50">{{ $c->topic }}</p>@endif
                                </td>
                                <td class="px-5 py-3">
                                    <a href="{{ $c->whatsapp_link }}" target="_blank" class="text-ocean hover:underline">{{ $c->whatsapp }}</a><br>
                                    <span class="text-xs text-navy/60">{{ $c->email ?: '—' }}</span>
                                </td>
                                <td class="px-5 py-3">{{ \App\Models\Consultation::LEVELS[$c->level] ?? $c->level ?? '—' }}<br><span class="text-xs text-navy/60">{{ $c->service?->title ?? '—' }}</span></td>
                                <td class="px-5 py-3"><x-admin.status-badge :status="$c->status" /></td>
                                <td class="px-5 py-3 text-right">
                                    <div class="flex flex-wrap items-start justify-end gap-2">
                                        @if ($archived)
                                            <form method="POST" action="{{ route('admin.consultations.restore', $c->id) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button class="btn-outline !py-1.5 text-xs">Pulihkan</button>
                                            </form>
                                        @else
                                        @if ($c->status === 'berjalan' && $c->attachments->isNotEmpty() && \App\Http\Middleware\AdminAccess::allows(auth()->user()->role, 'admin.consultations.attachments.download'))
                                            @if ($c->attachments->count() === 1)
                                                <a href="{{ route('admin.consultations.attachments.download', [$c, $c->attachments->first()]) }}" class="btn-outline !px-3 !py-1.5 text-xs">Unduh file</a>
                                            @else
                                                <details class="max-w-56 text-left">
                                                    <summary class="btn-outline !px-3 !py-1.5 text-xs cursor-pointer">Unduh file ({{ $c->attachments->count() }})</summary>
                                                    <div class="mt-2 space-y-1 rounded-xl border border-mist/60 bg-white p-2">
                                                        @foreach ($c->attachments as $attachment)
                                                            <a href="{{ route('admin.consultations.attachments.download', [$c, $attachment]) }}" class="block break-all rounded-md px-2 py-1.5 text-xs font-semibold text-ocean hover:bg-mist-50">{{ $attachment->original_name }}</a>
                                                        @endforeach
                                                    </div>
                                                </details>
                                            @endif
                                        @endif
                                        <a href="{{ route('admin.consultations.show', $c) }}" class="py-1.5 text-sm font-semibold text-ocean">Detail</a>
                                        @endif
                                    </div>
                                    @if (!$archived && $c->status === 'berjalan' && $c->attachments->isEmpty())
                                        <p class="mt-1 text-xs text-navy/50">Belum ada file</p>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="mt-6">{{ $consultations->links() }}</div>
</x-admin.layout>
