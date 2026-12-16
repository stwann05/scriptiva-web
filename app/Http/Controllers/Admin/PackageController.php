<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Paket & harga dikelola di halaman edit layanan. */
class PackageController extends Controller
{
    public function store(Request $request, Service $service): RedirectResponse
    {
        $service->packages()->create($this->validated($request));

        return back()->with('status', 'Paket ditambahkan.');
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        $package->update($this->validated($request));

        return back()->with('status', 'Paket "'.$package->name.'" disimpan.');
    }

    public function destroy(Package $package): RedirectResponse
    {
        $package->delete();

        return back()->with('status', 'Paket dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'price_from' => ['nullable', 'integer', 'min:0'],
            'price_to' => ['nullable', 'integer', 'min:0', 'gte:price_from'],
            'price_unit' => ['nullable', 'string', 'max:50'],
            'duration' => ['nullable', 'string', 'max:50'],
            'features' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $data['features'] = lines_to_array($data['features'] ?? '');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_featured'] = $request->boolean('is_featured');

        return $data;
    }
}
