<?php

namespace App\Support;

use App\Models\Consultation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ConsultationIntake
{
    /** Call inside a transaction, before any client reads or writes. */
    public static function lock(): void
    {
        DB::table('consultation_intake_mutex')->where('id', 1)->lockForUpdate()->first();
    }

    /** Reject duplicates unless the operator explicitly confirms. Archived records also count. */
    public static function check(array $rows, bool $confirmed, ?int $except = null, string $errorKey = 'whatsapp'): void
    {
        $phones = array_column($rows, 'whatsapp');
        $duplicates = Consultation::withTrashed()->whereIn('whatsapp_normalized', $phones)
            ->when($except !== null, fn ($q) => $q->whereKeyNot($except))
            ->distinct()->pluck('whatsapp_normalized')->all();
        $repeat = array_keys(array_filter(array_count_values($phones), fn ($count) => $count > 1));
        $matches = array_unique(array_merge($duplicates, $repeat));
        if ($matches && !$confirmed) {
            throw ValidationException::withMessages([$errorKey => 'Nomor WhatsApp duplikat ditemukan ('.count($matches).' nomor, termasuk arsip atau baris CSV berulang). Periksa data klien, lalu centang konfirmasi jika memang ingin melanjutkan. Tidak ada data yang disimpan.']);
        }
    }
}
