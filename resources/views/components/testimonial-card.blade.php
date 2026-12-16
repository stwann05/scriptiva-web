@props(['testimonial'])

<figure class="card flex h-full flex-col">
    <div class="flex gap-0.5 text-sun" aria-label="Rating {{ $testimonial->rating }} dari 5">
        @for ($i = 0; $i < $testimonial->rating; $i++)
            <x-icon name="star" class="size-4 fill-sun" />
        @endfor
    </div>
    <blockquote class="mt-4 flex-1 text-navy/80">“{{ $testimonial->quote }}”</blockquote>
    <figcaption class="mt-6 flex items-center gap-3">
        <span class="flex size-10 items-center justify-center rounded-full bg-mist-100 font-heading text-sm font-bold text-royal">
            {{ \Illuminate\Support\Str::of($testimonial->name)->replace(['.', ' '], '')->substr(0, 2) }}
        </span>
        <span>
            <span class="block font-heading text-sm font-semibold">{{ $testimonial->name }}</span>
            <span class="block text-sm text-navy/60">{{ $testimonial->role }}{{ $testimonial->institution ? ' · '.$testimonial->institution : '' }}</span>
        </span>
    </figcaption>
</figure>
