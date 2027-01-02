<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\WebinarController;
use App\Http\Middleware\AdminAccess;
use App\Http\Middleware\TrackWebsiteVisitor;
use Illuminate\Support\Facades\Route;

/*
| Struktur halaman mengikuti draf sitemap website Scriptiva:
| Beranda, Tentang Kami, Layanan (+4 subhalaman), Alur Layanan, Paket & Harga,
| Portofolio & Testimoni, Artikel/Blog, FAQ, Kontak, Kebijakan Privasi & Ketentuan.
*/

Route::middleware(TrackWebsiteVisitor::class)->group(function () {
    Route::get('/', [PageController::class, 'home'])->name('home');
    Route::get('/tentang-kami', [PageController::class, 'about'])->name('about');

    Route::get('/layanan', [ServiceController::class, 'index'])->name('services.index');
    Route::get('/layanan/{service}', [ServiceController::class, 'show'])->name('services.show');

    Route::get('/alur-layanan', [PageController::class, 'process'])->name('process');
    Route::get('/paket-harga', [PageController::class, 'pricing'])->name('pricing');
    Route::get('/portofolio', [PageController::class, 'portfolio'])->name('portfolio');

    Route::get('/artikel', [ArticleController::class, 'index'])->name('articles.index');
    Route::get('/artikel/{article}', [ArticleController::class, 'show'])->name('articles.show');

    Route::get('/kelas', [WebinarController::class, 'index'])->name('webinars.index');
    Route::get('/kelas/{slug}', [WebinarController::class, 'show'])->name('webinars.show');
    Route::get('/faq', [PageController::class, 'faq'])->name('faq');
    Route::get('/kontak', [PageController::class, 'contact'])->name('contact');
    Route::get('/kebijakan-privasi', [PageController::class, 'privacy'])->name('privacy');
    Route::get('/ketentuan-layanan', [PageController::class, 'terms'])->name('terms');
});

