@php
    $steps = [
        ['Konsultasi awal', 'Ceritakan topik, jenjang, tenggat, dan ketentuan kampus melalui formulir atau WhatsApp. Gratis dan tanpa komitmen.', 'mail'],
        ['Analisis kebutuhan', 'Konsultan meninjau dokumen yang Anda kirim dan memetakan bagian yang perlu didampingi.', 'document'],
        ['Kesepakatan', 'Anda menerima penawaran berisi cakupan, jadwal, biaya, dan termin pembayaran. Pendampingan dimulai setelah disetujui.', 'shield'],
        ['Proses pendampingan', 'Sesi daring/luring terjadwal, review naskah, dan pendampingan analisis data dengan penjelasan di setiap langkah.', 'users'],
        ['Revisi', 'Catatan dosen pembimbing atau reviewer kami bantu tindak lanjuti sesuai cakupan kesepakatan.', 'clock'],
        ['Selesai', 'Serah terima berkas akhir dan sesi penjelasan agar Anda siap mempertahankan hasil penelitian.', 'graduation'],
    ];

    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'HowTo',
        'name' => 'Alur layanan pendampingan Scriptiva',
        'step' => collect($steps)->values()->map(fn ($s, $i) => ['@type' => 'HowToStep', 'position' => $i + 1, 'name' => $s[0], 'text' => $s[1]])->all(),
    ];
@endphp

<x-layout title="Alur Layanan" description="Tahapan layanan Scriptiva dari konsultasi awal, kesepakatan, proses pendampingan, hingga revisi dan selesai." :schema="$schema">
    <x-page-header title="Alur Layanan" eyebrow="Cara kami bekerja" lead="Transparan sejak awal: Anda tahu apa yang dikerjakan, kapan, dan berapa biayanya." />

    <section class="py-20">
        <div class="container-page max-w-4xl">
            <ol class="relative space-y-10 border-l-2 border-mist pl-10">
                @foreach ($steps as $i => [$title, $text, $icon])
                    <li class="relative">
                        <span class="absolute top-0 -left-[3.6rem] flex size-11 items-center justify-center rounded-full bg-royal text-white ring-8 ring-white">
                            <x-icon :name="$icon" class="size-5" />
                        </span>
                        <p class="eyebrow">Langkah {{ $i + 1 }}</p>
                        <h2 class="mt-1 text-2xl">{{ $title }}</h2>
                        <p class="mt-2 text-lg text-navy/75">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <x-cta title="Mulai dari langkah pertama" />
</x-layout>
