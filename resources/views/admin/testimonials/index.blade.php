<x-admin.layout title="Testimoni">
    <x-slot:actions>
        <a href="{{ route('admin.testimonials.create') }}" class="btn-primary !py-2 text-xs">+ Testimoni baru</a>
    </x-slot:actions>

    <p class="text-sm text-navy/60">Testimoni hanya tampil di website jika kolom <b>izin klien</b> dicentang. Testimoni "unggulan" tampil di Beranda (maks. 3).</p>

    <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($testimonials as $t)
            <div class="card flex flex-col">
                <div class="flex flex-wrap gap-2">
                    @if ($t->has_consent)
                        <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-semibold text-green-800">Tampil</span>
                    @else
                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-500">Belum ada izin</span>
                    @endif
                    @if ($t->is_featured)
                        <span class="rounded-full bg-sun/25 px-2.5 py-0.5 text-xs font-semibold">Unggulan</span>
                    @endif
                    <span class="ml-auto text-sm text-sun">{{ str_repeat('★', $t->rating) }}</span>
                </div>
                <p class="mt-3 flex-1 text-sm text-navy/80">“{{ $t->quote }}”</p>
                <p class="mt-3 text-sm font-semibold">{{ $t->name }}</p>
                <p class="text-xs text-navy/60">{{ $t->role }}{{ $t->institution ? ' · '.$t->institution : '' }}</p>
                <div class="mt-4 flex items-center justify-between border-t border-mist/40 pt-3">
                    <a href="{{ route('admin.testimonials.edit', $t) }}" class="text-sm font-semibold text-ocean">Edit</a>
                    <x-admin.delete-button :action="route('admin.testimonials.destroy', $t)" />
                </div>
            </div>
        @empty
            <p class="text-navy/50">Belum ada testimoni.</p>
        @endforelse
    </div>

    <div class="mt-6">{{ $testimonials->links() }}</div>
</x-admin.layout>
