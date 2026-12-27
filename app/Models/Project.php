<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    public const ELIGIBLE_CLIENT_STATUSES = ['sepakat', 'berjalan'];

    public const STATUSES = ['planned' => 'Direncanakan', 'running' => 'Berjalan', 'revision' => 'Revisi', 'completed' => 'Selesai'];

    protected $fillable = ['consultation_id', 'code', 'title', 'description', 'owner_id', 'created_by', 'due_date', 'status'];

    protected $attributes = ['status' => 'planned'];

    protected $casts = ['due_date' => 'date'];

    public function consultation()
    {
        return $this->belongsTo(Consultation::class)->withTrashed();
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function tasks()
    {
        return $this->hasMany(ProjectTask::class);
    }

    public function revisions()
    {
        return $this->hasMany(ProjectRevision::class);
    }

    public function events()
    {
        return $this->hasMany(ProjectEvent::class);
    }

    public static function manages(User $user): bool
    {
        return in_array($user->role, ['super_admin', 'supervisor'], true);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (self::manages($user)) {
            return $query;
        }
        if ($user->role !== 'operasional') {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(fn ($q) => $q->where('owner_id', $user->id)->orWhereHas('tasks', fn ($t) => $t->where('assignee_id', $user->id)));
    }

    public function canLead(User $user): bool
    {
        return self::manages($user) || ($user->role === 'operasional' && (int) $this->owner_id === (int) $user->id);
    }

    public function progress(): int
    {
        $total = ($this->getAttributes()['tasks_count'] ?? null) ?? $this->tasks()->count();
        $done = ($this->getAttributes()['done_tasks_count'] ?? null) ?? $this->tasks()->where('status', 'done')->count();

        return $total ? (int) round(100 * $done / $total) : 0;
    }

    public function record(User $actor, string $event, ?string $detail = null): void
    {
        $this->events()->create(['actor_id' => $actor->id, 'actor_name' => $actor->name, 'event' => $event, 'detail' => $detail, 'created_at' => now()]);
    }
}
