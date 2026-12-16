<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Package extends Model
{
    protected $fillable = [
        'service_id', 'name', 'price_from', 'price_to', 'price_unit',
        'duration', 'features', 'is_featured', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'is_featured' => 'boolean',
            'price_from' => 'integer',
            'price_to' => 'integer',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** Label harga siap tampil, mis. "Rp1,5 jt – Rp3 jt / per bab". */
    public function getPriceLabelAttribute(): string
    {
        if (! config('scriptiva.show_prices') || ! $this->price_from) {
            return 'Hubungi kami';
        }

        $label = rupiah($this->price_from);

        if ($this->price_to && $this->price_to > $this->price_from) {
            $label .= ' – '.rupiah($this->price_to);
        }

        return $this->price_unit ? "{$label} / {$this->price_unit}" : $label;
    }
}
