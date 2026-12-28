<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebinarPackage extends Model
{
    public const TIERS = ['single' => 'Single Class', 'track' => 'Research Track Class', 'full' => 'Full Access'];

    public const SESSION_COUNTS = ['single' => 2, 'track' => 4, 'full' => 8];

    protected $fillable = ['tier', 'name', 'price', 'session_ids', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected $casts = ['session_ids' => 'array', 'is_active' => 'boolean', 'price' => 'integer'];
}
