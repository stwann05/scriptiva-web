<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><title>Bukti pembayaran ditolak</title></head>
<body style="font-family:Arial,sans-serif;color:#203552;line-height:1.6">
    <h2>Bukti pembayaran ditolak</h2>
    <p>Halo {{ $order->name }},</p>
    <p>Admin telah memeriksa bukti pembayaran yang Anda unggah untuk {{ $classTitle }}. Bukti tersebut belum dapat kami verifikasi.</p>
    <p><strong>ID Pesanan:</strong> {{ $order->code }}<br>
        <strong>Nominal pesanan:</strong> Rp{{ number_format($order->total_amount,0,',','.') }}</p>
    <p><strong>Alasan penolakan:</strong></p>
    <p style="white-space:pre-wrap">{{ $reason }}</p>
    <p>Silakan periksa status terbaru dan unggah kembali bukti transfer yang benar menggunakan ID Pesanan dan email pendaftaran Anda. Jangan melakukan transfer ulang tanpa konfirmasi admin.</p>
    <p><a href="{{ $registrationUrl }}">Periksa pesanan dan unggah ulang bukti pembayaran</a></p>
    <p>Jika memerlukan bantuan, silakan balas email ini.</p>
    <p>Terima kasih,<br>Admin Webinar Scriptiva</p>
</body>
</html>
