<x-admin.layout title="Artikel">
    <x-slot:actions>
        <a href="{{ route('admin.articles.create') }}" class="btn-primary !py-2 text-xs">+ Artikel baru</a>
    </x-slot:actions>

    <form method="GET" class="flex gap-2">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari judul artikel…" class="form-input max-w-md">
        <button class="btn-primary !py-2">Cari</button>
    </form>

    <div class="card mt-6 !p-0">
        @if ($articles->isEmpty())
            <p class="px-6 py-10 text-center text-navy/50">Belum ada artikel.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-mist-50 text-xs uppercase tracking-wider text-navy/60">
                        <tr><th class="px-5 py-3">Judul</th><th class="px-5 py-3">Kategori</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-mist/40">
                        @foreach ($articles as $article)
                            <tr class="hover:bg-mist-50">
                                <td class="px-5 py-3">
                                    <a href="{{ route('admin.articles.edit', $article) }}" class="font-semibold text-royal hover:underline">{{ $article->title }}</a>
                                    <p class="text-xs text-navy/50">/artikel/{{ $article->slug }} · {{ $article->author?->name ?? 'Tim Scriptiva' }}</p>
                                </td>
                                <td class="px-5 py-3">{{ $article->category_label }}</td>
                                <td class="whitespace-nowrap px-5 py-3">
                                    @if (! $article->published_at)
                                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600">Draf</span>
                                    @elseif ($article->published_at->isFuture())
                                        <span class="rounded-full bg-sun/25 px-2.5 py-0.5 text-xs font-semibold">Terjadwal {{ $article->published_at->format('d/m/Y') }}</span>
                                    @else
                                        <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-semibold text-green-800">Terbit {{ $article->published_at->format('d/m/Y') }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right">
                                    @if ($article->published_at && ! $article->published_at->isFuture())
                                        <a href="{{ route('articles.show', $article) }}" target="_blank" class="mr-3 text-sm text-ocean">Lihat</a>
                                    @endif
                                    <a href="{{ route('admin.articles.edit', $article) }}" class="text-sm font-semibold text-ocean">Edit</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="mt-6">{{ $articles->links() }}</div>
</x-admin.layout>