Route::post('/kelas/bukti-transfer', [WebinarController::class, 'proof'])->middleware('throttle:8,1')->name('webinars.proof');
Route::post('/kelas/{slug}/daftar', [WebinarController::class, 'store'])->middleware('throttle:6,1')->name('webinars.store');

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
        Route::get('/lupa-password', [Admin\RecoveryController::class, 'requestForm'])->name('recovery.request');
        Route::post('/lupa-password', [Admin\RecoveryController::class, 'send'])->middleware('throttle:5,1')->name('recovery.send');
        Route::get('/reset-password/{token}', [Admin\RecoveryController::class, 'resetForm'])->name('recovery.form');
        Route::post('/reset-password', [Admin\RecoveryController::class, 'reset'])->middleware('throttle:8,1')->name('recovery.reset');
        Route::post('/login', [Admin\AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    });

    Route::middleware(['auth', AdminAccess::class])->group(function () {
        Route::get('/kelola-akses', [Admin\AccessController::class, 'index'])->name('access.index');
        Route::post('/kelola-akses/role', [Admin\AccessController::class, 'store'])->name('access.store');
        Route::patch('/kelola-akses/pengirim', [Admin\AccessController::class, 'sender'])->name('access.sender');
        Route::patch('/kelola-akses/role/{role}', [Admin\AccessController::class, 'update'])->name('access.update');
        Route::get('/pengguna', [Admin\AccountController::class, 'index'])->name('users.index');
        Route::patch('/pengguna/{user}/username', [Admin\AccountController::class, 'username'])->name('users.username');
        Route::post('/pengguna', [Admin\AccountController::class, 'store'])->name('users.store');
        Route::patch('/pengguna/{user}', [Admin\AccountController::class, 'update'])->name('users.update');
        Route::delete('/pengguna/{user}', [Admin\AccountController::class, 'destroy'])->name('users.destroy');
        Route::get('/log-aktivitas', [Admin\AccountController::class, 'activities'])->name('activities.index');

        Route::post('/logout', [Admin\AuthController::class, 'destroy'])->name('logout');
        Route::get('/', [Admin\ProfileController::class, 'dashboard'])->name('dashboard');
        Route::get('/profil', [Admin\ProfileController::class, 'show'])->name('profile.show');
        Route::patch('/profil', [Admin\ProfileController::class, 'save'])->middleware('throttle:6,1,profil')->name('profile.save');
        Route::post('/profil/verifikasi', [Admin\ProfileController::class, 'verify'])->middleware('throttle:5,1,verifikasi')->name('profile.verify');

        Route::get('/konsultasi/ekspor', [Admin\ConsultationController::class, 'export'])->name('consultations.export');
        Route::get('/konsultasi/template', [Admin\ConsultationController::class, 'template'])->name('consultations.template');
        Route::post('/konsultasi/impor', [Admin\ConsultationController::class, 'import'])->middleware('throttle:10,1')->name('consultations.import');
        Route::post('/konsultasi/{consultation}/email', Admin\ConsultationEmailController::class)
            ->middleware('throttle:6,1,consult-mail')->name('consultations.email');
        Route::get('/konsultasi/{consultation}/lampiran/{attachment}', [Admin\ConsultationController::class, 'downloadAttachment'])
            ->name('consultations.attachments.download');
        Route::patch('/konsultasi/{consultation}/identitas', [Admin\ConsultationController::class, 'updateIdentity'])->name('consultations.identity');
        Route::patch('/konsultasi/{consultation}/pulihkan', [Admin\ConsultationController::class, 'restore'])->whereNumber('consultation')->name('consultations.restore');
        Route::post('/konsultasi/{consultation}/lampiran', [Admin\ConsultationAttachmentController::class, 'store'])->name('consultations.attachments.store');
        Route::patch('/konsultasi/{consultation}/lampiran/{attachment}', [Admin\ConsultationAttachmentController::class, 'update'])->name('consultations.attachments.update');
        Route::delete('/konsultasi/{consultation}/lampiran/{attachment}', [Admin\ConsultationAttachmentController::class, 'destroy'])->name('consultations.attachments.destroy');
        Route::resource('konsultasi', Admin\ConsultationController::class)
            ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])
            ->parameters(['konsultasi' => 'consultation'])->names('consultations');

        Route::resource('webinar', Admin\WebinarController::class)->only(['index', 'create', 'store', 'show', 'update'])->names('webinars');
        Route::post('/webinar/{webinar}/sesi', [Admin\WebinarController::class, 'sessionStore'])->name('webinars.sessions.store');
        Route::patch('/webinar/{webinar}/sesi/{session}', [Admin\WebinarController::class, 'sessionUpdate'])->name('webinars.sessions.update');
        Route::post('/webinar/{webinar}/paket', [Admin\WebinarController::class, 'packageStore'])->name('webinars.packages.store');
        Route::patch('/webinar/{webinar}/paket/{package}', [Admin\WebinarController::class, 'packageUpdate'])->name('webinars.packages.update');
        Route::get('/webinar/{webinar}/peserta', [Admin\WebinarController::class, 'orders'])->name('webinars.orders.index');
        Route::get('/webinar/{webinar}/peserta/ekspor', [Admin\WebinarController::class, 'export'])->name('webinars.orders.export');
        Route::get('/webinar/{webinar}/peserta/{order}', [Admin\WebinarController::class, 'orderShow'])->name('webinars.orders.show');
        Route::get('/webinar/{webinar}/peserta/{order}/bukti', [Admin\WebinarController::class, 'proof'])->name('webinars.orders.proof');
        Route::post('/webinar/{webinar}/peserta/{order}/invoice', [Admin\WebinarController::class, 'invoice'])->middleware('throttle:5,1,invoice')->name('webinars.orders.invoice');
        Route::post('/webinar/{webinar}/peserta/{order}/penolakan/{event}/email', [Admin\WebinarController::class, 'rejectionEmail'])->middleware('throttle:5,1,rejection')->name('webinars.orders.rejection_email');
        Route::post('/webinar/{webinar}/peserta/{order}/konfirmasi/{event}/email', [Admin\WebinarController::class, 'confirmationEmail'])->middleware('throttle:5,1,confirmation')->name('webinars.orders.confirmation_email');
        Route::patch('/webinar/{webinar}/peserta/{order}', [Admin\WebinarController::class, 'review'])->name('webinars.orders.review');

        Route::get('/halaman-utama', [Admin\HomePageController::class, 'edit'])->name('home.edit');
        Route::put('/halaman-utama', [Admin\HomePageController::class, 'update'])->name('home.update');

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
