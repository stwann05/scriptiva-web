<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectTask extends Model
{
    public const STATUSES = ['todo' => 'Belum mulai', 'doing' => 'Dikerjakan', 'done' => 'Selesai'];

    protected $fillable = ['title', 'description', 'assignee_id', 'due_date', 'status'];

    protected $attributes = ['status' => 'todo'];

    protected $casts = ['due_date' => 'date'];

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }
}
