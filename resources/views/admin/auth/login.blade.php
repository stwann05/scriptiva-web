<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Login Admin · Scriptiva</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    {{-- scriptiva-local-assets --}}
@if (app()->environment('local') && is_file(public_path('build/manifest.json')))
    @php
        $svUi = json_decode(file_get_contents(public_path('build/manifest.json')), true);
    @endphp
    <link rel="stylesheet" href="/build/{{ $svUi['resources/css/app.css']['file'] }}">
    <script type="module" src="/build/{{ $svUi['resources/js/app.js']['file'] }}"></script>
@else
    @vite(['resources/css/app.css'])
@endif
</head>
<body class="flex min-h-screen items-center justify-center bg-navy px-4">
    <div class="w-full max-w-sm">
        <p class="mb-6 text-center font-heading text-2xl font-extrabold text-white">Scriptiva <span class="text-sun">Admin</span></p>
        <form method="POST" action="{{ route('admin.login.store') }}" class="card space-y-4 !p-8">
            @csrf
            <div>
                <label for="email" class="form-label">Email atau username</label>
                <input autocomplete="username" aria-label="Email atau username" placeholder="Email atau username" id="email" name="email" type="text" value="{{ old('email') }}" required autofocus class="form-input">
                @error('email') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="form-label">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" class="form-input">
                @error('password') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="remember" value="1" class="size-4 rounded border-mist"> Ingat saya
            </label>
            <button type="submit" class="btn-primary w-full">Masuk</button>
            <div style="text-align:center;margin-top:16px">
        <a href="{{ route('admin.recovery.request') }}" style="color:#012fa7;font-size:14px;font-weight:600">Lupa kata sandi?</a>
    </div>
    @if (session('recovery_done'))
        <p role="status" style="color:#086445;margin-top:12px">{{ session('recovery_done') }}</p>
    @endif
</form>
        <p class="mt-6 text-center text-sm text-mist"><a href="{{ route('home') }}" class="hover:text-white">← Kembali ke website</a></p>
    </div>
<script defer src="{{ app()->environment('local') ? '/scriptiva-eye.js' : asset('scriptiva-eye.js') }}"></script>
</body>
</html>
