<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Consultation;
use App\Models\Testimonial;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                ['label' => 'Konsultasi baru', 'value' => Consultation::where('status', 'baru')->count(), 'route' => route('admin.consultations.index', ['status' => 'baru']), 'accent' => true],
                ['label' => 'Konsultasi bulan ini', 'value' => Consultation::where('created_at', '>=', now()->startOfMonth())->count(), 'route' => route('admin.consultations.index')],
                ['label' => 'Total konsultasi', 'value' => Consultation::count(), 'route' => route('admin.consultations.index')],
                ['label' => 'Artikel terbit', 'value' => Article::whereNotNull('published_at')->where('published_at', '<=', now())->count(), 'route' => route('admin.articles.index')],
                ['label' => 'Testimoni tampil', 'value' => Testimonial::where('has_consent', true)->count(), 'route' => route('admin.testimonials.index')],
            ],
            'latest' => Consultation::with('service')->latest()->take(8)->get(),
        ]);
    }
}
