<x-layout title="Layanan" description="Layanan Scriptiva: pendampingan skripsi, tesis dan disertasi, artikel jurnal, serta pengolahan data statistika.">
    <x-page-header title="Layanan" eyebrow="Apa yang kami bantu"
        lead="Empat layanan utama untuk mendampingi Anda dari ide penelitian hingga publikasi." />

    <section class="py-20">
        <div class="container-page grid gap-8 md:grid-cols-2">
            @foreach ($services as $service)
                <article class="card flex flex-col">
                    <div class="flex items-center gap-4">
                        <span class="flex size-14 items-center justify-center rounded-2xl bg-royal text-white"><x-icon :name="$service->icon ?? 'document'" class="size-7" /></span>
                        <h2 class="text-2xl">{{ $service->title }}</h2>
                    </div>
                    <p class="mt-5 text-navy/75">{{ $service->excerpt }}</p>
                    <ul class="mt-5 flex-1 space-y-2">
                        @foreach ($service->features ?? [] as $feature)
                            <li class="flex gap-2 text-sm"><x-icon name="check" class="size-5 shrink-0 text-sky" /> {{ $feature }}</li>
                        @endforeach
                    </ul>
                    <div class="mt-7 flex flex-wrap gap-3">
                        <a href="{{ route('services.show', $service) }}" class="btn-primary">Detail layanan</a>
                        <a href="{{ route('contact', ['layanan' => $service->slug]) }}#formulir" class="btn-outline">Konsultasi</a>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <x-cta />
</x-layout>
