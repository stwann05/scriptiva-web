<x-admin.layout title="Dashboard">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            @if (isset($stat['route']))
                <a href="{{ $stat['route'] }}" @class(['card !p-5 transition hover:border-sky', '!bg-navy text-white' => $stat['accent'] ?? false])>
                    <p @class(['text-sm', 'text-mist' => $stat['accent'] ?? false, 'text-navy/60' => ! ($stat['accent'] ?? false)])>{{ $stat['label'] }}</p>
                    <p class="mt-2 font-heading text-3xl font-extrabold">{{ number_format($stat['value'], 0, ',', '.') }}</p>
                </a>
            @else
                <div class="card !p-5">
                    <p class="text-sm text-navy/60">{{ $stat['label'] }}</p>
                    <p class="mt-2 font-heading text-3xl font-extrabold">{{ number_format($stat['value'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-navy/60">{{ $stat['description'] }}</p>
                </div>
            @endif
        @endforeach
    </div>

    @if ($canSeeClients)
    <div class="card mt-8 !p-0">
        <div class="flex items-center justify-between border-b border-mist/50 px-6 py-4">
            <h2 class="text-lg">Konsultasi terbaru</h2>
            <a href="{{ route('admin.consultations.index') }}" class="text-sm font-semibold text-ocean hover:text-royal">Lihat semua →</a>
        </div>
        @if ($latest->isEmpty())
            <p class="px-6 py-10 text-center text-navy/50">Belum ada konsultasi masuk.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-mist-50 text-xs uppercase tracking-wider text-navy/60">
                        <tr><th class="px-6 py-3">Tanggal</th><th class="px-6 py-3">Nama</th><th class="px-6 py-3">Layanan</th><th class="px-6 py-3">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-mist/40">
                        @foreach ($latest as $c)
                            <tr class="hover:bg-mist-50">
                                <td class="whitespace-nowrap px-6 py-3 text-navy/60">{{ $c->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-6 py-3"><a href="{{ route('admin.consultations.show', $c) }}" class="font-semibold text-royal hover:underline">{{ $c->name }}</a></td>
                                <td class="px-6 py-3">{{ $c->service?->title ?? '—' }}</td>
                                <td class="px-6 py-3"><x-admin.status-badge :status="$c->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    @endif
    @if (!$stats && !$canSeeClients)<div class="card">Selamat datang. Hubungi Super Admin untuk mendapatkan izin modul.</div>@endif
</x-admin.layout>
