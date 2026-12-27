<div class="grid gap-3 sm:grid-cols-2">
    <label class="text-sm">Nomor sesi<input class="form-input mt-1" type="number" name="number" min="1" max="100" value="{{ $s?->number }}" required></label>
    <label class="text-sm">Mentor<input class="form-input mt-1" name="mentor" maxlength="255" value="{{ $s?->mentor }}" required></label>
    <label class="text-sm sm:col-span-2">Topik<input class="form-input mt-1" name="title" maxlength="255" value="{{ $s?->title }}" required></label>
    <label class="text-sm">Mulai (WIB)<input class="form-input mt-1" type="datetime-local" name="starts_at" value="{{ $s?->starts_at?->format('Y-m-d\TH:i') }}" required></label>
    <label class="text-sm">Selesai (WIB)<input class="form-input mt-1" type="datetime-local" name="ends_at" value="{{ $s?->ends_at?->format('Y-m-d\TH:i') }}" required></label>
</div>
