<x-layout description="Scriptiva Research Indonesia — pendampingan skripsi, tesis, disertasi, artikel jurnal, dan pengolahan data statistika di Yogyakarta. Konsultasi awal gratis.">

    {{-- Hero / headline --}}
    <section class="relative overflow-hidden bg-navy text-white">
        <div class="pointer-events-none absolute -top-40 -right-40 size-[36rem] rounded-full bg-royal/50 blur-3xl"></div>
        <div class="pointer-events-none absolute bottom-0 left-0 size-80 rounded-full bg-sky/20 blur-3xl"></div>

        <div class="container-page relative grid items-center gap-12 py-20 lg:grid-cols-2 lg:py-28">
            <div>
                @if ($home['hero_badge'])
                    <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-1.5 text-sm text-mist">
                        <span class="size-2 rounded-full bg-sun"></span> {{ $home['hero_badge'] }}
                    </p>
                @endif
                <h1 class="mt-6 text-4xl leading-tight text-white sm:text-5xl lg:text-6xl">
                    {{ $home['hero_title_start'] }} <span class="text-sky">{{ $home['hero_title_blue'] }}</span> {{ $home['hero_title_middle'] }} <span class="text-sun">{{ $home['hero_title_yellow'] }}</span>{{ $home['hero_title_end'] }}
                </h1>
                @if ($home['hero_lead'])
                    <p class="mt-6 max-w-xl text-lg text-mist">{{ $home['hero_lead'] }}</p>
                @endif
                <div class="mt-9 flex flex-wrap gap-3">
                    <a href="{{ route('contact') }}#formulir" class="btn-accent">{{ $home['hero_button_primary'] }} <x-icon name="arrow-right" class="size-4" /></a>
                    <a href="{{ route('services.index') }}" class="btn border border-white/30 text-white hover:bg-white/10">{{ $home['hero_button_secondary'] }}</a>
                </div>
            </div>

            <x-hero-slideshow :slides="$slides" :seconds="$home['slide_seconds']" class="mx-auto w-full max-w-xl" />
        </div>
    </section>

    {{-- Ringkasan layanan --}}
    <section class="py-20">
        <div class="container-page">
            <x-section-heading :eyebrow="$home['services_eyebrow']" :title="$home['services_title']" :lead="$home['services_lead']" />
            <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($services as $service)
                    <a href="{{ route('services.show', $service) }}" class="group card flex flex-col transition hover:-translate-y-1 hover:border-sky">
                        <span class="flex size-12 items-center justify-center rounded-2xl bg-mist-100 text-royal group-hover:bg-royal group-hover:text-white">
                            <x-icon :name="$service->icon ?? 'document'" />
                        </span>
                        <h3 class="mt-5 text-lg">{{ $service->title }}</h3>
                        <p class="mt-2 flex-1 text-sm text-navy/70">{{ $service->excerpt }}</p>
                        <span class="mt-5 inline-flex items-center gap-1 text-sm font-semibold text-ocean">Selengkapnya <x-icon name="arrow-right" class="size-4" /></span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Keunggulan --}}
    <section class="bg-mist-50 py-20">
        <div class="container-page">
            <x-section-heading :eyebrow="$home['why_eyebrow']" :title="$home['why_title']" />
            <div class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-4">
                @foreach (['shield', 'users', 'chart', 'lock'] as $icon)
                    <div class="rounded-[var(--radius-card)] bg-white p-6">
                        <x-icon :name="$icon" class="size-8 text-sky" />
                        <h3 class="mt-4 text-lg">{{ $home["why_{$loop->iteration}_title"] }}</h3>
                        <p class="mt-2 text-navy/70">{{ $home["why_{$loop->iteration}_text"] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Alur singkat --}}
    <section class="py-20">
        <div class="container-page">
            <x-section-heading :eyebrow="$home['steps_eyebrow']" :title="$home['steps_title']" />
            <ol class="mt-12 grid gap-6 md:grid-cols-4">
                @foreach ([1, 2, 3, 4] as $step)
                    <li class="relative card">
                        <span class="font-heading text-4xl font-extrabold text-mist">0{{ $step }}</span>
                        <p class="mt-3 font-heading font-semibold">{{ $home["step_{$step}"] }}</p>
                    </li>
                @endforeach
            </ol>
            <div class="mt-8 text-center">
                <a href="{{ route('process') }}" class="btn-outline">Lihat detail alur</a>
            </div>
        </div>
    </section>

    {{-- Testimoni --}}
    @if ($testimonials->isNotEmpty())
        <section class="bg-mist-50 py-20">
            <div class="container-page">
                <x-section-heading :eyebrow="$home['testimonials_eyebrow']" :title="$home['testimonials_title']" />
                <div class="mt-12 grid gap-6 md:grid-cols-3">
                    @foreach ($testimonials as $testimonial)
                        <x-testimonial-card :testimonial="$testimonial" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Artikel terbaru --}}
    @if ($articles->isNotEmpty())
        <section class="py-20">
            <div class="container-page">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <x-section-heading :eyebrow="$home['articles_eyebrow']" :title="$home['articles_title']" :center="false" />
                    <a href="{{ route('articles.index') }}" class="btn-outline">Semua artikel</a>
                </div>
                <div class="mt-10 grid gap-6 md:grid-cols-3">
                    @foreach ($articles as $article)
                        <x-article-card :article="$article" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-cta :title="$home['cta_title']" :lead="$home['cta_lead']" />
</x-layout>
