@props(['status'])

@php
    $colors = [
        'baru' => 'bg-sun/25 text-navy',
        'dihubungi' => 'bg-sky/15 text-ocean',
        'sepakat' => 'bg-royal/10 text-royal',
        'berjalan' => 'bg-amber-100 text-amber-800',
        'selesai' => 'bg-green-100 text-green-800',
        'batal' => 'bg-gray-100 text-gray-500',
    ];
@endphp

<span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $colors[$status] ?? 'bg-gray-100' }}">
    {{ \App\Models\Consultation::statusLabel($status) }}
</span>
