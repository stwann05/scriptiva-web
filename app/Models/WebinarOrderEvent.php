<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebinarOrderEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['actor_id', 'actor_name', 'event', 'note', 'created_at'];

    protected $casts = ['created_at' => 'datetime', 'rejection_mail_attempted_at' => 'datetime', 'rejection_mail_sent_at' => 'datetime', 'confirmation_mail_attempted_at' => 'datetime', 'confirmation_mail_sent_at' => 'datetime'];
}
