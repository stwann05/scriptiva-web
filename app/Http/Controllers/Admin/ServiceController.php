<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public const ICONS = ['graduation', 'book', 'document', 'chart', 'users', 'shield'];

    public function index(): View
    {
        return view('admin.services.index', [
            'services' => Service::withCount('packages')->orderBy('sort_order')->get(),
        ]);
    }

    public function edit(Service $service): View
    {
        return view('admin.services.edit', [
            'service' => $service->load('packages'),
            'icons' => self::ICONS,
        ]);
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'icon' => ['nullable', 'in:'.implode(',', self::ICONS)],
            'excerpt' => ['required', 'string', 'max:300'],
            'body' => ['nullable', 'string'],
            'features' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $data['features'] = lines_to_array($data['features'] ?? '');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        $service->update($data);

        return back()->with('status', 'Layanan disimpan.');
    }
}
