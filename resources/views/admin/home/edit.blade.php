<x-admin.layout title="Halaman Utama">
    <x-slot:actions>
        <a href="{{ route('home') }}" target="_blank" class="text-sm font-semibold text-ocean">Lihat halaman ↗</a>
    </x-slot:actions>

    <form method="POST" action="{{ route('admin.home.update') }}" enctype="multipart/form-data" class="max-w-5xl space-y-6">
        @csrf
        @method('PUT')

        <section class="card space-y-5">
            <div>
                <h2 class="text-lg">Gambar slideshow</h2>
                <p class="mt-1 text-sm text-navy/60">Tiga gambar ini berganti otomatis di sebelah kanan judul. Format JPG, PNG, atau WebP, maksimal 5 MB. Foto persegi paling pas; foto lain dipotong di tengah seperti pada pratinjau.</p>
            </div>
            <div class="grid gap-6 md:grid-cols-3">
                @foreach ($slides as $slide)
                    @php($i = $loop->iteration)
                    <div class="space-y-3" x-data="{ preview: null }">
                        <img src="{{ $slide['url'] }}" :src="preview || @js($slide['url'])" alt="Pratinjau gambar {{ $i }}" class="aspect-square w-full rounded-xl bg-mist-100 object-cover">
                        <div>
                            <label for="f-slide_{{ $i }}_file" class="form-label">Ganti gambar {{ $i }}</label>
                            <input id="f-slide_{{ $i }}_file" type="file" name="slide_{{ $i }}_file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm"
                                   @change="if (preview) URL.revokeObjectURL(preview); preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null">
                            @error("slide_{$i}_file") <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <x-admin.input :name="'slide_'.$i.'_alt'" label="Deskripsi gambar *" :value="$values['slide_'.$i.'_alt']" maxlength="150" required help="Dibaca Google dan pembaca layar." />
                        @if ($values["slide_{$i}_image"])
                            <x-admin.checkbox :name="'slide_'.$i.'_reset'" label="Kembalikan ke ilustrasi bawaan" />
                        @endif
                    </div>
                @endforeach
            </div>
            <x-admin.input name="slide_seconds" type="number" min="2" max="30" label="Lama tiap gambar (detik) *" :value="$values['slide_seconds']" required class="max-w-xs" />
        </section>

        @foreach (\App\Models\HomePage::FIELDS as $group => $fields)
            <section class="card">
                <h2 class="text-lg">{{ $group }}</h2>
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    @foreach ($fields as $key => [$label, $default, $max, $required])
                        @if ($max >= 200)
                            <x-admin.textarea :name="$key" :label="$label.($required ? ' *' : '')" :value="$values[$key]" rows="3" :maxlength="$max" :required="$required" class="sm:col-span-2" />
                        @else
                            <x-admin.input :name="$key" :label="$label.($required ? ' *' : '')" :value="$values[$key]" :maxlength="$max" :required="$required" />
                        @endif
                    @endforeach
                </div>
            </section>
        @endforeach

        <p class="text-sm text-navy/60">Kartu layanan, testimoni, dan artikel diambil dari menu masing-masing. Kolom tanpa tanda * boleh dikosongkan.</p>
        <button class="btn-primary">Simpan halaman utama</button>
    </form>
</x-admin.layout>
