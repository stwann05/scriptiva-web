@php($company = config('scriptiva.company'))

<x-layout title="Tentang Kami" description="Profil PT Scriptiva Research Indonesia: visi, misi, nilai integritas akademik, tim konsultan, dan legalitas perusahaan.">
    <x-page-header title="Tentang Kami" eyebrow="Profil perusahaan"
        lead="{{ $company['name'] }} adalah perusahaan jasa pendidikan di Yogyakarta yang berfokus pada pendampingan penyusunan penelitian dan pengolahan data statistika." />

    <section class="py-20">
        <div class="container-page grid gap-12 lg:grid-cols-2">
            <div>
                <h2 class="text-3xl">Visi</h2>
                <p class="mt-4 text-lg text-navy/75">(Isi visi resmi Scriptiva.) Menjadi mitra riset akademik terpercaya yang membantu peneliti Indonesia menghasilkan karya yang jujur, bermutu, dan berdampak.</p>
                <h2 class="mt-10 text-3xl">Misi</h2>
                <ul class="mt-4 space-y-3 text-lg text-navy/75">
                    @foreach (['Memberikan pendampingan metodologi yang terstruktur dan mudah dipahami.', 'Menyediakan analisis data yang akurat dan dapat dipertanggungjawabkan.', 'Menumbuhkan kemandirian klien sebagai peneliti.'] as $misi)
                        <li class="flex gap-3"><x-icon name="check" class="mt-1 size-5 shrink-0 text-sky" /> {{ $misi }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="card !bg-navy text-mist">
                <x-icon name="shield" class="size-10 text-sun" />
                <h2 class="mt-4 text-2xl text-white">Komitmen integritas akademik</h2>
                <p class="mt-4">Kami tidak menyediakan jasa joki atau penulisan karya atas nama klien. Peran kami adalah membimbing, menjelaskan, dan memeriksa — keputusan ilmiah dan kepenulisan tetap berada di tangan klien.</p>
                <ul class="mt-6 space-y-2 text-sm">
                    <li>• Klien terlibat aktif di setiap tahap</li>
                    <li>• Tidak ada manipulasi data</li>
                    <li>• Menghormati pedoman kampus & etika publikasi</li>
                </ul>
            </div>
        </div>
    </section>

    <section class="bg-mist-50 py-20">
        <div class="container-page">
            <x-section-heading eyebrow="Tim" title="Konsultan kami" lead="Ganti kartu di bawah dengan profil tim resmi (foto, gelar, bidang keahlian)." />
            <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([['Nama Konsultan', 'Metodologi Kuantitatif'], ['Nama Konsultan', 'SEM & Ekonometrika'], ['Nama Konsultan', 'Penelitian Kualitatif'], ['Nama Konsultan', 'Publikasi Jurnal']] as [$name, $role])
                    <div class="card text-center">
                        <div class="mx-auto size-24 rounded-full bg-gradient-to-br from-mist to-sky/50"></div>
                        <p class="mt-4 font-heading font-semibold">{{ $name }}</p>
                        <p class="text-sm text-navy/60">{{ $role }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="py-20">
        <div class="container-page max-w-3xl">
            <h2 class="text-3xl">Legalitas</h2>
            <dl class="mt-6 divide-y divide-mist/60 rounded-[var(--radius-card)] border border-mist/60">
                <div class="grid grid-cols-3 gap-4 px-5 py-4"><dt class="font-medium">Nama badan usaha</dt><dd class="col-span-2">{{ $company['name'] }}</dd></div>
                @foreach ($company['legal'] as $item)
                    <div class="px-5 py-4 text-navy/80">{{ $item }}</div>
                @endforeach
                <div class="grid grid-cols-3 gap-4 px-5 py-4"><dt class="font-medium">Alamat</dt><dd class="col-span-2">{{ $company['address'] }}</dd></div>
            </dl>
        </div>
    </section>

    <x-cta />
</x-layout>
