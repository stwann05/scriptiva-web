<x-admin.layout :title="$webinar->title">
    <x-slot:actions>
        <a class="btn-outline" href="{{ route('admin.webinars.index') }}">Kembali</a>
        @if (\App\Http\Middleware\AdminAccess::allows(auth()->user()->role,'admin.webinars.orders.index'))<a class="btn-primary" href="{{ route('admin.webinars.orders.index',$webinar) }}">Kelola peserta</a>@endif
        @if ($webinar->is_published)<a class="btn-outline" href="{{ route('webinars.show',$webinar->slug) }}" target="_blank" rel="noopener">Lihat publik</a>@endif
    </x-slot:actions>
    <div class="space-y-6">
        <form class="card space-y-4" method="POST" action="{{ route('admin.webinars.update',$webinar) }}">
            @csrf @method('PATCH')
            <h2 class="text-lg font-semibold">Pengaturan kelas</h2>
            <x-admin.input name="title" label="Nama kelas" :value="$webinar->title" required maxlength="200" />
            <x-admin.textarea name="description" label="Deskripsi" :value="$webinar->description" maxlength="5000" />
            <x-admin.input name="registration_closes_at" label="Batas pendaftaran (WIB, opsional)" type="datetime-local" :value="$webinar->registration_closes_at?->format('Y-m-d\TH:i')" />
            <h3 class="font-semibold">Rekening pembayaran</h3>
            <p class="text-sm text-navy/60">Pastikan nomor dan pemilik rekening benar sebelum membuka pendaftaran.</p>
            @foreach (['bca'=>'Bank BCA','mandiri'=>'Bank Mandiri'] as $key=>$label)
                <fieldset class="rounded-lg border border-mist p-3"><legend class="text-sm font-semibold">{{ $label }}</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="text-sm">Nomor rekening<input class="form-input mt-1" name="banks[{{ $key }}][number]" inputmode="numeric" value="{{ old('banks.'.$key.'.number',$webinar->payment_methods[$key]['number']??'') }}"></label>
                        <label class="text-sm">Nama pemilik<input class="form-input mt-1" name="banks[{{ $key }}][holder]" value="{{ old('banks.'.$key.'.holder',$webinar->payment_methods[$key]['holder']??'') }}"></label>
                    </div>
                </fieldset>
            @endforeach
            <label class="flex gap-2"><input type="checkbox" name="is_published" value="1" @checked($webinar->is_published)> Publikasikan kelas</label>
            <label class="flex gap-2"><input type="checkbox" name="registration_open" value="1" @checked($webinar->registration_open)> Buka pendaftaran</label>
            <button class="btn-primary">Simpan pengaturan</button>
        </form>
        <section class="card space-y-4">
            <h2 class="text-lg font-semibold">Jadwal sesi ({{ $webinar->sessions->count() }})</h2>
            @foreach ($webinar->sessions as $s)
                <details class="rounded-lg border border-mist p-3"><summary class="cursor-pointer font-medium">Sesi {{ $s->number }}: {{ $s->title }}</summary>
                    <form class="mt-3 space-y-3" action="{{ route('admin.webinars.sessions.update',[$webinar,$s]) }}" method="POST">@csrf @method('PATCH') @include('admin.webinars.session-fields',['s'=>$s])<button class="btn-outline">Simpan sesi</button></form>
                </details>
            @endforeach
            <details class="rounded-lg border border-mist p-3"><summary class="cursor-pointer font-medium">Tambah sesi</summary>
                <form class="mt-3 space-y-3" action="{{ route('admin.webinars.sessions.store',$webinar) }}" method="POST">@csrf @include('admin.webinars.session-fields',['s'=>null])<button class="btn-primary">Tambah sesi</button></form>
            </details>
        </section>
        <section class="card space-y-4">
            <h2 class="text-lg font-semibold">Paket kelas ({{ $webinar->packages->count() }})</h2>
            @foreach ($webinar->packages as $p)
                <details class="rounded-lg border border-mist p-3"><summary class="cursor-pointer font-medium">{{ $p->name }} · Rp{{ number_format($p->price,0,',','.') }} · {{ $p->is_active ? 'Aktif' : 'Nonaktif' }}</summary>
                    <form class="mt-3 space-y-3" action="{{ route('admin.webinars.packages.update',[$webinar,$p]) }}" method="POST">@csrf @method('PATCH') @include('admin.webinars.package-fields',['p'=>$p])<button class="btn-outline">Simpan paket</button></form>
                </details>
            @endforeach
            <details class="rounded-lg border border-mist p-3"><summary class="cursor-pointer font-medium">Tambah paket</summary>
                <form class="mt-3 space-y-3" action="{{ route('admin.webinars.packages.store',$webinar) }}" method="POST">@csrf @include('admin.webinars.package-fields',['p'=>null])<button class="btn-primary">Tambah paket</button></form>
            </details>
        </section>
    </div>
</x-admin.layout>
