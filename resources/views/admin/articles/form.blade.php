@php($editing = $article->exists)

<x-admin.layout :title="$editing ? 'Edit artikel' : 'Artikel baru'">
    <x-slot:actions>
        <a href="{{ route('admin.articles.index') }}" class="text-sm font-semibold text-ocean">← Semua artikel</a>
    </x-slot:actions>

    <form method="POST" enctype="multipart/form-data"
          action="{{ $editing ? route('admin.articles.update', $article) : route('admin.articles.store') }}"
          class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="card space-y-5 lg:col-span-2">
            <x-admin.input name="title" label="Judul *" :value="$article->title" required />
            <x-admin.input name="slug" label="Slug (alamat URL)" :value="$article->slug" help="Kosongkan agar dibuat otomatis dari judul. Contoh: uji-normalitas-spss" />
            <x-admin.textarea name="excerpt" label="Ringkasan *" :value="$article->excerpt" rows="2" help="Maks. 300 karakter. Tampil di kartu artikel dan hasil pencarian." required />
            <x-admin.textarea name="body" label="Isi artikel (HTML) *" :value="$article->body" rows="20" class="font-mono" required
                help="Gunakan tag HTML: <h2>Subjudul</h2>, <p>Paragraf</p>, <ul><li>Poin</li></ul>, <strong>tebal</strong>, <a href=&quot;…&quot;>tautan</a>." />
        </div>

        <div class="space-y-6">
            <div class="card space-y-4">
                <h2 class="text-base">Publikasi</h2>
                <x-admin.input name="published_at" type="datetime-local" label="Tanggal terbit" :value="$article->published_at?->format('Y-m-d\TH:i')" help="Kosongkan = disimpan sebagai draf. Tanggal di masa depan = terjadwal." />
                <x-admin.select name="category" label="Kategori *" :options="\App\Models\Article::CATEGORIES" :value="$article->category" />
                <x-admin.input name="reading_minutes" type="number" min="1" label="Lama baca (menit)" :value="$article->reading_minutes" />
                <button class="btn-primary w-full">{{ $editing ? 'Simpan perubahan' : 'Simpan artikel' }}</button>
            </div>

            <div class="card space-y-4">
                <h2 class="text-base">Gambar sampul</h2>
                @if ($article->cover_image)
                    <img src="{{ asset('storage/'.$article->cover_image) }}" alt="" class="w-full rounded-xl">
                    <x-admin.checkbox name="remove_cover" label="Hapus gambar sampul" />
                @endif
                <input type="file" name="cover" accept="image/*" class="block w-full text-sm">
                <p class="text-xs text-navy/50">JPG/PNG/WebP, maks. 2 MB. Rasio 16:9 disarankan.</p>
            </div>

            <div class="card space-y-4">
                <h2 class="text-base">SEO</h2>
                <x-admin.input name="meta_title" label="Meta title" :value="$article->meta_title" help="Opsional, maks. 70 karakter. Kosong = pakai judul." />
                <x-admin.textarea name="meta_description" label="Meta description" :value="$article->meta_description" rows="3" help="Opsional. Kosong = pakai ringkasan." />
            </div>
        </div>
    </form>

    @if ($editing)
        <div class="mt-6">
            <x-admin.delete-button :action="route('admin.articles.destroy', $article)" label="Hapus artikel ini" confirm="Hapus artikel ini secara permanen?" />
        </div>
    @endif
</x-admin.layout>
