Halo {{ $order->name }},

Admin telah memeriksa bukti pembayaran yang Anda unggah untuk {{ $classTitle }}. Bukti tersebut belum dapat kami verifikasi.

ID Pesanan: {{ $order->code }}
Nominal pesanan: Rp{{ number_format($order->total_amount,0,',','.') }}
Alasan penolakan: {{ $reason }}

Silakan periksa status terbaru dan unggah kembali bukti transfer yang benar menggunakan ID Pesanan dan email pendaftaran Anda. Jangan melakukan transfer ulang tanpa konfirmasi admin.

Halaman pendaftaran: {{ $registrationUrl }}

Jika memerlukan bantuan, silakan balas email ini.

Terima kasih,
Admin Webinar Scriptiva
