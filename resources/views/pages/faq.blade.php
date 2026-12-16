@php
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $faqs->collapse()->map(fn ($f) => [
            '@type' => 'Question',
            'name' => $f->question,
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f->answer],
        ])->values()->all(),
    ];
@endphp

<x-layout title="FAQ" description="Pertanyaan umum seputar biaya, durasi, kerahasiaan, revisi, dan metode pembayaran layanan Scriptiva." :schema="$schema">
    <x-page-header title="Pertanyaan Umum (FAQ)" eyebrow="Bantuan" lead="Tidak menemukan jawaban? Hubungi kami lewat WhatsApp atau formulir konsultasi." />

    <section class="py-20">
        <div class="container-page max-w-3xl space-y-12">
            @foreach ($faqs as $category => $items)
                <div>
                    <h2 class="text-2xl">{{ \App\Models\Faq::CATEGORIES[$category] ?? ucfirst($category) }}</h2>
                    <div class="mt-5 space-y-3">
                        @foreach ($items as $faq)
                            @include('partials.faq-item', ['faq' => $faq])
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <x-cta title="Masih ada pertanyaan?" />
</x-layout>
