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
            <div class="rounded-lg bg-mist-50 p-3 space-y-2 text-sm">
                <strong>Email invoice: {{ ['not_sent'=>'Belum dikirim','sending'=>'Sedang diproses / belum terkonfirmasi','accepted'=>'Diterima server email','failed'=>'Belum terkonfirmasi'][$order->invoice_mail_status] ?? 'Belum dikirim' }}</strong>
                @if ($order->invoice_mail_from)<p>Pengirim: {{ $order->invoice_mail_from }}</p>@endif
                @if ($order->invoice_mail_sent_at)<p>Waktu: {{ $order->invoice_mail_sent_at->format('d/m/Y H:i') }} WIB</p>@endif
                @if (in_array($order->invoice_mail_status,['not_sent','failed'],true) && \App\Http\Middleware\AdminAccess::allows(auth()->user()->role,'admin.webinars.orders.invoice'))
                    <form method="POST" action="{{ route('admin.webinars.orders.invoice',[$webinar,$order]) }}" onsubmit="return confirm('Pastikan invoice belum diterima peserta sebelum mengirim kembali. Lanjutkan?')">@csrf
                        <input type="hidden" name="confirm_invoice" value="1">
                        <button class="btn-outline">Kirim invoice</button>
                    </form>
                @endif
            </div>
            <p class="text-lg font-bold">Rp{{ number_format($order->total_amount,0,',','.') }}</p>
            <p>{{ \App\Models\WebinarOrder::STATUSES[$order->status] }}</p>
            <p class="text-sm">{{ $order->payment_method['label'] }} · {{ $order->payment_method['number'] }} · {{ $order->payment_method['holder'] }}</p>
            @if ($order->proof_path && \App\Http\Middleware\AdminAccess::allows(auth()->user()->role,'admin.webinars.orders.proof'))
                <a class="btn-outline" href="{{ route('admin.webinars.orders.proof',[$webinar,$order]) }}">Unduh bukti transfer</a>
                <p class="text-xs text-navy/60">Dikirim {{ $order->proof_submitted_at?->format('d/m/Y H:i') }}</p>
            @endif
            @if ($order->status==='submitted' && $order->proof_path && \App\Http\Middleware\AdminAccess::allows(auth()->user()->role,'admin.webinars.orders.review'))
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
            @foreach ($events as $event)
                <div class="border-b border-mist pb-2">
                    <p class="font-medium">{{ $event->event }}</p>
                    <p class="text-xs text-navy/60">{{ $event->created_at?->format('d/m/Y H:i') }} · {{ $event->actor_name ?? 'Peserta' }}</p>
                    @if ($event->note)<p class="text-sm whitespace-pre-wrap">{{ $event->note }}</p>@endif
                    @if ($event->event === 'Bukti ditolak')
                        <div class="mt-2 rounded-lg bg-mist-50 p-3 text-sm space-y-2">
                            <p><strong>Email penolakan: {{ ['not_sent'=>'Belum dikirim','sending'=>'Sedang diproses / belum terkonfirmasi','accepted'=>'Diterima server email','failed'=>'Belum terkonfirmasi'][$event->rejection_mail_status] ?? 'Belum dikirim' }}</strong></p>
                            @if ($event->rejection_mail_from)<p>Pengirim: {{ $event->rejection_mail_from }}</p>@endif
                            @if ($event->rejection_mail_sent_at)<p>Waktu: {{ $event->rejection_mail_sent_at->format('d/m/Y H:i') }} WIB</p>@endif
                            @if ($order->status === 'rejected' && $event->id === $events->firstWhere('event','Bukti ditolak')?->id && in_array($event->rejection_mail_status,[null,'not_sent','failed'],true) && \App\Http\Middleware\AdminAccess::allows(auth()->user()->role,'admin.webinars.orders.rejection_email'))
                                <form method="POST" action="{{ route('admin.webinars.orders.rejection_email',[$webinar,$order,$event]) }}" onsubmit="return confirm('Pastikan peserta belum menerima email penolakan. Lanjutkan pengiriman?')">
                                    @csrf
                                    <input type="hidden" name="confirm_rejection" value="1">
                                    <button class="btn-outline">Kirim email penolakan</button>
                                </form>
                            @endif
                        </div>
                    @elseif ($event->event === 'Pembayaran diverifikasi')
                        <div class="mt-2 rounded-lg bg-mist-50 p-3 text-sm space-y-2">
                            <p><strong>Email konfirmasi pembayaran: {{ ['not_sent'=>'Belum dikirim','sending'=>'Sedang diproses / belum terkonfirmasi','accepted'=>'Diterima server email','failed'=>'Belum terkonfirmasi'][$event->confirmation_mail_status] ?? 'Belum dikirim' }}</strong></p>
                            @if ($event->confirmation_mail_from)<p>Pengirim: {{ $event->confirmation_mail_from }}</p>@endif
                            @if ($event->confirmation_mail_sent_at)<p>Waktu: {{ $event->confirmation_mail_sent_at->format('d/m/Y H:i') }} WIB</p>
                            @elseif ($event->confirmation_mail_attempted_at)<p>Percobaan terakhir: {{ $event->confirmation_mail_attempted_at->format('d/m/Y H:i') }} WIB</p>@endif
                            @if ($order->status === 'verified' && $event->id === $events->firstWhere('event','Pembayaran diverifikasi')?->id && in_array($event->confirmation_mail_status,[null,'not_sent','failed'],true) && \App\Http\Middleware\AdminAccess::allows(auth()->user()->role,'admin.webinars.orders.confirmation_email'))
                                <form method="POST" action="{{ route('admin.webinars.orders.confirmation_email',[$webinar,$order,$event]) }}" onsubmit="return confirm('Pastikan peserta belum menerima email konfirmasi pembayaran. Lanjutkan pengiriman?')">
                                    @csrf
                                    <input type="hidden" name="confirm_payment_email" value="1">
                                    <button class="btn-outline">Kirim email konfirmasi pembayaran</button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </section>
    </div>
</x-admin.layout>
