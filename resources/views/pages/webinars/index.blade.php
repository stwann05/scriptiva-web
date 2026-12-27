<x-layout title="Kelas Webinar" description="Daftar kelas dan webinar penelitian Scriptiva Research Indonesia.">
    <x-page-header title="Kelas Webinar" eyebrow="Research Class" lead="Kembangkan keterampilan penelitian melalui kelas bersama mentor Scriptiva." />
    <section class="container-page py-12">
        <div class="grid gap-5 md:grid-cols-2">
            @forelse ($webinars as $webinar)
                <article class="card space-y-4">
                    <span class="inline-block rounded-full bg-mist-100 px-3 py-1 text-sm text-royal">{{ $webinar->isOpen()?'Pendaftaran dibuka':'Informasi kelas' }}</span>
                    <h2 class="text-2xl">{{ $webinar->title }}</h2>
                    <p class="text-navy/70">{{ \Illuminate\Support\Str::limit($webinar->description ?? '',250) }}</p>
                    <a class="btn-primary" href="{{ route('webinars.show',$webinar->slug) }}">Lihat kelas dan jadwal</a>
                </article>
            @empty
                <div class="card md:col-span-2 text-center"><h2>Belum ada kelas yang dipublikasikan.</h2><p class="mt-2 text-navy/60">Informasi kelas berikutnya akan ditampilkan di sini.</p></div>
            @endforelse
        </div>
        {{ $webinars->links() }}
    </section>
</x-layout>
