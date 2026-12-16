<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Service;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        return view('pages.services.index', [
            'services' => Service::active()->get(),
        ]);
    }

    public function show(Service $service): View
    {
        abort_unless($service->is_active, 404);

        return view('pages.services.show', [
            'service' => $service->load('packages'),
            'others' => Service::active()->whereKeyNot($service->id)->get(),
            'faqs' => Faq::whereIn('category', ['biaya', 'durasi', 'revisi'])->orderBy('sort_order')->take(4)->get(),
            'showPrices' => config('scriptiva.show_prices'),
        ]);
    }
}
