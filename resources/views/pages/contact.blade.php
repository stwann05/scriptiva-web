@php($company = config('scriptiva.company'))

<x-layout title="Kontak" description="Hubungi Scriptiva Research Indonesia di Yogyakarta: formulir konsultasi, WhatsApp, email, dan alamat kantor.">
    <x-page-header title="Kontak" eyebrow="Hubungi kami" lead="Isi formulir konsultasi atau hubungi kami langsung. Konsultasi awal gratis." />

    <section class="py-20">
        <div class="container-page grid gap-12 lg:grid-cols-5">
            <div id="formulir" class="scroll-mt-28 lg:col-span-3">
                <div class="card !p-8">
                    <h2 class="text-2xl">Formulir konsultasi</h2>
                    <p class="mt-1 text-navy/60">Kami akan menghubungi Anda melalui WhatsApp/email dalam 1×24 jam kerja.</p>
                    <div class="mt-8">
                        <livewire:consultation-form :service="request('layanan')" />
                    </div>
                </div>
            </div>

            <div class="space-y-6 lg:col-span-2">
                @foreach ([
                    ['whatsapp', 'WhatsApp', $company['phone'] ?: 'Chat sekarang', whatsapp_url('Halo Scriptiva, saya ingin konsultasi.')],
                    ['mail', 'Email', $company['email'], 'mailto:'.$company['email']],
                    ['map', 'Kantor', $company['address'], 'https://maps.google.com/?q='.urlencode($company['address'])],
                ] as [$icon, $label, $value, $href])
                    <a href="{{ $href }}" target="_blank" rel="noopener" class="card flex items-start gap-4 transition hover:border-sky">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-mist-100 text-royal"><x-icon :name="$icon" /></span>
                        <span>
                            <span class="block font-heading font-semibold">{{ $label }}</span>
                            <span class="block text-navy/70">{{ $value }}</span>
                        </span>
                    </a>
                @endforeach

                <div class="overflow-hidden rounded-[var(--radius-card)] border border-mist/60">
                    @if ($company['maps_embed'])
                        <iframe src="{{ $company['maps_embed'] }}" class="h-72 w-full" style="border:0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta lokasi kantor Scriptiva"></iframe>
                    @else
                        <div class="flex h-72 items-center justify-center bg-mist-50 text-center text-sm text-navy/50">Isi SCRIPTIVA_MAPS_EMBED di .env<br>dengan URL embed Google Maps.</div>
                    @endif
                </div>
            </div>
        </div>
    </section>
</x-layout>
