<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AdminAccess;
use App\Models\Consultation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $stats = [
            ['label' => 'Konsultasi baru', 'value' => Consultation::where('status', 'baru')->count(), 'route' => route('admin.consultations.index', ['status' => 'baru']), 'accent' => true],
            ['label' => 'Konsultasi bulan ini', 'value' => Consultation::where('created_at', '>=', now()->startOfMonth())->count(), 'route' => route('admin.consultations.index')],
            ['label' => 'Total konsultasi', 'value' => Consultation::count(), 'route' => route('admin.consultations.index')],
            ['label' => 'Klien aktif', 'value' => Consultation::where('status', 'berjalan')->count(), 'route' => route('admin.consultations.index', ['status' => 'berjalan'])],
        ];

        // Do not even query or pass the website visitor count to unauthorized roles.
        if (AdminAccess::canViewWebsiteVisitors($request->user()->role)) {
            $stats[] = [
                'label' => 'Pengunjung website',
                'value' => DB::table('website_visits')->count(),
                'description' => 'Total sesi kunjungan tercatat',
            ];
        }

        return view('admin.dashboard', [
            'stats' => $stats,
            'latest' => Consultation::with('service')->latest()->take(8)->get(),
        ]);
    }
}
