<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        config(['mail.mailers.webinar' => config('webinar_mail.smtp')]);
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        // Bersihkan cache sitemap & menu setiap kali konten berubah.
        $flush = function () {
            Cache::forget('seo.sitemap');
            Cache::forget('nav.services');
        };
        foreach ([Service::class, Article::class] as $model) {
            $model::saved($flush);
            $model::deleted($flush);
        }

        // Daftar layanan untuk menu navigasi & footer (di-cache 1 jam).
        View::composer(['partials.header', 'partials.footer'], function ($view) {
            $view->with('navServices', Cache::remember('nav.services', 3600, function () {
                return Schema::hasTable('services')
                    ? Service::active()->get(['id', 'title', 'slug'])
                    : collect();
            }));
        });
    }
}
