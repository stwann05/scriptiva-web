@php($company = config('scriptiva.company'))

<footer class="bg-navy text-mist">
    <div class="container-page grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-4">
        <div class="lg:col-span-1">
            <p class="font-heading text-xl font-extrabold text-white">Scriptiva</p>
            <p class="mt-3 text-sm leading-relaxed">{{ $company['tagline'] }}</p>
            <p class="mt-4 text-xs text-mist/70">{{ $company['name'] }}</p>
        </div>

        <div>
            <p class="font-heading text-sm font-semibold tracking-wider text-white uppercase">Layanan</p>
            <ul class="mt-4 space-y-2 text-sm">
                @foreach ($navServices as $navService)
                    <li><a href="{{ route('services.show', $navService) }}" class="hover:text-white">{{ $navService->title }}</a></li>
                @endforeach
            </ul>
        </div>

        <div>
            <p class="font-heading text-sm font-semibold tracking-wider text-white uppercase">Perusahaan</p>
            <ul class="mt-4 space-y-2 text-sm">
                <li><a href="{{ route('about') }}" class="hover:text-white">Tentang Kami</a></li>
                <li><a href="{{ route('process') }}" class="hover:text-white">Alur Layanan</a></li>
                <li><a href="{{ route('pricing') }}" class="hover:text-white">Paket & Harga</a></li>
                <li><a href="{{ route('portfolio') }}" class="hover:text-white">Portofolio & Testimoni</a></li>
                <li><a href="{{ route('articles.index') }}" class="hover:text-white">Artikel</a></li>
                <li><a href="{{ route('faq') }}" class="hover:text-white">FAQ</a></li>
            </ul>
        </div>

        <div>
            <p class="font-heading text-sm font-semibold tracking-wider text-white uppercase">Kontak</p>
            <ul class="mt-4 space-y-3 text-sm">
                <li class="flex gap-2"><x-icon name="map" class="size-5 shrink-0 text-sky" /> {{ $company['address'] }}</li>
                <li class="flex gap-2"><x-icon name="mail" class="size-5 shrink-0 text-sky" /> <a href="mailto:{{ $company['email'] }}" class="hover:text-white">{{ $company['email'] }}</a></li>
                @if ($company['phone'])
                    <li class="flex gap-2"><x-icon name="phone" class="size-5 shrink-0 text-sky" /> <a href="{{ whatsapp_url() }}" class="hover:text-white">{{ $company['phone'] }}</a></li>
                @endif
            </ul>
        </div>
    </div>

    <div class="border-t border-white/10">
        <div class="container-page flex flex-col gap-3 py-6 text-xs sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} {{ $company['name'] }}. Seluruh hak dilindungi.</p>
            <div class="flex gap-5">
                <a href="{{ route('privacy') }}" class="hover:text-white">Kebijakan Privasi</a>
                <a href="{{ route('terms') }}" class="hover:text-white">Ketentuan Layanan</a>
                <a href="{{ route('sitemap') }}" class="hover:text-white">Sitemap</a>
            </div>
        </div>
    </div>
</footer>
