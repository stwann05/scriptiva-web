{{-- Header + navigasi. Menu ponsel & dropdown Layanan memakai Alpine.js --}}
<header x-data="{ open: false, scrolled: window.scrollY > 8 }" @scroll.window="scrolled = window.scrollY > 8" :class="scrolled ? 'shadow-md bg-white/95 backdrop-blur' : 'bg-white'"
        class="sticky top-0 z-30 border-b border-mist/40 transition">
    <div class="container-page flex h-18 items-center justify-between gap-6">
        <a href="{{ route('home') }}" class="flex items-center" aria-label="Scriptiva — Beranda">
            <img src="{{ asset('images/logo.png') }}" alt="Scriptiva Research Indonesia" class="h-10 w-auto">
        </a>

        @php
            $links = [
                ['label' => 'Tentang Kami', 'route' => 'about'],
                ['label' => 'Alur', 'route' => 'process'],
                ['label' => 'Paket & Harga', 'route' => 'pricing'],
                ['label' => 'Portofolio', 'route' => 'portfolio'],
                ['label' => 'Artikel', 'route' => 'articles.index'],
                ['label' => 'Kelas Webinar', 'route' => 'webinars.index'],
                ['label' => 'FAQ', 'route' => 'faq'],
            ];
        @endphp

        {{-- Navigasi desktop --}}
        <nav class="hidden items-center gap-1 xl:flex" aria-label="Navigasi utama">
            <div x-data="{ open: false }" class="relative" @mouseenter="open = true" @mouseleave="open = false">
                <a href="{{ route('services.index') }}" @focus="open = true"
                   class="{{ request()->routeIs('services.*') ? 'text-royal' : 'text-navy/80' }} flex items-center gap-1 rounded-lg px-3 py-2 text-sm font-medium hover:text-royal">
                    Layanan <x-icon name="chevron-down" class="size-4" />
                </a>
                <div x-show="open" x-cloak x-transition.origin.top class="absolute top-full left-0 w-72 pt-2" @click.outside="open = false">
                    <div class="card !p-2">
                        @foreach ($navServices as $navService)
                            <a href="{{ route('services.show', $navService) }}" class="block rounded-xl px-4 py-2.5 text-sm hover:bg-mist-50 hover:text-royal">{{ $navService->title }}</a>
                        @endforeach
                    </div>
                </div>
            </div>
            @foreach ($links as $link)
                <a href="{{ route($link['route']) }}"
                   class="{{ request()->routeIs($link['route'].'*') ? 'text-royal' : 'text-navy/80' }} rounded-lg px-3 py-2 text-sm font-medium hover:text-royal">{{ $link['label'] }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2">
            <a href="{{ route('contact') }}#formulir" class="btn-primary hidden !px-5 !py-2.5 sm:inline-flex">Konsultasi Gratis</a>
            <button type="button" class="rounded-lg p-2 text-navy xl:hidden" @click="open = ! open" :aria-expanded="open" aria-controls="menu-ponsel" aria-label="Buka menu">
                <x-icon name="menu" class="size-6" x-show="! open" />
                <x-icon name="x" class="size-6" x-show="open" x-cloak />
            </button>
        </div>
    </div>

    {{-- Menu ponsel --}}
    <div id="menu-ponsel" x-show="open" x-cloak x-transition @keydown.escape.window="open = false" class="border-t border-mist/40 bg-white xl:hidden">
        <nav class="container-page flex flex-col gap-1 py-4" aria-label="Navigasi ponsel">
            <div x-data="{ sub: false }">
                <button type="button" @click="sub = ! sub" class="flex w-full items-center justify-between rounded-lg px-3 py-3 text-left font-medium">
                    Layanan <x-icon name="chevron-down" class="size-4 transition" ::class="sub && 'rotate-180'" />
                </button>
                <div x-show="sub" x-collapse class="ml-3 border-l border-mist pl-3">
                    <a href="{{ route('services.index') }}" class="block px-3 py-2 text-sm">Semua Layanan</a>
                    @foreach ($navServices as $navService)
                        <a href="{{ route('services.show', $navService) }}" class="block px-3 py-2 text-sm">{{ $navService->title }}</a>
                    @endforeach
                </div>
            </div>
            @foreach ($links as $link)
                <a href="{{ route($link['route']) }}" class="rounded-lg px-3 py-3 font-medium hover:bg-mist-50">{{ $link['label'] }}</a>
            @endforeach
            <a href="{{ route('contact') }}" class="rounded-lg px-3 py-3 font-medium hover:bg-mist-50">Kontak</a>
            <a href="{{ route('contact') }}#formulir" class="btn-primary mt-3">Konsultasi Gratis</a>
        </nav>
    </div>
</header>