<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Service;
use App\Models\Webinar;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    /** sitemap.xml — halaman statis + layanan + artikel terbit. */
    public function sitemap(): Response
    {
        $xml = Cache::remember('seo.sitemap', 3600, function () {
            $urls = collect([
                ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'weekly'],
                ['loc' => route('about'), 'priority' => '0.7', 'changefreq' => 'monthly'],
                ['loc' => route('services.index'), 'priority' => '0.9', 'changefreq' => 'monthly'],
                ['loc' => route('process'), 'priority' => '0.7', 'changefreq' => 'monthly'],
                ['loc' => route('pricing'), 'priority' => '0.8', 'changefreq' => 'monthly'],
                ['loc' => route('portfolio'), 'priority' => '0.6', 'changefreq' => 'monthly'],
                ['loc' => route('articles.index'), 'priority' => '0.8', 'changefreq' => 'daily'],
                ['loc' => route('webinars.index'), 'priority' => '0.8', 'changefreq' => 'weekly'],
                ['loc' => route('faq'), 'priority' => '0.6', 'changefreq' => 'monthly'],
                ['loc' => route('contact'), 'priority' => '0.7', 'changefreq' => 'yearly'],
                ['loc' => route('privacy'), 'priority' => '0.3', 'changefreq' => 'yearly'],
                ['loc' => route('terms'), 'priority' => '0.3', 'changefreq' => 'yearly'],
            ]);

            Service::active()->get(['slug', 'updated_at'])->each(fn ($s) => $urls->push([
                'loc' => route('services.show', $s),
                'lastmod' => $s->updated_at?->toAtomString(),
                'priority' => '0.9',
                'changefreq' => 'monthly',
            ]));

            Article::published()->get(['slug', 'updated_at'])->each(fn ($a) => $urls->push([
                'loc' => route('articles.show', $a),
                'lastmod' => $a->updated_at?->toAtomString(),
                'priority' => '0.7',
                'changefreq' => 'monthly',
            ]));

            Webinar::where('is_published', true)->get(['slug', 'updated_at'])->each(fn ($w) => $urls->push([
                'loc' => route('webinars.show', $w->slug), 'lastmod' => $w->updated_at?->toAtomString(), 'priority' => '0.8', 'changefreq' => 'weekly',
            ]));

            return view('seo.sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** robots.txt dinamis: blokir semua saat bukan production. */
    public function robots(): Response
    {
        $lines = app()->isProduction()
            ? ['User-agent: *', 'Disallow: /livewire/', 'Disallow: /admin', 'Allow: /', '', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
