<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PortfolioItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortfolioController extends Controller
{
    public function index(): View
    {
        return view('admin.portfolio.index', [
            'items' => PortfolioItem::orderBy('sort_order')->paginate(30),
        ]);
    }

    public function create(): View
    {
        return view('admin.portfolio.form', ['item' => new PortfolioItem]);
    }

    public function store(Request $request): RedirectResponse
    {
        PortfolioItem::create($this->validated($request));

        return redirect()->route('admin.portfolio.index')->with('status', 'Portofolio ditambahkan.');
    }

    public function edit(PortfolioItem $portfolioItem): View
    {
        return view('admin.portfolio.form', ['item' => $portfolioItem]);
    }

    public function update(Request $request, PortfolioItem $portfolioItem): RedirectResponse
    {
        $portfolioItem->update($this->validated($request));

        return redirect()->route('admin.portfolio.index')->with('status', 'Portofolio disimpan.');
    }

    public function destroy(PortfolioItem $portfolioItem): RedirectResponse
    {
        $portfolioItem->delete();

        return redirect()->route('admin.portfolio.index')->with('status', 'Portofolio dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'field' => ['required', 'string', 'max:150'],
            'level' => ['nullable', 'string', 'max:30'],
            'analysis' => ['nullable', 'string', 'max:150'],
            'summary' => ['nullable', 'string', 'max:300'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
