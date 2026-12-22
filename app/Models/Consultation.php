<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Consultation extends Model
{
    public const STATUSES = [
        'baru' => 'Baru',
        'dihubungi' => 'Sudah dihubungi',
        'sepakat' => 'Sepakat',
        'berjalan' => 'Berjalan',
        'selesai' => 'Sudah selesai',
    ];

    public const LEVELS = [
        's1' => 'S1 / Skripsi',
        's2' => 'S2 / Tesis',
        's3' => 'S3 / Disertasi',
        'lainnya' => 'Lainnya',
    ];

    protected $attributes = ['status' => 'baru'];

    /** Preserve the label on historical records without making it selectable for new records. */
    public static function statusLabel(?string $status): string
    {
        return $status === 'batal' ? 'Batal (lama)' : (self::STATUSES[$status] ?? $status ?? '—');
    }

    /** Follow-up target statuses; Baru remains exclusively the initial status. */
    public static function followUpStatuses(string $role): array
    {
        $allowed = match ($role) {
            'telemarketing' => ['dihubungi', 'sepakat'],
            'operasional' => ['berjalan', 'selesai'],
            'super_admin', 'supervisor' => ['dihubungi', 'sepakat', 'berjalan', 'selesai'],
            default => [],
        };

        return array_intersect_key(self::STATUSES, array_flip($allowed));
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ConsultationAttachment::class);
    }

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
