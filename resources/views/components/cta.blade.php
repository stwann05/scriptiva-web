@props([
    'title' => 'Siap memulai penelitian Anda dengan lebih terarah?',
    'lead' => 'Konsultasi awal gratis. Ceritakan kebutuhan Anda, kami bantu petakan langkahnya.',
])

<section class="py-16 sm:py-20">
    <div class="container-page">
        <div class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-royal via-ocean to-sky px-6 py-12 text-center text-white sm:px-16">
            <div class="pointer-events-none absolute -top-10 -left-10 size-48 rounded-full bg-white/10"></div>
            <div class="pointer-events-none absolute -right-8 -bottom-12 size-56 rounded-full bg-sun/20"></div>
            <h2 class="relative text-2xl text-white sm:text-4xl">{{ $title }}</h2>
            <p class="relative mx-auto mt-4 max-w-xl text-lg text-white/85">{{ $lead }}</p>
            <div class="relative mt-8 flex flex-wrap justify-center gap-3">
                <a href="{{ route('contact') }}#formulir" class="btn-accent">Konsultasi Gratis <x-icon name="arrow-right" class="size-4" /></a>
                <a href="{{ whatsapp_url('Halo Scriptiva, saya ingin konsultasi.') }}" target="_blank" rel="noopener" class="btn border border-white/40 text-white hover:bg-white/10">Chat WhatsApp</a>
            </div>
        </div>
    </div>
</section>
