<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Faq;
use App\Models\HomePage;
use App\Models\PortfolioItem;
use App\Models\Service;
use App\Models\Testimonial;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        $home = HomePage::current();

        return view('pages.home', [
            'home' => $home->values(),
            'slides' => $home->slides(),
            'services' => Service::active()->get(),
            'testimonials' => Testimonial::visible()->where('is_featured', true)->take(3)->get(),
            'articles' => Article::published()->take(3)->get(),
        ]);
    }

    public function about(): View
    {
        return view('pages.about');
    }

    public function process(): View
    {
        return view('pages.process');
    }

    public function pricing(): View
    {
        return view('pages.pricing', [
            'services' => Service::active()->with('packages')->get(),
            'showPrices' => config('scriptiva.show_prices'),
        ]);
    }

    public function portfolio(): View
    {
        $items = PortfolioItem::orderBy('sort_order')->get();

        return view('pages.portfolio', [
            'items' => $items,
            'fields' => $items->pluck('field')->unique()->values(),
            'analyses' => $items->pluck('analysis')->filter()->unique()->values(),
            'testimonials' => Testimonial::visible()->get(),
        ]);
    }

    public function faq(): View
    {
        return view('pages.faq', [
            'faqs' => Faq::orderBy('sort_order')->get()->groupBy('category'),
        ]);
    }

    public function contact(): View
    {
        return view('pages.contact');
    }

    public function privacy(): View
    {
        return view('pages.legal.privacy');
    }

    public function terms(): View
    {
        return view('pages.legal.terms');
    }
}
