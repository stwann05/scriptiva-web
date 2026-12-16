@props(['eyebrow' => null, 'title', 'lead' => null, 'center' => true])

<div {{ $attributes->class(['max-w-2xl', 'mx-auto text-center' => $center]) }}>
    @if ($eyebrow)
        <p class="eyebrow">{{ $eyebrow }}</p>
    @endif
    <h2 class="mt-2 text-3xl sm:text-4xl">{{ $title }}</h2>
    @if ($lead)
        <p class="mt-4 text-lg text-navy/70">{{ $lead }}</p>
    @endif
</div>
