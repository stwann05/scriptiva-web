<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebinarOrder extends Model
{
    public const LEVELS = ['s1' => 'S1 / Sarjana', 's2' => 'S2 / Magister', 's3' => 'S3 / Doktor', 'd3d4' => 'D3 / D4', 'umum' => 'Umum / Peneliti'];

    public const SEMESTERS = ['1' => 'Semester 1', '2' => 'Semester 2', '3' => 'Semester 3', '4' => 'Semester 4', '5' => 'Semester 5', '6' => 'Semester 6', '7' => 'Semester 7', '8' => 'Semester 8', 'lulus' => '> Semester 8 / Lulus'];

    public const STATUSES = ['awaiting_payment' => 'Menunggu pembayaran', 'submitted' => 'Menunggu verifikasi', 'verified' => 'Terverifikasi', 'rejected' => 'Bukti ditolak'];

    protected $fillable = ['code', 'name', 'email', 'whatsapp', 'study_program', 'education_level', 'semester', 'items', 'total_amount', 'payment_method', 'status', 'proof_path', 'proof_name', 'proof_submitted_at', 'verified_by', 'reviewed_at', 'review_note', 'consented_at'];

    protected $attributes = ['status' => 'awaiting_payment', 'invoice_mail_status' => 'not_sent'];

    protected $casts = ['items' => 'array', 'payment_method' => 'array', 'proof_submitted_at' => 'datetime', 'reviewed_at' => 'datetime', 'consented_at' => 'datetime', 'invoice_mail_attempted_at' => 'datetime', 'invoice_mail_sent_at' => 'datetime'];

    public function webinar()
    {
        return $this->belongsTo(Webinar::class);
    }

    public function events()
    {
        return $this->hasMany(WebinarOrderEvent::class);
    }

    public function record(string $event, ?User $actor = null, ?string $note = null): WebinarOrderEvent
    {
        return $this->events()->create(['actor_id' => $actor?->id, 'actor_name' => $actor?->name, 'event' => $event, 'note' => $note, 'created_at' => now()]);
    }
}
