<x-admin.layout title="Kelola Akses Panel Admin">
    <div class="space-y-5">
        <div class="card space-y-2">
            <h2 class="text-lg">Super Admin</h2>
            <p>Memiliki akses penuh. Manajemen akun, pengaturan role dan pengirim email hanya dapat dilakukan oleh Super Admin. Dashboard dan logout tersedia untuk semua akun aktif.</p>
        </div>
        <form method="POST" action="{{ route('admin.access.store') }}" class="card space-y-3">@csrf
            <h2 class="text-lg">Tambah role lainnya</h2>
            <label class="form-label">Nama role<input name="custom_role" maxlength="60" required class="form-input" placeholder="Contoh: Keuangan atau Admin Konten"></label>
            <p class="text-sm text-navy/60">Role baru tidak memiliki akses modul sampai izin diberikan.</p>
            <button class="btn-primary">Tambah role</button>
        </form>
        <form method="POST" action="{{ route('admin.access.sender') }}" class="card space-y-3">@csrf @method('PATCH')
            <h2 class="text-lg">Pengirim invoice webinar</h2>
            <p class="text-sm">Email SMTP yang dikonfigurasi: <strong>{{ $from ?: 'Belum diatur' }}</strong>. {{ $smtpReady ? 'Konfigurasi dasar tersedia; koneksi belum diuji.' : 'SMTP webinar belum lengkap.' }}</p>
            <label class="form-label">Akun pengirim
                <select name="sender_user_id" class="form-input">
                    <option value="">Nonaktifkan pengiriman otomatis</option>
                    @foreach ($senders as $u)<option value="{{ $u->id }}" @selected((int)$senderId===$u->id)>{{ $u->name }} ({{ $u->email }})</option>@endforeach
                </select>
            </label>
            <p class="text-sm text-navy/60">Akun harus aktif, memiliki izin kelola kelas webinar, dan alamatnya sama dengan pengirim SMTP webinar. Kredensial SMTP disimpan di .env server, bukan panel.</p>
            <button class="btn-primary">Simpan pengirim</button>
        </form>
        @foreach ($roles as $role)
            <details class="card" @if($role->key==='admin_webinar') open @endif>
                <summary class="cursor-pointer font-semibold text-lg">{{ $role->name }} <span class="ml-2 text-sm font-normal text-navy/60">{{ count($role->permissions) }} izin</span></summary>
                <form method="POST" action="{{ route('admin.access.update',$role) }}" class="mt-4 space-y-5">
                    @csrf @method('PATCH')
                    @foreach ($groups as $group=>$items)
                        <fieldset class="rounded-xl border border-mist p-4">
                            <legend class="font-semibold px-2">{{ $group }}</legend>
                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ($items as $key=>[$label,$routes])
                                    <label class="flex gap-2 items-start text-sm"><input type="checkbox" class="mt-1" name="permissions[]" value="{{ $key }}" @checked(in_array($key,$role->permissions,true))>{{ $label }}</label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                    <p class="text-sm text-navy/60">Izin pendukung otomatis ditambahkan, misalnya melihat peserta sebelum memverifikasi pembayaran. Untuk mencabut akses lihat, hapus juga izin tindakannya.</p>
                    <button class="btn-primary">Simpan izin {{ $role->name }}</button>
                </form>
            </details>
        @endforeach
    </div>
</x-admin.layout>
