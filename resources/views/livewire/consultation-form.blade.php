<div>
    @if ($sent)
        <div class="rounded-2xl bg-mist-50 p-6 text-center" role="status">
            <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-sky/15 text-ocean"><x-icon name="check" class="size-7" /></span>
            <p class="mt-4 font-heading text-lg font-semibold">Terima kasih! Permintaan Anda sudah kami terima.</p>
            <p class="mt-1 text-navy/70">Email konfirmasi telah dikirim. Tim kami akan menghubungi Anda segera.</p>
            <button type="button" wire:click="$set('sent', false)" class="btn-outline mt-5">Kirim permintaan lain</button>
        </div>
    @else
        <form wire:submit="submit" class="space-y-4" novalidate>
            {{-- Honeypot --}}
            <div class="hidden" aria-hidden="true">
                <label>Website <input type="text" wire:model="website" tabindex="-1" autocomplete="off"></label>
            </div>

            @error('form') <p class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p> @enderror

            <div @class(['grid gap-4', 'sm:grid-cols-2' => ! $compact])>
                <div>
                    <label for="cf-name" class="form-label">Nama lengkap *</label>
                    <input id="cf-name" type="text" wire:model.blur="name" class="form-input" autocomplete="name">
                    @error('name') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="cf-email" class="form-label">Email *</label>
                    <input id="cf-email" type="email" wire:model.blur="email" class="form-input" autocomplete="email">
                    @error('email') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="cf-wa" class="form-label">Nomor WhatsApp *</label>
                    <input id="cf-wa" type="tel" wire:model.blur="whatsapp" class="form-input" placeholder="0812xxxxxxxx" autocomplete="tel">
                    @error('whatsapp') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="cf-level" class="form-label">Jenjang *</label>
                    <select id="cf-level" wire:model.live="level" class="form-input">
                        <option value="">Pilih jenjang</option>
                        @foreach ($levels as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('level') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                @unless ($compact)
                    <div>
                        <label for="cf-service" class="form-label">Layanan</label>
                        <select id="cf-service" wire:model="service_id" class="form-input">
                            <option value="">Belum tahu / konsultasikan</option>
                            @foreach ($services as $s)
                                <option value="{{ $s->id }}">{{ $s->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="cf-inst" class="form-label">Kampus / institusi</label>
                        <input id="cf-inst" type="text" wire:model="institution" class="form-input">
                    </div>
                    <div>
                        <label for="cf-topic" class="form-label">Topik / judul sementara</label>
                        <input id="cf-topic" type="text" wire:model="topic" class="form-input">
                    </div>
                    <div>
                        <label for="cf-deadline" class="form-label">Tenggat</label>
                        <input id="cf-deadline" type="text" wire:model="deadline" class="form-input" placeholder="mis. sidang akhir Maret">
                    </div>
                @endunless
            </div>

            <div>
                <label for="cf-message" class="form-label">Ceritakan kebutuhan Anda *</label>
                <textarea id="cf-message" rows="{{ $compact ? 3 : 5 }}" wire:model.blur="message" class="form-input" placeholder="Tahap penelitian saat ini, kendala, dan bantuan yang dibutuhkan."></textarea>
                @error('message') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="flex items-start gap-3 text-sm text-navy/75">
                    <input type="checkbox" wire:model="consent" class="mt-1 size-4 rounded border-mist text-royal">
                    <span>Saya menyetujui <a href="{{ route('privacy') }}" target="_blank" class="text-ocean underline">Kebijakan Privasi</a> Scriptiva.</span>
                </label>
                @error('consent') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="submit">Kirim permintaan konsultasi</span>
                <span wire:loading wire:target="submit">Mengirim…</span>
            </button>
        </form>
    @endif
</div>
