<x-admin.layout :title="'Konsultasi: '.$consultation->name">
    <x-slot:actions>
        @if (\App\Http\Middleware\AdminAccess::allows(auth()->user()->role,'admin.projects.index'))
            @php($linkedProject = \App\Models\Project::visibleTo(auth()->user())->where('consultation_id',$consultation->id)->first())
            @if ($linkedProject)
                <a href="{{ route('admin.projects.show',$linkedProject) }}" class="btn-outline !py-2 text-xs">Lihat proyek</a>
            @elseif (\App\Models\Project::manages(auth()->user()) && in_array($consultation->status,\App\Models\Project::ELIGIBLE_CLIENT_STATUSES,true))
                <a href="{{ route('admin.projects.create',['consultation'=>$consultation->id]) }}" class="btn-primary !py-2 text-xs">Buat proyek</a>
            @endif
        @endif
        @if (\App\Http\Middleware\AdminAccess::allows(auth()->user()->role, 'admin.consultations.edit'))
            <a href="{{ route('admin.consultations.edit', $consultation) }}" class="btn-outline !py-2 text-xs">Edit klien</a>
        @endif
        <a href="{{ route('admin.consultations.index') }}" class="text-sm font-semibold text-ocean">← Kembali</a>
    </x-slot:actions>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="flex flex-wrap items-center gap-3">
                <x-admin.status-badge :status="$consultation->status" />
                <span class="text-sm text-navy/60">Masuk {{ $consultation->created_at->format('d/m/Y H:i') }} WIB</span>
            </div>

            <dl class="mt-6 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                @foreach ([
                    'Nama' => $consultation->name,
                    'Email' => $consultation->email,
                    'WhatsApp' => $consultation->whatsapp,
                    'Kampus / institusi' => $consultation->institution,
                    'Jenjang' => \App\Models\Consultation::LEVELS[$consultation->level] ?? $consultation->level,
                    'Layanan' => $consultation->service?->title,
                    'Topik' => $consultation->topic,
                    'Tenggat' => $consultation->deadline,
                ] as $label => $value)
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-navy/50">{{ $label }}</dt>
                        <dd class="mt-0.5">{{ $value ?: '—' }}</dd>
                    </div>
                @endforeach
            </dl>

            <h2 class="mt-8 text-base">Kebutuhan</h2>
            <p class="mt-2 whitespace-pre-line rounded-xl bg-mist-50 p-4 text-sm">{{ $consultation->message ?: 'Belum dicatat.' }}</p>

            <div class="mt-8">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base">Dokumen klien</h2>
                    <span class="text-xs text-navy/60">{{ $consultation->attachments->count() }} file</span>
                </div>
                @if ($consultation->attachments->isEmpty())
                    <p class="mt-2 rounded-xl bg-mist-50 p-4 text-sm text-navy/60">Belum ada dokumen klien.</p>
                @else
                    <div class="mt-3 divide-y divide-mist/60 rounded-xl border border-mist/60">
                        @foreach ($consultation->attachments as $attachment)
                            <div class="flex flex-wrap items-center justify-between gap-3 p-3 sm:p-4">
                                <div class="min-w-0 flex-1">
                                    <p class="break-all text-sm font-semibold text-navy">{{ $attachment->original_name }}</p>
                                    <p class="mt-1 text-xs text-navy/60">{{ number_format($attachment->size / 1024, 1, ',', '.') }} KB</p>
                                </div>
                                <a href="{{ route('admin.consultations.attachments.download', [$consultation, $attachment]) }}"
                                    class="btn-outline !py-2 text-xs">Unduh</a>
                                @if (\App\Http\Middleware\AdminAccess::allows(auth()->user()->role, 'admin.consultations.attachments.update'))
                                    <details class="w-full text-sm">
                                        <summary class="cursor-pointer font-semibold text-ocean">Ganti dokumen</summary>
                                        <form method="POST" action="{{ route('admin.consultations.attachments.update', [$consultation, $attachment]) }}" enctype="multipart/form-data" class="mt-2 flex flex-wrap gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <input type="file" name="attachment" accept=".pdf,.docx,.xlsx" required aria-label="Dokumen pengganti {{ $attachment->original_name }}" class="form-input">
                                            <button class="btn-outline !py-2 text-xs">Ganti</button>
                                        </form>
                                    </details>
                                @endif
                                @if (\App\Http\Middleware\AdminAccess::allows(auth()->user()->role, 'admin.consultations.attachments.destroy'))
                                    <x-admin.delete-button :action="route('admin.consultations.attachments.destroy', [$consultation, $attachment])" label="Hapus dokumen" confirm="Hapus dokumen ini secara permanen?" />
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
                @if (\App\Http\Middleware\AdminAccess::allows(auth()->user()->role, 'admin.consultations.attachments.store') && $consultation->attachments->count() < 10)
                    <form method="POST" action="{{ route('admin.consultations.attachments.store', $consultation) }}" enctype="multipart/form-data" class="mt-4 space-y-2 rounded-xl border border-mist p-3">
                        @csrf
                        <label for="new-attachments" class="form-label">Tambah dokumen</label>
                        <input id="new-attachments" name="attachments[]" type="file" multiple required accept=".pdf,.docx,.xlsx" class="form-input">
                        <p class="text-xs text-navy/60">Tersedia {{ 10 - $consultation->attachments->count() }} slot. Maksimal 10 MB per dokumen.</p>
                        <button class="btn-outline !py-2 text-xs">Unggah</button>
                    </form>
                @endif
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ $consultation->whatsapp_link }}?text={{ rawurlencode('Halo '.$consultation->name.', kami dari Scriptiva menindaklanjuti permintaan konsultasi Anda.') }}" target="_blank" class="btn !bg-[#25D366] text-white">Chat WhatsApp</a>
                @if (filter_var($consultation->email, FILTER_VALIDATE_EMAIL))
                    <a href="mailto:{{ $consultation->email }}?subject={{ rawurlencode('Konsultasi Scriptiva') }}" class="btn-outline">Kirim email</a>
                @endif
            </div>

            <p class="mt-6 text-xs text-navy/40">
                Persetujuan privasi: {{ $consultation->consented_at?->format('d/m/Y H:i') ?? '—' }} · Halaman asal: {{ $consultation->source === 'whatsapp' ? 'WhatsApp (input admin)' : ($consultation->source ?: '—') }}
            </p>
        </div>

        <div class="space-y-6">
            <form method="POST" action="{{ route('admin.consultations.update', $consultation) }}" class="card space-y-4">
                @csrf
                @method('PUT')
                <h2 class="text-base">Tindak lanjut</h2>
                <x-admin.select name="status" label="Ubah status" :options="$statuses" placeholder="Tidak mengubah status" />
                @if (empty($statuses))
                    <p class="text-xs text-navy/60">Tidak ada tahapan berikutnya yang dapat dipilih oleh role Anda.</p>
                @endif
                @if ($consultation->admin_notes)
                    <div class="rounded-xl bg-mist-50 p-3 text-sm">
                        <p class="font-semibold">Catatan terakhir</p>
                        <p class="mt-1 whitespace-pre-wrap">{{ $consultation->admin_notes }}</p>
                    </div>
                @endif
                <x-admin.textarea name="admin_notes" label="Tambahkan catatan internal" rows="4" maxlength="5000" help="Catatan sebelumnya tetap tersimpan di riwayat." />
                <button class="btn-primary w-full">Simpan</button>
            </form>

            @if (\App\Http\Middleware\AdminAccess::allows(auth()->user()->role, 'admin.consultations.destroy'))
            <div class="card">
                <x-admin.delete-button :action="route('admin.consultations.destroy', $consultation)" label="Arsipkan konsultasi" confirm="Arsipkan konsultasi ini? Data dan dokumen tetap dapat dipulihkan." />
            </div>
            @endif
        </div>
    </div>
    <section class="card mt-6">
        <h2 class="text-lg">Riwayat klien</h2>
        <div class="mt-3 divide-y divide-mist/60">
            @forelse ($histories as $entry)
                <article class="py-4 text-sm">
                    <div class="flex flex-wrap justify-between gap-2">
                        <p class="font-semibold">{{ match($entry->event) {
                            'created' => 'Klien dibuat',
                            'legacy_snapshot' => 'Snapshot data lama saat migrasi',
                            'status_changed' => 'Status berubah',
                            'note_added' => 'Catatan tindak lanjut',
                            'identity_updated' => 'Identitas diperbarui',
                            'attachments_added' => 'Dokumen ditambahkan',
                            'attachment_replaced' => 'Dokumen diganti',
                            'attachment_removed' => 'Dokumen dihapus',
                            'archived' => 'Klien diarsipkan',
                            'restored' => 'Klien dipulihkan',
                            default => $entry->event,
                        } }}</p>
                        <span class="text-xs text-navy/60">{{ $entry->created_at->format('d/m/Y H:i') }} · {{ $entry->actor_name ?: 'Sistem / tidak diketahui' }}</span>
                    </div>
                    @if ($entry->to_status)
                        <p class="mt-1">{{ $entry->from_status ? \App\Models\Consultation::statusLabel($entry->from_status).' → ' : '' }}{{ \App\Models\Consultation::statusLabel($entry->to_status) }}</p>
                    @endif
                    @if ($entry->note)
                        <p class="mt-1 whitespace-pre-wrap break-words">{{ $entry->note }}</p>
                    @endif
                </article>
            @empty
                <p class="py-4 text-sm text-navy/60">Belum ada riwayat.</p>
            @endforelse
        </div>
        {{ $histories->links() }}
    </section>
    @include('admin.consultations.contact-tools')
</x-admin.layout>
