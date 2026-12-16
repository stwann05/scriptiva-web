@props(['article'])

<article class="group card flex h-full flex-col !p-0 overflow-hidden">
    <a href="{{ route('articles.show', $article) }}" class="block aspect-[16/9] bg-gradient-to-br from-mist-100 to-mist/60">
        @if ($article->cover_image)
            <img src="{{ asset('storage/'.$article->cover_image) }}" alt="{{ $article->title }}" loading="lazy" class="size-full object-cover">
        @else
            <span class="flex size-full items-center justify-center text-royal/40"><x-icon name="document" class="size-12" /></span>
        @endif
    </a>
    <div class="flex flex-1 flex-col p-6">
        <p class="eyebrow">{{ $article->category_label }}</p>
        <h3 class="mt-2 text-lg leading-snug">
            <a href="{{ route('articles.show', $article) }}" class="group-hover:text-royal">{{ $article->title }}</a>
        </h3>
        <p class="mt-3 flex-1 text-navy/70">{{ $article->excerpt }}</p>
        <p class="mt-5 text-sm text-navy/50">
            <time datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->translatedFormat('d F Y') }}</time>
            · {{ $article->reading_minutes }} menit baca
        </p>
    </div>
</article>
