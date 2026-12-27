<x-admin.layout :title="'Edit klien: '.$consultation->name">
    <x-slot:actions>
        <a href="{{ route('admin.consultations.show', $consultation) }}" class="btn-outline">Kembali</a>
    </x-slot:actions>
    <form method="POST" action="{{ route('admin.consultations.identity', $consultation) }}" class="card max-w-3xl space-y-5">
        @csrf
        @method('PATCH')
        <div class="grid gap-4 sm:grid-cols-2">
            <x-admin.input name="name" label="Nama klien *" :value="$consultation->name" required maxlength="100" />
            <x-admin.input name="whatsapp" label="Nomor WhatsApp *" :value="$consultation->whatsapp" type="tel" required maxlength="30" />
            <x-admin.input name="email" label="Email" :value="$consultation->email" type="email" maxlength="150" />
            <x-admin.select name="level" label="Jenjang" :value="$consultation->level" :options="$levels" placeholder="Belum diketahui" />
            <x-admin.input name="institution" label="Kampus / institusi" :value="$consultation->institution" maxlength="150" />
            <x-admin.select name="service_id" label="Layanan" :value="$consultation->service_id" :options="$services->pluck('title','id')->all()" placeholder="Belum diketahui" />
            <x-admin.input name="topic" label="Topik" :value="$consultation->topic" maxlength="200" />
            <x-admin.input name="deadline" label="Tenggat" :value="$consultation->deadline" maxlength="100" />
        </div>
        <x-admin.textarea name="message" label="Kebutuhan klien" :value="$consultation->message" rows="4" maxlength="3000" />
        @if ($errors->has('whatsapp'))
            <x-admin.checkbox name="confirm_duplicate" label="Saya telah memeriksa dan mengizinkan nomor WhatsApp yang sama." :use-old="false" />
        @endif
        <button class="btn-primary">Simpan perubahan</button>
    </form>
</x-admin.layout>
