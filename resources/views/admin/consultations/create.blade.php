<x-admin.layout title="Tambah klien WhatsApp">
    <x-slot:actions>
        <a href="{{ route('admin.consultations.index') }}" class="text-sm font-semibold text-ocean">Kembali</a>
    </x-slot:actions>

    <div class="grid gap-6 xl:grid-cols-5">
        <form method="POST" action="{{ route('admin.consultations.store') }}" enctype="multipart/form-data" class="card space-y-5 xl:col-span-3">
            @csrf
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg">Input manual</h2>
                <x-admin.status-badge status="baru" />
            </div>
            <p class="text-sm text-navy/70">Isi nama dan nomor WhatsApp klien. Detail lain dapat dikosongkan jika belum diketahui.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.input name="name" label="Nama klien *" required maxlength="100" />
                <x-admin.input name="whatsapp" label="Nomor WhatsApp *" type="tel" required maxlength="30" placeholder="081234567890" />
                <x-admin.input name="email" label="Email" type="email" maxlength="150" />
                <x-admin.select name="level" label="Jenjang" :options="$levels" placeholder="Belum diketahui" />
                <x-admin.input name="institution" label="Kampus / institusi" maxlength="150" />
                <x-admin.select name="service_id" label="Layanan" :options="$services->pluck('title', 'id')->all()" placeholder="Belum diketahui" />
                <x-admin.input name="topic" label="Topik" maxlength="200" />
                <x-admin.input name="deadline" label="Tenggat" maxlength="100" />
            </div>
            <x-admin.textarea name="message" label="Kebutuhan klien" rows="4" maxlength="3000" />
            <x-admin.textarea name="admin_notes" label="Catatan internal" rows="3" maxlength="5000" />
            @if (\App\Http\Middleware\AdminAccess::allows(auth()->user()->role,'admin.consultations.attachments.store'))
            <div x-data="{ files: [] }" class="rounded-xl border border-mist bg-mist-50 p-4">
                <label for="client-attachments" class="form-label">Dokumen klien (opsional)</label>
                <input id="client-attachments" name="attachments[]" type="file" multiple
                    accept=".docx,.xlsx,.pdf" class="form-input"
                    aria-describedby="attachment-help"
                    @change="files = Array.from($event.target.files).map(file => file.name)">
                <p id="attachment-help" class="mt-2 text-xs text-navy/70">Pilih beberapa PDF, DOCX, atau XLSX sekaligus. Maksimal 10 dokumen, masing-masing 10 MB.</p>
                <p x-show="files.length > 0" x-text="files.length + ' dokumen dipilih'" class="mt-3 text-sm font-semibold text-royal" x-cloak></p>
                <ul x-show="files.length > 0" class="mt-2 list-disc space-y-1 pl-5 text-sm text-navy/80" x-cloak>
                    <template x-for="(filename, index) in files" :key="index">
                        <li class="break-all" x-text="filename"></li>
                    </template>
                </ul>
                @error('attachments')
                    <p class="form-error">{{ $message }}</p>
                @enderror
                @foreach ($errors->get('attachments.*') as $messages)
                    @foreach ($messages as $message)
                        <p class="form-error">{{ $message }}</p>
                    @endforeach
                @endforeach
            </div>
            @endif
            <p class="text-xs text-navy/60">Sumber: WhatsApp. Data disimpan tanpa mengirim email atau pesan otomatis kepada klien.</p>
            @if ($errors->has('whatsapp'))
                <x-admin.checkbox name="confirm_duplicate" label="Saya telah memeriksa dan mengizinkan nomor WhatsApp yang sama." :use-old="false" />
                <p class="text-xs text-navy/60">Jika memilih dokumen sebelum validasi, pilih kembali dokumen tersebut.</p>
            @endif
            <button class="btn-primary" type="submit">Simpan klien</button>
        </form>

        <div class="space-y-6 xl:col-span-2">
            <form method="POST" action="{{ route('admin.consultations.import') }}" enctype="multipart/form-data" class="card space-y-4">
                @csrf
                <h2 class="text-lg">Impor massal</h2>
                <p class="text-sm text-navy/70">Gunakan template CSV di Excel, lalu simpan sebagai CSV UTF-8. Maksimal 500 klien dan 2 MB per file.</p>
                <a href="{{ route('admin.consultations.template') }}" class="btn-outline w-full">Unduh template CSV</a>
                <div>
                    <label for="import-file" class="form-label">File CSV *</label>
                    <input id="import-file" class="form-input" type="file" name="file" accept=".csv,text/csv" required>
                    @error('file') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <p class="text-xs text-navy/60">Kolom nama dan whatsapp wajib. Format jenjang: s1, s2, s3, lainnya. Semua klien baru berstatus Baru. Jika ada baris tidak valid, seluruh file ditolak.</p>
                @if ($errors->has('file'))
                    <x-admin.checkbox name="confirm_import_duplicates" label="Saya telah memeriksa CSV dan mengizinkan nomor WhatsApp berulang." :use-old="false" />
                    <p class="text-xs text-navy/60">Pilih kembali file CSV yang ingin diimpor.</p>
                @endif
                <button class="btn-primary w-full" type="submit">Impor klien</button>
            </form>
            <div class="card space-y-3">
                <h2 class="text-base">Kode layanan di CSV</h2>
                <dl class="space-y-2 text-sm">
                    @foreach ($services as $service)
                        <div>
                            <dt class="font-medium">{{ $service->title }}</dt>
                            <dd class="break-all text-navy/60">{{ $service->slug }}</dd>
                        </div>
                    @endforeach
                </dl>
                <p class="text-xs text-navy/60">Kolom layanan boleh kosong jika belum diketahui.</p>
            </div>
        </div>
    </div>
</x-admin.layout>
