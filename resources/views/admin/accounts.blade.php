<x-admin.layout title="Manajemen Pengguna">
    @php($manage = auth()->user()->role === 'super_admin')
    @if ($manage)
        <details class="card mb-6" @if($errors->any()) open @endif>
            <summary class="cursor-pointer font-semibold text-royal">Tambah pengguna</summary>
            <form method="POST" action="{{ route('admin.users.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                @csrf
                <label>Nama<input class="form-input" required name="name" value="{{ old('name') }}"></label>
                <label>Email<input class="form-input" required type="email" name="email" value="{{ old('email') }}"></label>
                <label>Username
                    <input class="form-input" required type="text" minlength="3" maxlength="32" name="username" autocomplete="username" value="{{ old('username') }}" placeholder="Contoh: ivan.setiawan">
                    <small>3 sampai 32 karakter. Awali dengan huruf atau angka. Boleh memakai titik, garis bawah, dan tanda hubung.</small>
                </label>
                <label>Kata sandi (minimal 12 karakter)<input class="form-input" required minlength="12" type="password" autocomplete="new-password" name="password"></label>
                <label>Konfirmasi kata sandi<input class="form-input" required type="password" autocomplete="new-password" name="password_confirmation"></label>
                <div x-data="{ custom: @js(old('role') === 'other') }"><label>Peran<select class="form-input" name="role" @change="custom=$event.target.value==='other'">
                    @foreach ($roles as $key => $title)
                        <option value="{{ $key }}" @selected(old('role','telemarketing') === $key)>{{ $title }}</option>
                    @endforeach
                    <option value="other" @selected(old('role') === 'other')>Lainnya (buat role baru)</option>
                </select></label><label x-show="custom" x-cloak>Nama role<input class="form-input" name="custom_role" maxlength="60" value="{{ old('custom_role') }}" :required="custom" :disabled="!custom"></label></div>
                <button class="btn-primary self-end">Buat akun aktif</button>
            </form>
        </details>
    @endif
    <div class="card divide-y divide-mist">
        @foreach ($users as $user)
            <div class="flex flex-wrap items-center justify-between gap-4 py-4">
                <div class="break-all">
                    <strong>{{ $user->name }}</strong>
                    <p class="text-sm">{{ $user->email }}</p>
                    @if ($manage)
                        <details class="mt-1 text-sm">
                            <summary class="cursor-pointer text-royal">{{ $user->username ? 'Username: '.$user->username.' · Ubah' : 'Atur username' }}</summary>
                            <form class="mt-2 flex flex-wrap items-center gap-2" method="POST" action="{{ route('admin.users.username',$user) }}">
                                @csrf
                                @method('PATCH')
                                <input class="form-input !w-auto" name="username" aria-label="Username {{ $user->name }}" required minlength="3" maxlength="32" placeholder="Username" value="{{ $user->username }}">
                                <button class="btn-outline">Simpan username</button>
                            </form>
                        </details>
                    @elseif ($user->username)
                        <p class="text-sm">Username {{ $user->username }}</p>
                    @endif
                </div>
                @if ($manage && !auth()->user()->is($user))
                    <div class="flex flex-wrap items-center gap-2">
                    <form x-data="{ custom: false }" class="flex flex-wrap items-center gap-2" method="POST" action="{{ route('admin.users.update', $user) }}" onsubmit="return confirm('Simpan perubahan akses? Pengguna perlu masuk kembali jika akses berubah.')">
                        @csrf
                        @method('PATCH')
                        <select class="form-input !w-auto" aria-label="Peran {{ $user->name }}" name="role" @change="custom=$event.target.value==='other'">
                            @foreach ($roles as $key => $title)
                                <option value="{{ $key }}" @selected($user->role === $key)>{{ $title }}</option>
                            @endforeach
                            <option value="other">Lainnya (buat role baru)</option>
                        </select>
                        <input x-show="custom" x-cloak class="form-input !w-auto" name="custom_role" placeholder="Nama role" maxlength="60" :required="custom" :disabled="!custom">
                        <select class="form-input !w-auto" aria-label="Status {{ $user->name }}" name="is_active">
                            <option value="1" @selected($user->is_active)>Aktif</option>
                            <option value="0" @selected(!$user->is_active)>Nonaktif</option>
                        </select>
                        <button class="btn-outline">Simpan</button>
                    </form>
                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                        data-person="{{ $user->name }} ({{ $user->email }})"
                        onsubmit="if (!confirm('Hapus permanen akun ' + this.dataset.person + '? Artikel tetap tersimpan, tetapi kaitan penulis dapat dilepas.')) return false; this.elements.confirm_delete.value='1';">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="confirm_delete" value="0">
                        <button type="submit" class="btn-outline" style="color:#b91c1c;border-color:#dc2626;background:white" aria-label="Hapus akun {{ $user->name }}">Hapus</button>
                    </form>
                    </div>
                @else
                    <span>{{ $roles[$user->role] ?? 'Tanpa peran' }} · {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                @endif
            </div>
        @endforeach
    </div>
    {{ $users->links() }}
</x-admin.layout>

<script defer src="{{ asset('scriptiva-eye.js') }}"></script>
