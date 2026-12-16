<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

Artisan::command('scriptiva:clear-seo', function () {
    Cache::forget('seo.sitemap');
    Cache::forget('nav.services');
    $this->info('Cache sitemap & navigasi dibersihkan.');
})->purpose('Bersihkan cache sitemap dan menu layanan setelah konten diubah');

Artisan::command('scriptiva:admin {email} {--name=Admin Scriptiva}', function (string $email) {
    $password = (string) $this->secret('Password (minimal 8 karakter, tidak terlihat saat diketik)');

    if (strlen($password) < 8) {
        $this->error('Password minimal 8 karakter.');

        return 1;
    }

    $user = User::updateOrCreate(
        ['email' => $email],
        ['name' => $this->option('name'), 'password' => $password],
    );

    $this->info("Akun admin {$user->email} siap dipakai.");
    $this->line('Login di: '.url('/admin/login'));

    return 0;
})->purpose('Buat akun admin baru atau ganti password akun yang sudah ada');
