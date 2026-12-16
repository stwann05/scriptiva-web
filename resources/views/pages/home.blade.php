<x-layout description="Scriptiva Research Indonesia — pendampingan skripsi, tesis, disertasi, artikel jurnal, dan pengolahan data statistika di Yogyakarta. Konsultasi awal gratis.">

    {{-- Hero / headline --}}
    <section class="relative overflow-hidden bg-navy text-white">
        <div class="pointer-events-none absolute -top-40 -right-40 size-[36rem] rounded-full bg-royal/50 blur-3xl"></div>
        <div class="pointer-events-none absolute bottom-0 left-0 size-80 rounded-full bg-sky/20 blur-3xl"></div>

        <div class="container-page relative grid items-center gap-12 py-20 lg:grid-cols-2 lg:py-28">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-1.5 text-sm text-mist">
                    <span class="size-2 rounded-full bg-sun"></span> Jasa pendampingan riset di Yogyakarta
                </p>
                <h1 class="mt-6 text-4xl leading-tight text-white sm:text-5xl lg:text-6xl">
                    Selesaikan penelitian Anda dengan <span class="text-sky">arah yang jelas</span> dan <span class="text-sun">data yang tepat</span>.
                </h1>
                <p class="mt-6 max-w-xl text-lg text-mist">
                    Pendampingan skripsi, tesis, disertasi, artikel jurnal, dan pengolahan data statistika dengan menjunjung integritas akademik. Anda tetap penulisnya, kami pendampingnya.
                </p>
                <div class="mt-9 flex flex-wrap gap-3">
                    <a href="{{ route('contact') }}#formulir" class="btn-accent">Konsultasi Gratis <x-icon name="arrow-right" class="size-4" /></a>
                    <a href="{{ route('services.index') }}" class="btn border border-white/30 text-white hover:bg-white/10">Lihat Layanan</a>
                </div>
            </div>

            <div class="relative hidden lg:block">
                <div class="card !bg-white/95 !p-8 text-navy">
                    <p class="eyebrow">Yang Anda dapatkan</p>
                    <ul class="mt-5 space-y-4">
                        @foreach (['Konsultan sesuai bidang ilmu', 'Penjelasan metode yang bisa Anda pertahankan saat sidang', 'Analisis data yang dapat direplikasi', 'Kerahasiaan data & naskah terjamin'] as $point)
                            <li class="flex items-start gap-3">
                                <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-sky/15 text-ocean"><x-icon name="check" class="size-4" /></span>
                                {{ $point }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- Ringkasan layanan --}}
    <section class="py-20">
        <div class="container-page">
            <x-section-heading eyebrow="Layanan" title="Pendampingan untuk setiap tahap riset" lead="Pilih layanan sesuai kebutuhan, atau konsultasikan dulu agar kami bantu menentukan." />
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
            <x-section-heading eyebrow="Mengapa Scriptiva" title="Pendampingan yang jujur dan terukur" />
            <div class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['shield', 'Integritas akademik', 'Kami mendampingi, bukan menggantikan. Karya tetap milik Anda.'],
                    ['users', 'Konsultan sesuai bidang', 'Didampingi konsultan berlatar S2/S3 yang relevan dengan topik Anda.'],
                    ['chart', 'Kuat di analisis data', 'SPSS, SmartPLS, AMOS, EViews, Stata, R, hingga NVivo.'],
                    ['lock', 'Rahasia terjaga', 'Data dan naskah hanya diakses tim yang menangani.'],
                ] as [$icon, $title, $text])
                    <div class="rounded-[var(--radius-card)] bg-white p-6">
                        <x-icon :name="$icon" class="size-8 text-sky" />
                        <h3 class="mt-4 text-lg">{{ $title }}</h3>
                        <p class="mt-2 text-navy/70">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Alur singkat --}}
    <section class="py-20">
        <div class="container-page">
            <x-section-heading eyebrow="Alur kerja" title="Empat langkah sederhana" />
            <ol class="mt-12 grid gap-6 md:grid-cols-4">
                @foreach (['Konsultasi awal', 'Kesepakatan cakupan', 'Proses pendampingan', 'Revisi & selesai'] as $i => $step)
                    <li class="relative card">
                        <span class="font-heading text-4xl font-extrabold text-mist">0{{ $i + 1 }}</span>
                        <p class="mt-3 font-heading font-semibold">{{ $step }}</p>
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
                <x-section-heading eyebrow="Testimoni" title="Kata mereka yang pernah kami dampingi" />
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
                    <x-section-heading eyebrow="Artikel" title="Belajar metodologi & statistik" :center="false" />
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

    <x-cta />
</x-layout>
