{{-- Item FAQ buka-tutup dengan Alpine.js --}}
<div x-data="{ open: false }" class="rounded-2xl border border-mist/60 bg-white">
    <h3 class="text-base">
        <button type="button" @click="open = ! open" :aria-expanded="open"
                class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left font-heading font-semibold">
            <span>{{ $faq->question }}</span>
            <x-icon name="chevron-down" class="size-5 shrink-0 text-ocean transition" ::class="open && 'rotate-180'" />
        </button>
    </h3>
    <div x-show="open" x-collapse x-cloak>
        <p class="px-5 pb-5 text-navy/75">{{ $faq->answer }}</p>
    </div>
</div>
