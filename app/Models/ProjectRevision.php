<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectRevision extends Model
{
    protected $fillable = ['description', 'status', 'created_by', 'resolved_by', 'resolved_at'];

    protected $attributes = ['status' => 'open'];

    protected $casts = ['resolved_at' => 'datetime'];
}
