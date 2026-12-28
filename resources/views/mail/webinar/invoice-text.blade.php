Halo {{ $order->name }},

Terima kasih telah mendaftar {{ $classTitle }}.
ID Pesanan: {{ $order->code }}
@foreach ($order->items as $item)
Paket: {{ $item['name'] }}
@foreach ($item['sessions'] as $session)
Sesi {{ $session['number'] }}: {{ $session['title'] }} ({{ $session['starts_at'] }} WIB)
@endforeach
Harga paket: Rp{{ number_format($item['price'],0,',','.') }}
@endforeach
Total bayar: Rp{{ number_format($order->total_amount,0,',','.') }}
Metode: {{ $order->payment_method['label'] }}
Rekening: {{ $order->payment_method['number'] }} a.n. {{ $order->payment_method['holder'] }}
Status: {{ \App\Models\WebinarOrder::STATUSES[$order->status] }}
@if ($order->status==='awaiting_payment')
Silakan transfer sesuai total bayar, lalu unggah bukti transfer menggunakan ID Pesanan dan email pendaftaran.
@elseif ($order->status==='rejected')
Silakan unggah kembali bukti transfer yang benar. Jangan transfer ulang tanpa konfirmasi admin.
@else
Tidak perlu melakukan transfer ulang.
@endif
Halaman pendaftaran: {{ $registrationUrl }}

Terima kasih,
Admin Webinar Scriptiva
