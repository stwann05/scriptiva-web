<x-admin.layout title="Profil Saya">
<style>
.svp{max-width:1060px;display:grid;gap:18px;grid-template-columns:repeat(2,minmax(0,1fr));color:#233657}
.svp .wide{grid-column:1/-1}.svp .card{min-width:0;overflow-wrap:anywhere}
.svp h2{font-weight:700;font-size:18px}.svp p{font-size:14px;color:#526783;margin-top:5px}
.svp label{display:block;margin:16px 0 5px;font-size:14px;font-weight:500}
.svp input{width:100%;min-width:0}.svp .btn-primary{margin-top:18px}
.svp .intro{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
.svp .role{font-size:13px;font-weight:600;background:#e8f0ff;color:#012fa7;padding:7px 15px;border-radius:24px}
@media(max-width:800px){.svp{grid-template-columns:minmax(0,1fr)}}
</style>
<div class="svp">
    <section class="wide card intro">
        <div><h2>{{ $me->name }}</h2><p>{{ $me->email }}</p></div>
        <span class="role">{{ \App\Support\AdminPermissions::roles()[$me->role] ?? $me->role }}</span>
    </section>
    @if ($pending)
        <form class="wide card" method="POST" action="{{ route('admin.profile.verify') }}">
            @csrf
            <h2>Verifikasi alamat baru</h2>
            <p>Masukkan kode yang dikirim ke {{ $pending['email'] }} dalam 10 menit sejak pengiriman. Gunakan browser ini.</p>
            <label for="otp">Kode enam digit</label>
            <input id="otp" name="otp" class="form-input" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required>
            <button class="btn-primary">Verifikasi dan ganti email</button>
        </form>
    @endif
    <form class="card" method="POST" action="{{ route('admin.profile.save') }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="section" value="identity">
        <h2>Identitas akun</h2>
        <p>Gunakan username atau email untuk masuk.</p>
        <label for="person">Nama lengkap</label>
        <input id="person" class="form-input" name="name" value="{{ old('name',$me->name) }}" required maxlength="100">
        <label for="handle">Username</label>
        <input id="handle" class="form-input" name="username" autocomplete="username" value="{{ old('username',$me->username) }}" required minlength="3" maxlength="32">
        <label for="pwd1">Kata sandi saat ini</label>
        <input id="pwd1" class="form-input" type="password" name="current_password" autocomplete="current-password" required>
        <button class="btn-primary">Simpan profil</button>
    </form>
    <form class="card" method="POST" action="{{ route('admin.profile.save') }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="section" value="password">
        <h2>Ubah kata sandi</h2>
        <p>Gunakan 12 sampai 72 karakter.</p>
        <label for="pwd2">Kata sandi saat ini</label>
        <input id="pwd2" class="form-input" type="password" name="current_password" autocomplete="current-password" required>
        <label for="newpass">Kata sandi baru</label>
        <input id="newpass" class="form-input" type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required>
        <label for="confirmnew">Konfirmasi kata sandi baru</label>
        <input id="confirmnew" class="form-input" type="password" name="password_confirmation" autocomplete="new-password" required>
        <button class="btn-primary">Ganti kata sandi</button>
    </form>
    <form class="wide card" method="POST" action="{{ route('admin.profile.save') }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="section" value="email">
        <h2>Email untuk login dan pemulihan</h2>
        <p>Email lama tetap berlaku sampai kamu memverifikasi alamat baru.</p>
        <label for="address">Email baru</label>
        <input id="address" class="form-input" type="email" name="email" required maxlength="255">
        <label for="pwd3">Kata sandi saat ini</label>
        <input id="pwd3" class="form-input" type="password" name="current_password" autocomplete="current-password" required>
        <button class="btn-primary">Kirim kode verifikasi</button>
    </form>
</div>
</x-admin.layout>