<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Consultation extends Model
{
    public const STATUSES = [
        'baru' => 'Baru',
        'dihubungi' => 'Sudah dihubungi',
        'sepakat' => 'Sepakat / berjalan',
        'selesai' => 'Selesai',
        'batal' => 'Batal',
    ];

    public const LEVELS = [
        's1' => 'S1 / Skripsi',
        's2' => 'S2 / Tesis',
        's3' => 'S3 / Disertasi',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'name', 'email', 'whatsapp', 'institution', 'level', 'service_id',
        'topic', 'message', 'deadline', 'status', 'source', 'ip_address', 'consented_at',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return ['consented_at' => 'datetime'];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function getWhatsappLinkAttribute(): string
    {
        $number = preg_replace('/\D/', '', $this->whatsapp);
        if (str_starts_with($number, '0')) {
            $number = '62'.substr($number, 1);
        }

        return "https://wa.me/{$number}";
    }
}
