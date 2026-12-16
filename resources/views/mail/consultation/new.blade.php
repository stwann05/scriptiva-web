<x-mail::message>
# Permintaan konsultasi baru

Ada permintaan konsultasi baru dari website.

<x-mail::table>
| Data | Isi |
|:-----|:----|
| Nama | {{ $consultation->name }} |
| Email | {{ $consultation->email }} |
| WhatsApp | {{ $consultation->whatsapp }} |
| Jenjang | {{ strtoupper($consultation->level) }} |
| Layanan | {{ $consultation->service?->title ?? '-' }} |
| Institusi | {{ $consultation->institution ?: '-' }} |
| Topik | {{ $consultation->topic ?: '-' }} |
| Tenggat | {{ $consultation->deadline ?: '-' }} |
| Masuk | {{ $consultation->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }} WIB |
</x-mail::table>

**Kebutuhan:**

{{ $consultation->message }}

<x-mail::button :url="$consultation->whatsapp_link" color="success">
Balas via WhatsApp
</x-mail::button>

Balas email ini untuk langsung menjawab ke klien.

{{ config('app.name') }}
</x-mail::message>
