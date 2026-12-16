<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    protected $fillable = [
        'name', 'role', 'institution', 'quote', 'rating',
        'has_consent', 'is_featured', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'has_consent' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    /** Hanya testimoni yang sudah mendapat izin klien yang boleh tampil. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('has_consent', true)->orderBy('sort_order');
    }
}
