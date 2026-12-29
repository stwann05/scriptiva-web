<?php

namespace App\Models;

use App\Support\AdminPermissions;
use App\Support\WhatsAppConsultation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Consultation extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (self $client) {
            $client->whatsapp_normalized = WhatsAppConsultation::normalizePhone($client->whatsapp);
        });
    }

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
        $allowed = [];
        if (AdminPermissions::has($role, 'clients.sales')) {
            $allowed = ['dihubungi', 'sepakat'];
        }
        if (AdminPermissions::has($role, 'clients.delivery')) {
            $allowed = array_merge($allowed, ['berjalan', 'selesai']);
        }

        return array_intersect_key(self::STATUSES, array_flip($allowed));
    }

    public function nextStatuses(string $role): array
    {
        $next = match ($this->status) {
            'baru' => 'dihubungi',
            'dihubungi' => 'sepakat',
            'sepakat' => 'berjalan',
            'berjalan' => 'selesai',
            'batal' => AdminPermissions::has($role, 'clients.legacy') ? 'dihubungi' : null,
            default => null,
        };

        return $next === null ? [] : array_intersect_key(self::followUpStatuses($role), [$next => true]);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ConsultationHistory::class);
    }

    public function recordHistory(string $event, ?User $actor = null, ?string $note = null, ?string $from = null, ?string $to = null): void
    {
        $this->histories()->create([
            'event' => $event, 'actor_id' => $actor?->id, 'actor_name' => $actor?->name,
            'note' => $note, 'from_status' => $from, 'to_status' => $to,
            'created_at' => now(),
        ]);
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
