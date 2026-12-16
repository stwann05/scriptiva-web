<div class="grid gap-6 rounded-[var(--radius-card)] bg-white p-6 shadow-[var(--shadow-card)] sm:p-8 lg:grid-cols-5">
    <div class="space-y-5 lg:col-span-3">
        <div>
            <label for="ce-service" class="form-label">Layanan</label>
            <select id="ce-service" wire:model.live="service" class="form-input">
                @foreach ($services as $slug => $title)
                    <option value="{{ $slug }}">{{ $title }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <span class="form-label">Jenjang</span>
            <div class="flex flex-wrap gap-2">
                @foreach ($this->availableLevels as $key => $label)
                    <label @class(['cursor-pointer rounded-full border px-4 py-2 text-sm', 'border-royal bg-royal text-white' => $level === $key, 'border-mist' => $level !== $key])>
                        <input type="radio" wire:model.live="level" value="{{ $key }}" class="sr-only"> {{ $label }}
                    </label>
                @endforeach
            </div>
        </div>

        @if ($service !== 'pengolahan-data-statistika')
            <div>
                <label for="ce-scope" class="form-label">Cakupan pendampingan</label>
                <select id="ce-scope" wire:model.live="scope" class="form-input">
                    @foreach ($scopes as $key => $s)
                        <option value="{{ $key }}">{{ $s['label'] }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div>
            <label for="ce-analysis" class="form-label">Jenis analisis data</label>
            <select id="ce-analysis" wire:model.live="analysis" class="form-input">
                @foreach ($analyses as $key => $a)
                    <option value="{{ $key }}">{{ $a['label'] }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <span class="form-label">Waktu pengerjaan</span>
            <div class="flex flex-wrap gap-2">
                @foreach ($urgencies as $key => $u)
                    <label @class(['cursor-pointer rounded-full border px-4 py-2 text-sm', 'border-royal bg-royal text-white' => $urgency === $key, 'border-mist' => $urgency !== $key])>
                        <input type="radio" wire:model.live="urgency" value="{{ $key }}" class="sr-only"> {{ $u['label'] }}
                    </label>
                @endforeach
            </div>
        </div>
    </div>

    <div class="flex flex-col justify-between rounded-2xl bg-navy p-6 text-white lg:col-span-2" aria-live="polite">
        <div wire:loading.class="opacity-50" class="transition">
            <p class="eyebrow !text-sky">Estimasi biaya</p>
            @if ($this->estimate)
                <p class="mt-3 font-heading text-3xl font-extrabold">
                    {{ rupiah($this->estimate['min'], false) }}
                    <span class="block text-base font-medium text-mist">hingga</span>
                    {{ rupiah($this->estimate['max'], false) }}
                </p>
            @else
                <p class="mt-3 text-mist">Kombinasi ini perlu konsultasi langsung.</p>
            @endif
            <p class="mt-4 text-xs text-mist/80">Estimasi bersifat indikatif, bukan penawaran resmi. Harga final ditetapkan setelah konsultasi awal.</p>
        </div>
        <a href="{{ route('contact', ['layanan' => $service]) }}#formulir" class="btn-accent mt-6">Minta penawaran resmi</a>
    </div>
</div>
