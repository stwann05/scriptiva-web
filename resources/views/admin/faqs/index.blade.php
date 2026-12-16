<x-admin.layout title="FAQ">
    <x-slot:actions>
        <a href="{{ route('admin.faqs.create') }}" class="btn-primary !py-2 text-xs">+ Pertanyaan baru</a>
    </x-slot:actions>

    <div class="space-y-8">
        @forelse ($faqs as $category => $items)
            <div>
                <h2 class="text-base">{{ \App\Models\Faq::CATEGORIES[$category] ?? ucfirst($category) }}</h2>
                <div class="card mt-3 divide-y divide-mist/40 !p-0">
                    @foreach ($items as $faq)
                        <div class="flex items-start gap-4 px-5 py-4">
                            <span class="mt-0.5 w-6 shrink-0 text-xs text-navy/40">#{{ $faq->sort_order }}</span>
                            <div class="flex-1">
                                <p class="font-semibold">{{ $faq->question }}</p>
                                <p class="mt-1 line-clamp-2 text-sm text-navy/60">{{ $faq->answer }}</p>
                            </div>
                            <a href="{{ route('admin.faqs.edit', $faq) }}" class="text-sm font-semibold text-ocean">Edit</a>
                            <x-admin.delete-button :action="route('admin.faqs.destroy', $faq)" />
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <p class="text-navy/50">Belum ada FAQ.</p>
        @endforelse
    </div>
</x-admin.layout>
