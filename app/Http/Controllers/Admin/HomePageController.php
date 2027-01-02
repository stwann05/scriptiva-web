<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomePage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class HomePageController extends Controller
{
    public function edit(): View
    {
        $home = HomePage::current();

        return view('admin.home.edit', ['values' => $home->values(), 'slides' => $home->slides()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = ['slide_seconds' => ['required', 'integer', 'between:2,30']];
        $labels = ['slide_seconds' => 'Lama tiap gambar'];

        foreach (HomePage::SLIDES as $i) {
            $rules["slide_{$i}_alt"] = ['required', 'string', 'max:150'];
            $rules["slide_{$i}_file"] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
            $rules["slide_{$i}_reset"] = ['nullable', 'boolean'];
            $labels["slide_{$i}_alt"] = "Deskripsi gambar {$i}";
            $labels["slide_{$i}_file"] = "Gambar {$i}";
        }
        foreach (HomePage::FIELDS as $group => $fields) {
            foreach ($fields as $key => [$label, , $max, $required]) {
                $rules[$key] = [$required ? 'required' : 'nullable', 'string', "max:{$max}"];
                $labels[$key] = "{$group}: {$label}";
            }
        }
        $data = $request->validate($rules, [], $labels);

        $home = HomePage::current();
        $old = $home->values();
        $content = Arr::except($data, array_merge(...array_map(
            fn ($i) => ["slide_{$i}_file", "slide_{$i}_reset"], HomePage::SLIDES,
        )));
        $content['slide_seconds'] = (int) $data['slide_seconds'];
        $unused = [];

        foreach (HomePage::SLIDES as $i) {
            $key = "slide_{$i}_image";
            $content[$key] = $old[$key];
            if ($request->hasFile("slide_{$i}_file")) {
                $path = $request->file("slide_{$i}_file")->store('home', 'public');
                abort_if($path === false, 500, 'Gambar gagal disimpan.');
                $content[$key] = $path;
            } elseif ($request->boolean("slide_{$i}_reset")) {
                $content[$key] = null;
            }
            if ($old[$key] && $old[$key] !== $content[$key]) {
                $unused[] = $old[$key];
            }
        }

        $home->fill(['content' => $content])->save();
        // Gambar lama baru dihapus setelah isi baru aman tersimpan.
        Storage::disk('public')->delete($unused);

        return redirect()->route('admin.home.edit')->with('status', 'Halaman utama disimpan.');
    }
}
