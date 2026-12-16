<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->string('kategori')->toString();

        $articles = Article::published()
            ->when(array_key_exists($category, Article::CATEGORIES), fn ($q) => $q->where('category', $category))
            ->paginate(9)
            ->withQueryString();

        return view('pages.articles.index', [
            'articles' => $articles,
            'categories' => Article::CATEGORIES,
            'activeCategory' => $category,
        ]);
    }

    public function show(Article $article): View
    {
        abort_if(is_null($article->published_at) || $article->published_at->isFuture(), 404);

        return view('pages.articles.show', [
            'article' => $article->load('author'),
            'related' => Article::published()
                ->where('category', $article->category)
                ->whereKeyNot($article->id)
                ->take(3)
                ->get(),
        ]);
    }
}
