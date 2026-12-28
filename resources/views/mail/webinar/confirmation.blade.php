<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Pembelian berhasil</title></head>
<body style="background:#f3f7fd;color:#233657;font-family:Arial,sans-serif;margin:0;padding:16px">
<div style="max-width:600px;margin:auto;background:#ffffff;border:1px solid #dbe7f4;border-radius:12px;padding:24px">
    <p style="color:#012fa7;font-weight:bold">SCRIPTIVA RESEARCH INDONESIA</p>
    <div style="background:#edf8f0;color:#17643a;border:1px solid #cfe9d5;border-radius:8px;padding:14px">
        <h1 style="font-size:23px;margin:0 0 8px">Pembelian berhasil!</h1>
        <p style="margin:0">Pembayaran terverifikasi</p>
    </div>
    <p>Halo {{ $order->name }},</p>
    <p>Terima kasih telah mendaftar {{ $classTitle }}. Admin telah memverifikasi pembayaran Anda. Pembelian paket webinar Anda berhasil dan pendaftaran telah dikonfirmasi.</p>
    <p><strong>ID Pesanan:</strong> {{ $order->code }}</p>
    @foreach ($order->items as $item)
        <div style="padding:12px 0;border-top:1px solid #dbe7f4">
            <strong>{{ $item['name'] }}</strong>
            <ul style="padding-left:20px">
                @foreach ($item['sessions'] as $session)
                    <li>Sesi {{ $session['number'] }}: {{ $session['title'] }} ({{ $session['starts_at'] }} WIB)</li>
                @endforeach
            </ul>
            <p>Harga paket: Rp{{ number_format($item['price'],0,',','.') }}</p>
        </div>
    @endforeach
    <div style="padding:14px;background:#f3f7fd;border-radius:8px">
        <p style="margin:0;font-size:20px"><strong>Total pembayaran: Rp{{ number_format($order->total_amount,0,',','.') }}</strong></p>
        <p><strong>Metode:</strong> {{ $order->payment_method['label'] }}</p>
        <p style="margin-bottom:0"><strong>Status:</strong> Terverifikasi</p>
    </div>
    <p>Simpan email ini sebagai konfirmasi pembelian. Anda tidak perlu melakukan transfer atau mengunggah bukti pembayaran lagi.</p>
    <p>Jika memiliki pertanyaan terkait pelaksanaan kelas, silakan balas email ini untuk menghubungi admin webinar.</p>
    <p>Terima kasih,<br>Admin Webinar Scriptiva</p>
</div>
</body>
</html>
