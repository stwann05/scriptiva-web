<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

/*
| Struktur halaman mengikuti draf sitemap website Scriptiva:
| Beranda, Tentang Kami, Layanan (+4 subhalaman), Alur Layanan, Paket & Harga,
| Portofolio & Testimoni, Artikel/Blog, FAQ, Kontak, Kebijakan Privasi & Ketentuan.
*/

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/tentang-kami', [PageController::class, 'about'])->name('about');

Route::get('/layanan', [ServiceController::class, 'index'])->name('services.index');
Route::get('/layanan/{service}', [ServiceController::class, 'show'])->name('services.show');

Route::get('/alur-layanan', [PageController::class, 'process'])->name('process');
Route::get('/paket-harga', [PageController::class, 'pricing'])->name('pricing');
Route::get('/portofolio', [PageController::class, 'portfolio'])->name('portfolio');

Route::get('/artikel', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/artikel/{article}', [ArticleController::class, 'show'])->name('articles.show');

Route::get('/faq', [PageController::class, 'faq'])->name('faq');
Route::get('/kontak', [PageController::class, 'contact'])->name('contact');
Route::get('/kebijakan-privasi', [PageController::class, 'privacy'])->name('privacy');
Route::get('/ketentuan-layanan', [PageController::class, 'terms'])->name('terms');

// SEO
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

/*
| Panel admin (/admin) — hanya untuk akun di tabel users.
| Buat/ubah akun: php artisan scriptiva:admin email@domain.com
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [Admin\AuthController::class, 'create'])->name('login');
        Route::post('/login', [Admin\AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    });

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [Admin\AuthController::class, 'destroy'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::get('/konsultasi/ekspor', [Admin\ConsultationController::class, 'export'])->name('consultations.export');
        Route::resource('konsultasi', Admin\ConsultationController::class)
            ->only(['index', 'show', 'update', 'destroy'])
            ->parameters(['konsultasi' => 'consultation'])->names('consultations');

        Route::resource('artikel', Admin\ArticleController::class)
            ->except('show')->parameters(['artikel' => 'article'])->names('articles');

        Route::resource('layanan', Admin\ServiceController::class)
            ->only(['index', 'edit', 'update'])->parameters(['layanan' => 'service'])->names('services');
        Route::post('/layanan/{service}/paket', [Admin\PackageController::class, 'store'])->name('packages.store');
        Route::put('/paket/{package}', [Admin\PackageController::class, 'update'])->name('packages.update');
        Route::delete('/paket/{package}', [Admin\PackageController::class, 'destroy'])->name('packages.destroy');

        Route::resource('testimoni', Admin\TestimonialController::class)
            ->except('show')->parameters(['testimoni' => 'testimonial'])->names('testimonials');
        Route::resource('faq', Admin\FaqController::class)->except('show')->names('faqs');
        Route::resource('portofolio', Admin\PortfolioController::class)
            ->except('show')->parameters(['portofolio' => 'portfolioItem'])->names('portfolio');
    });
});
