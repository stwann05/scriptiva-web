Pembelian berhasil!
Pembayaran terverifikasi.

Halo {!! $order->name !!},

Terima kasih telah mendaftar {!! $classTitle !!}. Admin telah memverifikasi pembayaran Anda. Pembelian paket webinar Anda berhasil dan pendaftaran telah dikonfirmasi.

ID Pesanan: {!! $order->code !!}
@foreach ($order->items as $item)
Paket: {!! $item['name'] !!}
@foreach ($item['sessions'] as $session)
Sesi {!! $session['number'] !!}: {!! $session['title'] !!} ({!! $session['starts_at'] !!} WIB)
@endforeach
Harga paket: Rp{{ number_format($item['price'],0,',','.') }}
@endforeach
Total pembayaran: Rp{{ number_format($order->total_amount,0,',','.') }}
Metode: {!! $order->payment_method['label'] !!}
Status: Terverifikasi

Simpan email ini sebagai konfirmasi pembelian. Anda tidak perlu melakukan transfer atau mengunggah bukti pembayaran lagi.

Jika memiliki pertanyaan terkait pelaksanaan kelas, silakan balas email ini untuk menghubungi admin webinar.

Terima kasih,
Admin Webinar Scriptiva
