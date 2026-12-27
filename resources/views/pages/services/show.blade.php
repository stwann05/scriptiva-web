@php
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Service',
        'name' => $service->title,
        'description' => $service->meta_description ?? $service->excerpt,
        'provider' => ['@type' => 'EducationalOrganization', 'name' => config('scriptiva.company.name')],
        'areaServed' => 'ID',
        'url' => route('services.show', $service),
    ];
@endphp

<x-layout :title="$service->meta_title ?? $service->title" :description="$service->meta_description ?? $service->excerpt" :schema="$schema">
    <x-page-header :title="$service->title" eyebrow="Layanan" :lead="$service->excerpt"
        :breadcrumbs="[['label' => 'Layanan', 'url' => route('services.index')]]" />

    <section class="py-16">
        <div class="container-page grid gap-12 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <div class="prose-scriptiva">{!! \App\Support\SafeContent::html($service->body) !!}</div>

                @if ($service->features)
                    <h2 class="mt-12 text-2xl">Cakupan pendampingan</h2>
                    <ul class="mt-6 grid gap-4 sm:grid-cols-2">
                        @foreach ($service->features as $feature)
                            <li class="flex gap-3 rounded-2xl bg-mist-50 p-4"><x-icon name="check" class="size-5 shrink-0 text-ocean" /> {{ $feature }}</li>
                        @endforeach
                    </ul>
                @endif

                @if ($service->packages->isNotEmpty())
                    <h2 class="mt-14 text-2xl">Pilihan paket</h2>
                    <div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($service->packages as $package)
                            <div @class(['card flex flex-col', '!border-royal ring-2 ring-royal/20' => $package->is_featured])>
                                @if ($package->is_featured)
                                    <span class="mb-3 self-start rounded-full bg-sun px-3 py-1 text-xs font-semibold">Paling diminati</span>
                                @endif
                                <h3 class="text-lg">{{ $package->name }}</h3>
                                <p class="mt-2 font-heading text-xl font-bold text-royal">{{ $package->price_label }}</p>
                                @if ($package->duration)
                                    <p class="mt-1 flex items-center gap-1 text-sm text-navy/60"><x-icon name="clock" class="size-4" /> {{ $package->duration }}</p>
                                @endif
                                <ul class="mt-4 flex-1 space-y-2 text-sm">
                                    @foreach ($package->features ?? [] as $f)
                                        <li class="flex gap-2"><x-icon name="check" class="size-4 shrink-0 text-sky" /> {{ $f }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($faqs->isNotEmpty())
                    <h2 class="mt-14 text-2xl">Pertanyaan umum</h2>
                    <div class="mt-6 space-y-3">
                        @foreach ($faqs as $faq)
                            @include('partials.faq-item', ['faq' => $faq])
                        @endforeach
                    </div>
                @endif
            </div>

            <aside class="lg:sticky lg:top-24 lg:self-start">
                <div class="card">
                    <h2 class="text-xl">Konsultasi gratis</h2>
                    <p class="mt-1 text-sm text-navy/60">Tim kami membalas dalam 1×24 jam kerja.</p>
                    <div class="mt-5">
                        <livewire:consultation-form :service="$service->slug" :compact="true" />
                    </div>
                </div>

                @if ($others->isNotEmpty())
                    <div class="mt-6 card">
                        <p class="font-heading font-semibold">Layanan lain</p>
                        <ul class="mt-3 space-y-2 text-sm">
                            @foreach ($others as $other)
                                <li><a href="{{ route('services.show', $other) }}" class="text-ocean hover:text-royal">{{ $other->title }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </aside>
        </div>
    </section>
</x-layout>
