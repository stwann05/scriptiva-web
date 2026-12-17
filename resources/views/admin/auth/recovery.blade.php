<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<meta name="referrer" content="no-referrer">
<title>Pemulihan akun | Scriptiva</title>
@vite(['resources/css/app.css'])
<style>
body{margin:0;background:#f4f7fd;color:#233657;min-height:100vh;display:grid;place-items:center;padding:20px;font:16px/1.5 Outfit,Arial,sans-serif}
main{box-sizing:border-box;width:min(100%,450px);background:white;padding:clamp(22px,5vw,38px);border:1px solid #dce4f3;border-radius:22px;box-shadow:0 15px 50px #2336570b}
.brand,h1{font:800 24px/1.3 Montserrat,Arial,sans-serif;letter-spacing:-.6px}
.brand span{display:inline-block;font:700 11px Outfit,Arial;background:#fdbf0f;padding:4px 7px;vertical-align:middle;border-radius:5px;letter-spacing:.6px}
h1{margin:30px 0 8px;font-size:22px}p{color:#516381;font-size:15px;margin:0 0 16px}
label{display:block;margin:16px 0 6px;font-size:14px;font-weight:600}
input,.send{box-sizing:border-box;width:100%;min-height:48px;padding:10px 14px;border-radius:12px;border:1px solid #b7c9e2;font-size:16px}
.send{margin-top:22px;background:#012fa7;color:white;border:0;font-weight:600;cursor:pointer;border-radius:28px}
a{display:block;margin-top:20px;text-align:center;color:#012fa7;font-weight:600;font-size:14px}
[role=alert],[role=status]{padding:12px;border-radius:10px;background:#fff1f2;color:#9f1239}
[role=status]{background:#ebfaf3;color:#076247}
</style>
</head>
<body>
<main>
<div class="brand">Scriptiva <span>ADMIN</span></div>
<h1>{{ $token ? 'Buat kata sandi baru' : 'Lupa kata sandi?' }}</h1>
<p>{{ $token ? 'Gunakan 12 sampai 72 karakter dan ulangi kata sandi yang sama.' : 'Masukkan alamat email yang terdaftar di panel admin Scriptiva.' }}</p>
@if (session('recovery_sent'))
<p role="status">Jika email terdaftar dan akun aktif, tautan pemulihan akan dikirim. Periksa kotak masuk dan folder spam.</p>
@endif
@if ($errors->any())
<p role="alert">{{ $errors->first() }}</p>
@endif
<form method="POST" action="{{ route($token ? 'admin.recovery.reset' : 'admin.recovery.send') }}">
@csrf
<label for="email">Email terdaftar</label>
<input type="email" id="email" name="email" autocomplete="email" value="{{ old('email',$email) }}" required maxlength="255">
@if ($token)
<input type="hidden" name="token" value="{{ $token }}">
<label for="pw">Kata sandi baru</label>
<input type="password" id="pw" name="password" minlength="12" maxlength="72" autocomplete="new-password" required>
<label for="pw2">Konfirmasi kata sandi baru</label>
<input type="password" id="pw2" name="password_confirmation" minlength="12" maxlength="72" autocomplete="new-password" required>
@endif
<button class="send" type="submit">{{ $token ? 'Simpan kata sandi' : 'Kirim tautan pemulihan' }}</button>
</form>
<a href="{{ route('admin.login') }}">Kembali ke halaman login</a>
</main>
@if (is_file(public_path('scriptiva-eye.js')))
<script defer src="{{ asset('scriptiva-eye.js') }}"></script>
@endif
</body>
</html>