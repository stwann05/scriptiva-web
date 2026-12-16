<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    public const CATEGORIES = [
        'biaya' => 'Biaya',
        'durasi' => 'Durasi',
        'kerahasiaan' => 'Kerahasiaan',
        'revisi' => 'Revisi',
        'pembayaran' => 'Metode Pembayaran',
        'umum' => 'Umum',
    ];

    protected $fillable = ['category', 'question', 'answer', 'sort_order'];
}
