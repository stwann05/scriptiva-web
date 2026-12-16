<x-layout title="Portofolio dan Testimoni" description="Bidang ilmu dan jenis analisis yang pernah ditangani Scriptiva, beserta testimoni klien.">
    <x-page-header title="Portofolio dan Testimoni" eyebrow="Pengalaman kami"
        lead="Ringkasan bidang ilmu dan jenis analisis yang pernah kami dampingi. Identitas klien tidak ditampilkan demi kerahasiaan." />

    {{-- Filter sederhana dengan Alpine.js (tanpa reload) --}}
    <section class="py-20" x-data="{ field: 'semua' }">
        <div class="container-page">
            <x-section-heading eyebrow="Portofolio" title="Bidang ilmu & jenis analisis" />

            <div class="mt-8 flex flex-wrap justify-center gap-2">
                <button type="button" @click="field = 'semua'" :class="field === 'semua' ? 'bg-royal text-white' : 'bg-mist-50 text-navy'" class="rounded-full px-4 py-2 text-sm font-medium">Semua</button>
                @foreach ($fields as $f)
                    <button type="button" @click="field = @js($f)" :class="field === @js($f) ? 'bg-royal text-white' : 'bg-mist-50 text-navy'" class="rounded-full px-4 py-2 text-sm font-medium">{{ $f }}</button>
                @endforeach
            </div>

            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($items as $item)
                    <div x-show="field === 'semua' || field === @js($item->field)" x-transition class="card">
                        <p class="eyebrow">{{ $item->level }}</p>
                        <h3 class="mt-2 text-lg">{{ $item->field }}</h3>
                        <p class="mt-2 flex items-center gap-2 text-sm text-navy/70"><x-icon name="chart" class="size-4 text-sky" /> {{ $item->analysis }}</p>
                        @if ($item->summary)
                            <p class="mt-3 text-sm text-navy/60">{{ $item->summary }}</p>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($analyses->isNotEmpty())
                <div class="mt-12 text-center">
                    <p class="font-heading font-semibold">Jenis analisis yang pernah ditangani</p>
                    <div class="mt-4 flex flex-wrap justify-center gap-2">
                        @foreach ($analyses as $a)
                            <span class="rounded-full border border-mist px-3 py-1 text-sm">{{ $a }}</span>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>

    @if ($testimonials->isNotEmpty())
        <section class="bg-mist-50 py-20">
            <div class="container-page">
                <x-section-heading eyebrow="Testimoni" title="Pengalaman klien" lead="Ditampilkan dengan izin klien." />
                <div class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($testimonials as $testimonial)
                        <x-testimonial-card :testimonial="$testimonial" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-cta />
</x-layout>
