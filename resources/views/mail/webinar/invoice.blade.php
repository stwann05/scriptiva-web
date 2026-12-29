<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="background:#f3f7fd;color:#233657;font-family:Arial,sans-serif;margin:0;padding:24px">
<div style="max-width:640px;margin:auto;background:white;border:1px solid #dbe7f4;border-radius:12px;padding:24px">
    <p style="color:#012fa7;font-weight:bold">SCRIPTIVA RESEARCH INDONESIA</p>
    <h1 style="font-size:23px">Invoice pendaftaran webinar</h1>
    <p>Halo {{ $order->name }},</p>
    <p>Terima kasih telah mendaftar {{ $classTitle }}. Berikut rincian pesanan Anda.</p>
    <p><strong>ID Pesanan:</strong> {{ $order->code }}</p>
    @foreach ($order->items as $item)
        <div style="padding:12px 0;border-top:1px solid #dbe7f4">
            <strong>{{ $item['name'] }}</strong>
            <ul style="padding-left:20px">
                @foreach ($item['sessions'] as $session)<li>Sesi {{ $session['number'] }}: {{ $session['title'] }} ({{ $session['starts_at'] }} WIB)</li>@endforeach
            </ul>
            <p>Harga paket: Rp{{ number_format($item['price'],0,',','.') }}</p>
        </div>
    @endforeach
    <p style="font-size:21px;color:#012fa7"><strong>Total bayar: Rp{{ number_format($order->total_amount,0,',','.') }}</strong></p>
    <p><strong>Metode:</strong> {{ $order->payment_method['label'] }}<br>
       <strong>Rekening:</strong> {{ $order->payment_method['number'] }}<br>
       <strong>Atas nama:</strong> {{ $order->payment_method['holder'] }}</p>
    <p><strong>Status:</strong> {{ \App\Models\WebinarOrder::STATUSES[$order->status] }}</p>
    @if ($order->status==='awaiting_payment')
        <p>Silakan transfer sesuai total bayar, lalu unggah bukti transfer menggunakan ID Pesanan dan email pendaftaran.</p>
    @elseif ($order->status==='rejected')
        <p>Silakan unggah kembali bukti transfer yang benar. Jangan transfer ulang tanpa konfirmasi admin.</p>
    @else
        <p>Tidak perlu melakukan transfer ulang. Jika ada pertanyaan, balas email ini.</p>
    @endif
    <p><a href="{{ $registrationUrl }}" style="display:inline-block;color:white;background:#012fa7;border-radius:8px;padding:12px 16px;text-decoration:none">Halaman pendaftaran dan bukti transfer</a></p>
    <p>Terima kasih,<br>Admin Webinar Scriptiva</p>
    <p style="font-size:12px;color:#64748b">Jika Anda tidak melakukan pendaftaran ini, abaikan email atau hubungi kami.</p>
</div>
</body>
</html>
