<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortfolioItem extends Model
{
    protected $fillable = ['field', 'level', 'analysis', 'summary', 'year', 'sort_order'];
}
