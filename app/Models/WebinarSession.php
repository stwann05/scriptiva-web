<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebinarSession extends Model
{
    protected $fillable = ['number', 'title', 'mentor', 'starts_at', 'ends_at'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
}
