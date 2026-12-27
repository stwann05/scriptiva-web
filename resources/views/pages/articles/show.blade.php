@php
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $article->title,
        'description' => $article->meta_description ?? $article->excerpt,
        'datePublished' => $article->published_at->toAtomString(),
        'dateModified' => $article->updated_at->toAtomString(),
        'author' => ['@type' => $article->author ? 'Person' : 'Organization', 'name' => $article->author?->name ?? config('scriptiva.company.name')],
        'publisher' => ['@type' => 'Organization', 'name' => config('scriptiva.company.name'), 'logo' => ['@type' => 'ImageObject', 'url' => asset('favicon.svg')]],
        'mainEntityOfPage' => route('articles.show', $article),
        'image' => $article->cover_image ? asset('storage/'.$article->cover_image) : null,
    ];
@endphp

<x-layout :title="$article->meta_title ?? $article->title"
          :description="$article->meta_description ?? $article->excerpt"
          :image="$article->cover_image ? asset('storage/'.$article->cover_image) : null"
          type="article" :schema="array_filter($schema)">
    @push('head')
        <meta property="article:published_time" content="{{ $article->published_at->toAtomString() }}">
        <meta property="article:modified_time" content="{{ $article->updated_at->toAtomString() }}">
        <meta property="article:section" content="{{ $article->category_label }}">
    @endpush

    <x-page-header :title="$article->title" :eyebrow="$article->category_label"
        :breadcrumbs="[['label' => 'Artikel', 'url' => route('articles.index')]]">
        <p class="mt-5 text-sm text-mist">
            {{ $article->author?->name ?? 'Tim Scriptiva' }} ·
            <time datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->translatedFormat('d F Y') }}</time> ·
            {{ $article->reading_minutes }} menit baca
        </p>
    </x-page-header>

    <article class="py-16">
        <div class="container-page max-w-3xl">
            @if ($article->cover_image)
                <img src="{{ asset('storage/'.$article->cover_image) }}" alt="{{ $article->title }}" class="mb-10 w-full rounded-[var(--radius-card)]">
            @endif
            <div class="prose-scriptiva">{!! \App\Support\SafeContent::html($article->body) !!}</div>

            <div class="mt-14 card !bg-mist-50 flex flex-col items-start gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-heading text-lg font-semibold">Butuh bantuan menerapkan ini di penelitian Anda?</p>
                    <p class="text-navy/70">Konsultasi awal gratis bersama konsultan kami.</p>
                </div>
                <a href="{{ route('contact') }}#formulir" class="btn-primary shrink-0">Konsultasi</a>
            </div>
        </div>
    </article>

    @if ($related->isNotEmpty())
        <section class="bg-mist-50 py-16">
            <div class="container-page">
                <h2 class="text-2xl">Artikel terkait</h2>
                <div class="mt-8 grid gap-6 md:grid-cols-3">
                    @foreach ($related as $item)
                        <x-article-card :article="$item" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layout>
