<div class="grid gap-3 sm:grid-cols-2">
    <label class="text-sm">Nama paket<input class="form-input mt-1" name="name" maxlength="200" value="{{ $p?->name }}" required></label>
    <label class="text-sm">Harga (Rp)<input class="form-input mt-1" name="price" type="number" min="1" max="100000000" value="{{ $p?->price }}" required></label>
    <label class="text-sm sm:col-span-2">Jenis kelas<select name="tier" class="form-input mt-1" required>@foreach (\App\Models\WebinarPackage::TIERS as $key=>$label)<option value="{{ $key }}" @selected($p?->tier===$key)>{{ $label }} ({{ \App\Models\WebinarPackage::SESSION_COUNTS[$key] }} sesi)</option>@endforeach</select></label>
    <fieldset class="sm:col-span-2"><legend class="text-sm font-medium">Sesi yang dicakup</legend><div class="grid gap-2 sm:grid-cols-2 mt-2">@foreach ($webinar->sessions as $s)<label class="flex gap-2 text-sm"><input type="checkbox" name="session_ids[]" value="{{ $s->id }}" @checked(in_array($s->id,$p?->session_ids??[]))> Sesi {{ $s->number }}: {{ $s->title }}</label>@endforeach</div></fieldset>
    <label class="flex gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked($p?->is_active ?? true)> Paket aktif</label>
</div>
