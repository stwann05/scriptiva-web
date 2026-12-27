@props(['title', 'eyebrow' => null, 'lead' => null, 'breadcrumbs' => []])

{{-- Header halaman dalam + breadcrumb (dengan JSON-LD BreadcrumbList) --}}
@php
    $crumbs = array_merge([['label' => 'Beranda', 'url' => route('home')]], $breadcrumbs, [['label' => $title, 'url' => url()->current()]]);
    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => [
            '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c['label'], 'item' => $c['url'],
        ])->all(),
    ];
@endphp

@push('head')
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

<section class="relative overflow-hidden bg-navy text-white">
    <div class="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-royal/40 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-32 left-10 size-72 rounded-full bg-sky/20 blur-3xl"></div>

    <div class="container-page relative py-14 sm:py-20">
        <nav aria-label="Breadcrumb" class="mb-6 text-sm text-mist">
            <ol class="flex flex-wrap items-center gap-2">
                @foreach ($crumbs as $crumb)
                    <li class="flex items-center gap-2">
                        @if (! $loop->last)
                            <a href="{{ $crumb['url'] }}" class="hover:text-white">{{ $crumb['label'] }}</a>
                            <span aria-hidden="true">/</span>
                        @else
                            <span aria-current="page" class="text-white/90">{{ $crumb['label'] }}</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>

        @if ($eyebrow)
            <p class="eyebrow !text-sky">{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-2 max-w-3xl text-3xl text-white sm:text-5xl">{{ $title }}</h1>
        @if ($lead)
            <p class="mt-5 max-w-2xl text-lg text-mist">{{ $lead }}</p>
        @endif
        {{ $slot }}
    </div>
</section>
