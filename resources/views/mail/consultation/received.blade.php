<x-mail::message>
# Halo, {{ $consultation->name }}

Terima kasih telah menghubungi **{{ config('scriptiva.company.name') }}**. Permintaan konsultasi Anda sudah kami terima dan akan ditinjau oleh konsultan kami.

Kami akan menghubungi Anda melalui WhatsApp **{{ $consultation->whatsapp }}** atau email ini dalam 1×24 jam kerja.

**Ringkasan permintaan:**

> {{ \Illuminate\Support\Str::limit($consultation->message, 400) }}

<x-mail::button :url="whatsapp_url('Halo Scriptiva, saya '.$consultation->name.' sudah mengisi formulir konsultasi.')">
Chat WhatsApp Scriptiva
</x-mail::button>

Data Anda kami jaga sesuai [Kebijakan Privasi]({{ route('privacy') }}).

Salam hangat,<br>
Tim Scriptiva
</x-mail::message>
