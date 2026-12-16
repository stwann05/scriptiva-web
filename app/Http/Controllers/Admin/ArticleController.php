<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        return view('admin.articles.index', [
            'articles' => Article::with('author')
                ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))
                ->orderByRaw('published_at IS NULL DESC')
                ->latest('published_at')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.articles.form', ['article' => new Article(['reading_minutes' => 5])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $article = new Article($this->validated($request));
        $article->author_id = $request->user()->id;
        $this->handleCover($request, $article);
        $article->save();

        return redirect()->route('admin.articles.edit', $article)->with('status', 'Artikel dibuat.');
    }

    public function edit(Article $article): View
    {
        return view('admin.articles.form', ['article' => $article]);
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $article->fill($this->validated($request, $article));
        $this->handleCover($request, $article);
        $article->save();

        return redirect()->route('admin.articles.edit', $article)->with('status', 'Artikel disimpan.');
    }

    public function destroy(Article $article): RedirectResponse
    {
        if ($article->cover_image) {
            Storage::disk('public')->delete($article->cover_image);
        }
        $article->delete();

        return redirect()->route('admin.articles.index')->with('status', 'Artikel dihapus.');
    }

    private function validated(Request $request, ?Article $article = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('title'))]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:200', Rule::unique('articles', 'slug')->ignore($article?->id)],
            'category' => ['required', Rule::in(array_keys(Article::CATEGORIES))],
            'excerpt' => ['required', 'string', 'max:300'],
            'body' => ['required', 'string'],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'reading_minutes' => ['required', 'integer', 'min:1', 'max:120'],
            'published_at' => ['nullable', 'date'],
            'cover' => ['nullable', 'image', 'max:2048'],
            'remove_cover' => ['nullable', 'boolean'],
        ]);

        // cover & remove_cover diproses terpisah (bukan kolom tabel)
        unset($data['cover'], $data['remove_cover']);

        return $data;
    }

    private function handleCover(Request $request, Article $article): void
    {
        $old = $article->cover_image;

        if ($request->boolean('remove_cover') && $old) {
            Storage::disk('public')->delete($old);
            $article->cover_image = null;
        }

        if ($request->hasFile('cover')) {
            if ($old) {
                Storage::disk('public')->delete($old);
            }
            $article->cover_image = $request->file('cover')->store('articles', 'public');
        }
    }
}
