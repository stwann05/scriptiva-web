<x-admin.layout title="Portofolio">
    <x-slot:actions>
        <a href="{{ route('admin.portfolio.create') }}" class="btn-primary !py-2 text-xs">+ Item baru</a>
    </x-slot:actions>

    <div class="card !p-0">
        @if ($items->isEmpty())
            <p class="px-6 py-10 text-center text-navy/50">Belum ada portofolio.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-mist-50 text-xs uppercase tracking-wider text-navy/60">
                        <tr><th class="px-5 py-3">#</th><th class="px-5 py-3">Bidang ilmu</th><th class="px-5 py-3">Jenjang</th><th class="px-5 py-3">Analisis</th><th class="px-5 py-3">Tahun</th><th class="px-5 py-3"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-mist/40">
                        @foreach ($items as $item)
                            <tr class="hover:bg-mist-50">
                                <td class="px-5 py-3 text-navy/40">{{ $item->sort_order }}</td>
                                <td class="px-5 py-3 font-semibold">{{ $item->field }}</td>
                                <td class="px-5 py-3">{{ $item->level ?: '—' }}</td>
                                <td class="px-5 py-3">{{ $item->analysis ?: '—' }}</td>
                                <td class="px-5 py-3">{{ $item->year ?: '—' }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right">
                                    <a href="{{ route('admin.portfolio.edit', $item) }}" class="mr-4 text-sm font-semibold text-ocean">Edit</a>
                                    <x-admin.delete-button :action="route('admin.portfolio.destroy', $item)" class="inline" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="mt-6">{{ $items->links() }}</div>
</x-admin.layout>
