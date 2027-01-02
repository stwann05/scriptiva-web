@props(['slides', 'seconds' => 5])

{{-- Tanpa JavaScript, gambar pertama tetap tampil. --}}
<div {{ $attributes->class('relative') }} x-data="heroSlideshow({{ count($slides) }}, {{ (int) $seconds }})"
     role="group" aria-roledescription="carousel" aria-label="Galeri Scriptiva">
    <div class="relative aspect-square overflow-hidden rounded-[var(--radius-card)] bg-white/10 shadow-[var(--shadow-card)]">
        @foreach ($slides as $slide)
            <img src="{{ $slide['url'] }}" alt="{{ $slide['alt'] }}" width="800" height="800"
                 @if ($loop->first) fetchpriority="high" @else fetchpriority="low" aria-hidden="true" @endif
                 :class="current === {{ $loop->index }} ? 'opacity-100' : 'opacity-0'"
                 :aria-hidden="current === {{ $loop->index }} ? 'false' : 'true'"
                 @class(['absolute inset-0 size-full object-cover transition-opacity duration-700 motion-reduce:transition-none', 'opacity-0' => ! $loop->first])>
        @endforeach
    </div>

    <div class="mt-4 flex items-center justify-center gap-1" x-cloak>
        @foreach ($slides as $slide)
            <button type="button" @click="show({{ $loop->index }})" class="group p-2" aria-label="Tampilkan gambar {{ $loop->iteration }}"
                    :aria-current="current === {{ $loop->index }} ? 'true' : 'false'">
                <span class="block h-2 rounded-full transition-all" :class="current === {{ $loop->index }} ? 'w-6 bg-sun' : 'w-2 bg-white/40 group-hover:bg-white/70'"></span>
            </button>
        @endforeach
        <button type="button" @click="toggle()" class="p-2 text-white/70 hover:text-white" :aria-label="playing ? 'Jeda slideshow' : 'Putar slideshow'">
            <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path x-show="playing" d="M6 5h4v14H6zM14 5h4v14h-4z"/>
                <path x-show="! playing" d="M7 4v16l13-8z"/>
            </svg>
        </button>
    </div>
</div>
