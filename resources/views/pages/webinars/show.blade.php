<x-layout :title="$webinar->title" :description="\Illuminate\Support\Str::limit($webinar->description ?? '',150)">
    <x-page-header :title="$webinar->title" eyebrow="Research Class" :lead="$webinar->description" />
    <div class="container-page py-10 space-y-8">
        @if ($errors->any())
            <div role="alert" class="rounded-xl bg-red-50 p-4 text-sm text-red-800"><p class="font-semibold">Periksa kembali formulir</p><ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        @if (session('webinar_order'))
            @php($receipt = session('webinar_order'))
            <section class="card border-green-500 space-y-3">
                <h2 class="text-xl">Pesanan berhasil dibuat</h2>
                @if (session('invoice_status') === 'accepted')
                    <p class="text-sm">Invoice telah diterima server email. Periksa kotak masuk atau spam.</p>
                @else
                    <p class="text-sm">Email invoice belum terkonfirmasi. Simpan rincian pesanan di halaman ini; pendaftaran Anda tetap berhasil.</p>
                @endif
                <p>Simpan Order ID dan gunakan email pendaftaran untuk mengunggah bukti transfer.</p>
                <p class="break-all font-mono font-bold text-royal">{{ $receipt['code'] }}</p>
                <p class="font-semibold">Total: Rp{{ number_format($receipt['total'],0,',','.') }}</p>
                <p>{{ $receipt['payment']['label'] }} · {{ $receipt['payment']['number'] }} · a.n. {{ $receipt['payment']['holder'] }}</p>
                <a href="#bukti" class="btn-primary">Unggah bukti transfer</a>
            </section>
        @endif
        <section class="card overflow-x-auto">
            <h2 class="text-xl mb-4">Jadwal pelaksanaan</h2>
            <table class="w-full text-left text-sm"><thead class="bg-mist-50"><tr><th class="p-3">Sesi</th><th class="p-3">Topik / Mentor</th><th class="p-3">Waktu (WIB)</th></tr></thead>
                <tbody class="divide-y divide-mist/40">@foreach ($webinar->sessions as $s)<tr><td class="p-3">{{ $s->number }}</td><td class="p-3 font-medium">{{ $s->title }}<p class="text-navy/60 font-normal">{{ $s->mentor }}</p></td><td class="p-3">{{ $s->starts_at->format('d/m/Y H:i') }}–{{ $s->ends_at->format('H:i') }}</td></tr>@endforeach</tbody>
            </table>
        </section>
        @if ($webinar->isOpen() && $webinar->packages->isNotEmpty() && $webinar->payment_methods)
            <form method="POST" action="{{ route('webinars.store',$webinar->slug) }}" class="grid gap-5 lg:grid-cols-3" x-data="{ selected: [], tier: @js($webinar->packages->first()->tier), prices: @js($webinar->packages->pluck('price','id')), tiers: @js($webinar->packages->pluck('tier','id')), get total(){return this.selected.reduce((sum,id)=>sum+Number(this.prices[id]||0),0)}, changeTier(value){this.tier=value;this.selected=[]} }">
                @csrf
                <div class="card lg:col-span-2 space-y-5">
                    <h2 class="text-xl">Identitas peserta</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-admin.input name="name" label="Nama lengkap" required maxlength="100" />
                        <x-admin.input name="email" label="Email" type="email" required maxlength="150" />
                        <x-admin.input name="whatsapp" label="Nomor WhatsApp" required type="tel" maxlength="30" />
                        <x-admin.input name="study_program" label="Program studi" required maxlength="150" />
                        <x-admin.select name="education_level" label="Jenjang pendidikan" :options="\App\Models\WebinarOrder::LEVELS" placeholder="Pilih jenjang" required />
                        <x-admin.select name="semester" label="Semester" :options="\App\Models\WebinarOrder::SEMESTERS" placeholder="Pilih semester" required />
                    </div>
                    <h2 class="text-xl">Pilih paket webinar</h2>
                    <noscript><p class="text-sm text-red-700">Aktifkan JavaScript agar pilihan paket dan ringkasan harga berfungsi.</p></noscript>
                    <p class="text-sm text-navy/70">Pilih satu jenis kelas, kemudian paket yang ingin diikuti.</p>
                    <div class="grid gap-3 sm:grid-cols-3">
                        @foreach (\App\Models\WebinarPackage::TIERS as $tierKey=>$tierLabel)
                            @if ($webinar->packages->contains('tier',$tierKey))
                            <button type="button" @click="changeTier(@js($tierKey))" :class="tier===@js($tierKey)?'border-royal bg-mist-100':'border-mist'" class="rounded-xl border p-3 text-left"><strong>{{ $tierLabel }}</strong><p class="text-sm text-navy/60">{{ \App\Models\WebinarPackage::SESSION_COUNTS[$tierKey] }} sesi</p></button>
                            @endif
                        @endforeach
                    </div>
                    @foreach ($webinar->packages as $package)
                        <label x-show="tier===@js($package->tier)" class="flex gap-3 rounded-xl border border-mist p-3">
                            <input type="checkbox" name="packages[]" value="{{ $package->id }}" x-model="selected" :disabled="tier!==@js($package->tier)" class="mt-1">
                            <span class="flex-1"><strong>{{ $package->name }}</strong><span class="block text-sm text-navy/60">Sesi {{ $webinar->sessions->whereIn('id',$package->session_ids)->pluck('number')->implode(', ') }}</span></span>
                            <strong>Rp{{ number_format($package->price,0,',','.') }}</strong>
                        </label>
                    @endforeach
                </div>
                <aside class="card h-fit space-y-4">
                    <h2 class="text-lg">Ringkasan pesanan</h2>
                    <p class="text-sm text-navy/60">Total harga paket terpilih</p><p class="font-heading font-bold text-3xl" x-text="'Rp'+total.toLocaleString('id-ID')">Rp0</p>
                    <x-admin.select name="payment" label="Metode pembayaran" :options="collect($webinar->payment_methods)->map(fn($b)=>$b['label'])->all()" placeholder="Pilih bank" required />
                    <p class="text-xs text-navy/60">Rekening dan Order ID ditampilkan setelah pesanan dibuat. Pembayaran diverifikasi secara manual.</p>
                    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="consent" value="1" required class="mt-1"><span>Saya menyetujui pemrosesan data untuk pendaftaran serta <a class="text-royal underline" href="{{ route('privacy') }}">Kebijakan Privasi</a>.</span></label>
                    <button class="btn-primary w-full" :disabled="selected.length===0">Daftar &amp; buat pesanan</button>
                </aside>
            </form>
        @else
            <div class="card"><p class="font-semibold">Pendaftaran belum dibuka atau telah ditutup.</p></div>
        @endif
        <section id="bukti" class="card max-w-2xl space-y-4">
            <h2 class="text-xl">Unggah bukti transfer</h2>
            @if (session('proof_success'))<p role="status" class="rounded-xl p-3 bg-green-50 text-green-800">{{ session('proof_success') }}</p>@endif
            <p class="text-sm text-navy/60">Gunakan Order ID dan email yang sama dengan pendaftaran. JPG, PNG, atau PDF, maksimal 5 MB.</p>
            <form method="POST" enctype="multipart/form-data" action="{{ route('webinars.proof') }}" class="space-y-3">@csrf
                <x-admin.input name="code" label="Order ID" required :value="session('webinar_order.code')" />
                <label class="block text-sm font-medium" for="proof-email">Email pendaftaran<input id="proof-email" name="email" type="email" required class="form-input mt-1"></label>
                <label class="block text-sm font-medium">Bukti transfer<input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" required class="form-input mt-1"></label>
                <button class="btn-primary">Kirim bukti transfer</button>
            </form>
        </section>
    </div>
</x-layout>
