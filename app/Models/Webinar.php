<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Webinar extends Model
{
    protected $fillable = ['title', 'slug', 'description', 'is_published', 'registration_open', 'registration_closes_at', 'payment_methods'];

    protected $attributes = ['is_published' => false, 'registration_open' => false];

    protected $casts = ['is_published' => 'boolean', 'registration_open' => 'boolean', 'registration_closes_at' => 'datetime', 'payment_methods' => 'array'];

    public function sessions()
    {
        return $this->hasMany(WebinarSession::class)->orderBy('number');
    }

    public function packages()
    {
        return $this->hasMany(WebinarPackage::class);
    }

    public function orders()
    {
        return $this->hasMany(WebinarOrder::class);
    }

    public function isOpen(): bool
    {
        return $this->is_published && $this->registration_open && (! $this->registration_closes_at || $this->registration_closes_at->isFuture());
    }
}
