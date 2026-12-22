<x-admin.layout :title="'Konsultasi: '.$consultation->name">
    <x-slot:actions>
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
                            </div>
                        @endforeach
                    </div>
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
                <x-admin.textarea name="admin_notes" label="Catatan internal" :value="$consultation->admin_notes" rows="6" help="Hanya terlihat oleh tim admin." />
                <button class="btn-primary w-full">Simpan</button>
            </form>

            @if (\App\Http\Middleware\AdminAccess::allows(auth()->user()->role, 'admin.consultations.destroy'))
            <div class="card">
                <x-admin.delete-button :action="route('admin.consultations.destroy', $consultation)" label="Hapus konsultasi ini" confirm="Hapus data konsultasi ini secara permanen?" />
            </div>
            @endif
        </div>
    </div>
    @include('admin.consultations.contact-tools')
</x-admin.layout>
