<?php

namespace Database\Factories;

use App\Models\Article;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    public function definition(): array
    {
        $title = rtrim(fake()->sentence(6), '.');

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(4)),
            'category' => fake()->randomElement(array_keys(Article::CATEGORIES)),
            'excerpt' => fake()->sentence(20),
            'body' => '<p>'.implode('</p><p>', fake()->paragraphs(5)).'</p>',
            'reading_minutes' => fake()->numberBetween(3, 10),
            'published_at' => now()->subDays(fake()->numberBetween(1, 60)),
        ];
    }

    public function draft(): static
    {
        return $this->state(['published_at' => null]);
    }
}
