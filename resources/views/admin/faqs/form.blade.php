@php($editing = $faq->exists)

<x-admin.layout :title="$editing ? 'Edit FAQ' : 'Pertanyaan baru'">
    <x-slot:actions>
        <a href="{{ route('admin.faqs.index') }}" class="text-sm font-semibold text-ocean">← Semua FAQ</a>
    </x-slot:actions>

    <form method="POST" action="{{ $editing ? route('admin.faqs.update', $faq) : route('admin.faqs.store') }}" class="card max-w-2xl space-y-5">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid gap-4 sm:grid-cols-3">
            <x-admin.select name="category" label="Kategori *" :options="\App\Models\Faq::CATEGORIES" :value="$faq->category" class="sm:col-span-2" />
            <x-admin.input name="sort_order" type="number" min="0" label="Urutan" :value="$faq->sort_order ?? 0" />
        </div>
        <x-admin.input name="question" label="Pertanyaan *" :value="$faq->question" required />
        <x-admin.textarea name="answer" label="Jawaban *" :value="$faq->answer" rows="5" required />

        <button class="btn-primary">{{ $editing ? 'Simpan perubahan' : 'Simpan FAQ' }}</button>
    </form>
</x-admin.layout>
