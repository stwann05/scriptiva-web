<x-layout title="Paket dan Harga" description="Pilihan paket dan kisaran biaya pendampingan skripsi, tesis, disertasi, artikel jurnal, dan pengolahan data statistika di Scriptiva.">
    <x-page-header title="Paket dan Harga" eyebrow="Biaya transparan"
        :lead="$showPrices ? 'Kisaran biaya per layanan. Harga final ditentukan setelah konsultasi awal sesuai cakupan pekerjaan.' : 'Biaya disesuaikan dengan cakupan pekerjaan Anda. Hubungi kami untuk penawaran.'" />

    @if ($showPrices)
        {{-- Kalkulator estimasi biaya (Livewire) --}}
        <section class="bg-mist-50 py-16">
            <div class="container-page">
                <x-section-heading eyebrow="Kalkulator" title="Estimasi biaya dalam hitungan detik" lead="Pilih kebutuhan Anda — estimasi diperbarui otomatis tanpa memuat ulang halaman." />
                <div class="mx-auto mt-10 max-w-4xl">
                    <livewire:cost-estimator />
                </div>
            </div>
        </section>
    @endif

    <section class="py-20">
        <div class="container-page space-y-16">
            @foreach ($services as $service)
                <div>
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <h2 class="text-2xl sm:text-3xl">{{ $service->title }}</h2>
                        <a href="{{ route('services.show', $service) }}" class="text-sm font-semibold text-ocean hover:text-royal">Detail layanan →</a>
                    </div>
                    <div class="mt-6 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($service->packages as $package)
                            <div @class(['card flex flex-col', '!border-royal ring-2 ring-royal/20' => $package->is_featured])>
                                @if ($package->is_featured)
                                    <span class="mb-3 self-start rounded-full bg-sun px-3 py-1 text-xs font-semibold">Paling diminati</span>
                                @endif
                                <h3 class="text-xl">{{ $package->name }}</h3>
                                <p class="mt-3 font-heading text-2xl font-extrabold text-royal">{{ $package->price_label }}</p>
                                @if ($package->duration)
                                    <p class="mt-1 text-sm text-navy/60">Estimasi durasi: {{ $package->duration }}</p>
                                @endif
                                <ul class="mt-5 flex-1 space-y-2 text-sm">
                                    @foreach ($package->features ?? [] as $f)
                                        <li class="flex gap-2"><x-icon name="check" class="size-4 shrink-0 text-sky" /> {{ $f }}</li>
                                    @endforeach
                                </ul>
                                <a href="{{ route('contact', ['layanan' => $service->slug]) }}#formulir" class="btn-outline mt-6">Pilih paket</a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <p class="rounded-2xl bg-mist-50 p-5 text-sm text-navy/70">
                * Harga dapat berubah sesuai tingkat kesulitan, jumlah data, dan tenggat. Pembayaran dapat dicicil sesuai termin. Lihat <a href="{{ route('terms') }}" class="text-ocean underline">Ketentuan Layanan</a>.
            </p>
        </div>
    </section>

    <x-cta />
</x-layout>
