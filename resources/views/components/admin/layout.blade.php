@props(['title' => 'Dashboard', 'actions' => null])

@php
    $newCount = \App\Http\Middleware\AdminAccess::allows(auth()->user()->role,'admin.consultations.index') ? \App\Models\Consultation::where('status', 'baru')->count() : 0;
    $menu = [
        ['Dashboard', 'admin.dashboard', 'admin.dashboard', 'chart'],
        ['Konsultasi', 'admin.consultations.index', 'admin.consultations.*', 'mail'],
        ['Webinar / Kelas', 'admin.webinars.index', 'admin.webinars.*', 'graduation'],
        ['Halaman Utama', 'admin.home.edit', 'admin.home.*', 'home'],
        ['Artikel', 'admin.articles.index', 'admin.articles.*', 'document'],
        ['Layanan & Harga', 'admin.services.index', 'admin.services.*', 'book'],
        ['Testimoni', 'admin.testimonials.index', 'admin.testimonials.*', 'star'],
        ['FAQ', 'admin.faqs.index', 'admin.faqs.*', 'check'],
        ['Portofolio', 'admin.portfolio.index', 'admin.portfolio.*', 'graduation'],
    ];
    $menu[] = ['Kelola Akses', 'admin.access.index', 'admin.access.*', 'check'];
    $menu[] = ['Manajemen Pengguna', 'admin.users.index', 'admin.users.*', 'book'];
    $menu[] = ['Log Aktivitas', 'admin.activities.index', 'admin.activities.*', 'document'];
    $menu[] = ['Profil Saya', 'admin.profile.show', 'admin.profile.*', 'document'];
    $menu = array_filter($menu, fn ($item) => \App\Http\Middleware\AdminAccess::allows(auth()->user()->role, $item[1]));

@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · Admin Scriptiva</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    {{-- scriptiva-local-assets --}}
@if (app()->environment('local') && is_file(public_path('build/manifest.json')))
    @php
        $svUi = json_decode(file_get_contents(public_path('build/manifest.json')), true);
    @endphp
    <link rel="stylesheet" href="/build/{{ $svUi['resources/css/app.css']['file'] }}">
    <script type="module" src="/build/{{ $svUi['resources/js/app.js']['file'] }}"></script>
@else
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@endif
    @livewireStyles
</head>
<body class="min-h-screen bg-mist-50" x-data="{ nav: false }">
    {{-- Sidebar --}}
    <aside :class="nav ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-navy text-mist transition-transform lg:translate-x-0">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 px-6 py-5 font-heading text-lg font-extrabold text-white">
            Scriptiva <span class="rounded bg-sun px-1.5 py-0.5 text-[0.65rem] text-navy">ADMIN</span>
        </a>
        <nav class="flex-1 space-y-1 px-3">
            @foreach ($menu as [$label, $route, $pattern, $icon])
                <a href="{{ route($route) }}"
                   @class(['flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium', 'bg-royal text-white' => request()->routeIs($pattern), 'hover:bg-white/10 hover:text-white' => ! request()->routeIs($pattern)])>
                    <x-icon :name="$icon" class="size-5" /> {{ $label }}
                    @if ($route === 'admin.consultations.index' && $newCount)
                        <span class="ml-auto rounded-full bg-sun px-2 py-0.5 text-xs font-bold text-navy">{{ $newCount }}</span>
                    @endif
                </a>
            @endforeach
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium"
                    style="background:#c52232;color:white;cursor:pointer;display:flex;width:100%;align-items:center;gap:.75rem;padding:.625rem .75rem;border-radius:.75rem">
                    <svg aria-hidden="true" width="20" height="20" style="width:1.25rem;height:1.25rem" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5M15 7l5 5-5 5M20 12H9"/>
                    </svg>
                    Logout
                </button>
            </form>
        </nav>
        <div class="border-t border-white/10 p-4 text-sm">
            <a href="{{ route('home') }}" target="_blank" class="mb-3 block hover:text-white">↗ Lihat website</a>
            <p class="truncate text-xs text-mist/70">{{ auth()->user()->email }}</p>
            
        </div>
    </aside>
    <div x-show="nav" x-cloak @click="nav = false" class="fixed inset-0 z-30 bg-navy/50 lg:hidden"></div>

    {{-- Konten --}}
    <div class="lg:pl-64">
        <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-mist/50 bg-white px-4 py-4 sm:px-8">
            <button type="button" @click="nav = true" class="rounded-lg p-1.5 lg:hidden" aria-label="Buka menu admin">
                <x-icon name="menu" class="size-6" />
            </button>
            <h1 class="flex-1 truncate text-xl">{{ $title }}</h1>
            {{ $actions }}
        </header>

        <main class="p-4 sm:p-8">
            @if (session('status'))
                <div class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <p class="font-semibold">Periksa kembali isian berikut:</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>

    @livewireScripts
<script defer src="{{ app()->environment('local') ? '/scriptiva-eye.js' : asset('scriptiva-eye.js') }}"></script>
</body>
</html>
