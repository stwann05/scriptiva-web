<x-layout :title="$activeCategory && isset($categories[$activeCategory]) ? 'Artikel '.$categories[$activeCategory] : 'Artikel'"
          description="Artikel edukasi Scriptiva: metodologi penelitian, uji statistik, tips menulis skripsi/tesis, dan panduan perangkat lunak analisis data."
          :canonical="$articles->currentPage() > 1 ? $articles->url($articles->currentPage()) : url()->current().($activeCategory ? '?kategori='.$activeCategory : '')">
    @if ($articles->previousPageUrl())
        @push('head')<link rel="prev" href="{{ $articles->previousPageUrl() }}">@endpush
    @endif
    @if ($articles->nextPageUrl())
        @push('head')<link rel="next" href="{{ $articles->nextPageUrl() }}">@endpush
    @endif

    <x-page-header title="Artikel" eyebrow="Blog edukasi" lead="Belajar metodologi, statistik, dan kepenulisan akademik bersama tim Scriptiva." />

    <section class="py-16">
        <div class="container-page">
            <nav class="flex flex-wrap gap-2" aria-label="Kategori artikel">
                <a href="{{ route('articles.index') }}" @class(['rounded-full px-4 py-2 text-sm font-medium', 'bg-royal text-white' => ! $activeCategory, 'bg-mist-50' => $activeCategory])>Semua</a>
                @foreach ($categories as $slug => $label)
                    <a href="{{ route('articles.index', ['kategori' => $slug]) }}" @class(['rounded-full px-4 py-2 text-sm font-medium', 'bg-royal text-white' => $activeCategory === $slug, 'bg-mist-50' => $activeCategory !== $slug])>{{ $label }}</a>
                @endforeach
            </nav>

            @if ($articles->isEmpty())
                <p class="mt-12 text-center text-navy/60">Belum ada artikel pada kategori ini.</p>
            @else
                <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($articles as $article)
                        <x-article-card :article="$article" />
                    @endforeach
                </div>
                <div class="mt-12">{{ $articles->links() }}</div>
            @endif
        </div>
    </section>
</x-layout>
