<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsultationHistory extends Model
{
    public $timestamps = false;
    protected $fillable = ['actor_id', 'actor_name', 'event', 'from_status', 'to_status', 'note', 'created_at'];
    protected $casts = ['created_at' => 'datetime'];

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }
}
