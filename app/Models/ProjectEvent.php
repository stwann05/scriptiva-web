<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['actor_id', 'actor_name', 'event', 'detail', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];
}
