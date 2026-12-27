@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'type' => 'website',
    'canonical' => null,
    'noindex' => false,
    'schema' => null, // array JSON-LD tambahan untuk halaman ini
])

@php
    $company = config('scriptiva.company');
    $siteName = $company['short_name'];
    $fullTitle = $title ? "{$title} | {$siteName}" : "{$siteName} Pendampingan Skripsi, Tesis, Disertasi & Statistik di Yogyakarta";
    $description = $description ?: $company['tagline'];
    $canonical = $canonical ?: url()->current();
    $image = $image ?: asset('images/og-default.png');

    $organization = [
        '@context' => 'https://schema.org',
        '@type' => 'EducationalOrganization',
        'name' => $company['name'],
        'url' => url('/'),
        'logo' => asset('favicon.svg'),
        'email' => $company['email'],
        'telephone' => $company['phone'],
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $company['address'],
            'addressLocality' => $company['city'],
            'addressCountry' => 'ID',
        ],
        'sameAs' => array_values($company['social']),
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- SEO dasar --}}
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($description), 160) }}">
    <link rel="canonical" href="{{ $canonical }}">
    @if ($noindex || ! app()->isProduction())
        <meta name="robots" content="noindex, nofollow">
    @else
        <meta name="robots" content="index, follow, max-image-preview:large">
    @endif

    {{-- Open Graph & Twitter --}}
    <meta property="og:site_name" content="{{ $company['name'] }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="{{ $type }}">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($description), 200) }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $image }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $fullTitle }}">
    <meta name="twitter:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($description), 200) }}">
    <meta name="twitter:image" content="{{ $image }}">

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <meta name="theme-color" content="#233657">

    {{-- Data terstruktur (JSON-LD) --}}
    <script type="application/ld+json">{!! json_encode($organization, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @if ($schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('head')
</head>
<body class="flex min-h-screen flex-col">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Lewati ke konten</a>

    @include('partials.header')

    <main id="konten" class="flex-1">
        {{ $slot }}
    </main>

    @include('partials.footer')

    {{-- Tombol WhatsApp melayang --}}
    @if (config('scriptiva.company.whatsapp'))
        <a href="{{ whatsapp_url('Halo Scriptiva, saya ingin konsultasi.') }}" target="_blank" rel="noopener"
           class="fixed right-5 bottom-5 z-40 flex size-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-lg transition hover:scale-105"
           aria-label="Chat WhatsApp">
            <x-icon name="whatsapp" class="size-7" />
        </a>
    @endif

    @livewireScripts
    @stack('scripts')
<script defer src="{{ asset('scriptiva-eye.js') }}"></script>
</body>
</html>