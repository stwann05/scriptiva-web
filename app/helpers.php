<?php

if (! function_exists('rupiah')) {
    /**
     * Format angka menjadi Rupiah ringkas: 1500000 → "Rp1,5 jt", 750000 → "Rp750 rb".
     */
    function rupiah(int|float|null $amount, bool $short = true): string
    {
        $amount = (int) ($amount ?? 0);

        if (! $short) {
            return 'Rp'.number_format($amount, 0, ',', '.');
        }

        if ($amount >= 1_000_000) {
            $value = rtrim(rtrim(number_format($amount / 1_000_000, 1, ',', '.'), '0'), ',');

            return "Rp{$value} jt";
        }

        if ($amount >= 1_000) {
            return 'Rp'.number_format($amount / 1_000, 0, ',', '.').' rb';
        }

        return 'Rp'.number_format($amount, 0, ',', '.');
    }
}

if (! function_exists('lines_to_array')) {
    /** Teks "satu poin per baris" (textarea admin) → array tanpa baris kosong. */
    function lines_to_array(?string $text): array
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) $text))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }
}

if (! function_exists('whatsapp_url')) {
    /** Tautan wa.me ke nomor perusahaan dengan pesan awal opsional. */
    function whatsapp_url(?string $message = null): string
    {
        $number = config('scriptiva.company.whatsapp');
        $url = "https://wa.me/{$number}";

        return $message ? $url.'?text='.rawurlencode($message) : $url;
    }
}
