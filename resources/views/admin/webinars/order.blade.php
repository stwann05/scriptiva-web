<x-admin.layout :title="'Pesanan '.$order->code">
    <x-slot:actions><a class="btn-outline" href="{{ route('admin.webinars.orders.index',$webinar) }}">Kembali</a></x-slot:actions>
    <div class="grid gap-4 lg:grid-cols-2">
        <section class="card space-y-3">
            <h2 class="font-semibold text-lg">Identitas peserta</h2>
            <dl class="space-y-2 text-sm">
                @foreach (['Nama'=>$order->name,'Email'=>$order->email,'WhatsApp'=>$order->whatsapp,'Program studi'=>$order->study_program,'Jenjang'=>\App\Models\WebinarOrder::LEVELS[$order->education_level],'Semester'=>\App\Models\WebinarOrder::SEMESTERS[$order->semester]] as $label=>$value)
                    <div><dt class="text-navy/60">{{ $label }}</dt><dd class="font-medium break-all">{{ $value }}</dd></div>
                @endforeach
            </dl>
        </section>
        <section class="card space-y-3">
            <h2 class="font-semibold text-lg">Pembayaran</h2>
            <p class="text-lg font-bold">Rp{{ number_format($order->total_amount,0,',','.') }}</p>
            <p>{{ \App\Models\WebinarOrder::STATUSES[$order->status] }}</p>
            <p class="text-sm">{{ $order->payment_method['label'] }} · {{ $order->payment_method['number'] }} · {{ $order->payment_method['holder'] }}</p>
            @if ($order->proof_path)
                <a class="btn-outline" href="{{ route('admin.webinars.orders.proof',[$webinar,$order]) }}">Unduh bukti transfer</a>
                <p class="text-xs text-navy/60">Dikirim {{ $order->proof_submitted_at?->format('d/m/Y H:i') }}</p>
            @endif
            @if ($order->status==='submitted' && $order->proof_path)
                <form method="POST" class="space-y-3 border-t border-mist pt-3" action="{{ route('admin.webinars.orders.review',[$webinar,$order]) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="proof_version" value="{{ hash('sha256',$order->proof_path) }}">
                    <x-admin.select name="decision" label="Hasil pemeriksaan" :options="['verified'=>'Verifikasi pembayaran','rejected'=>'Tolak bukti']" required placeholder="Pilih tindakan" />
                    <x-admin.textarea name="note" label="Catatan (wajib apabila ditolak)" maxlength="2000" />
                    <button class="btn-primary">Simpan hasil verifikasi</button>
                </form>
            @endif
            @if ($order->review_note)<p class="text-sm whitespace-pre-wrap">{{ $order->review_note }}</p>@endif
        </section>
        <section class="card space-y-3">
            <h2 class="font-semibold text-lg">Paket saat pendaftaran</h2>
            @foreach ($order->items as $item)
                <div class="rounded-lg border p-3 text-sm"><strong>{{ $item['name'] }} · Rp{{ number_format($item['price'],0,',','.') }}</strong>
                    @foreach ($item['sessions'] as $s)<p class="mt-1">{{ $s['number'] }}. {{ $s['title'] }}</p>@endforeach
                </div>
            @endforeach
        </section>
        <section class="card space-y-3">
            <h2 class="font-semibold text-lg">Riwayat pesanan</h2>
            @foreach ($events as $event)<div class="border-b border-mist pb-2"><p class="font-medium">{{ $event->event }}</p><p class="text-xs text-navy/60">{{ $event->created_at?->format('d/m/Y H:i') }} · {{ $event->actor_name ?? 'Peserta' }}</p>@if ($event->note)<p class="text-sm whitespace-pre-wrap">{{ $event->note }}</p>@endif</div>@endforeach
        </section>
    </div>
</x-admin.layout>
