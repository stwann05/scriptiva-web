<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi bisnis Scriptiva
|--------------------------------------------------------------------------
| Data perusahaan, kontak, flag tampilan harga, dan tarif dasar kalkulator
| estimasi biaya. Nilai tarif di bawah adalah CONTOH — ganti dengan tarif
| resmi sebelum website diluncurkan.
*/

return [

    'company' => [
        'name' => 'PT Scriptiva Research Indonesia',
        'short_name' => 'Scriptiva',
        'tagline' => 'Pendampingan riset akademik yang jujur, terarah, dan berbasis data.',
        'city' => 'Yogyakarta',
        'address' => env('SCRIPTIVA_ADDRESS', 'Yogyakarta, Indonesia'),
        'email' => env('SCRIPTIVA_EMAIL', 'halo@scriptiva.co.id'),
        'phone' => env('SCRIPTIVA_PHONE', ''),
        'whatsapp' => env('SCRIPTIVA_WHATSAPP', ''),
        'maps_embed' => env('SCRIPTIVA_MAPS_EMBED', ''),
        'legal' => [
            // Lengkapi sesuai dokumen legalitas PT
            'nib' => 'NIB: (isi nomor NIB)',
            'akta' => 'Akta Pendirian: (isi nomor & tanggal akta)',
            'sk_kemenkumham' => 'SK Kemenkumham: (isi nomor SK)',
        ],
        'social' => [
            'instagram' => 'https://instagram.com/',
            'linkedin' => 'https://linkedin.com/',
        ],
    ],

    'admin_email' => env('SCRIPTIVA_ADMIN_EMAIL', 'admin@scriptiva.co.id'),

    // Ditandai di draf: "dikonfirmasi apakah harga ditampilkan"
    'show_prices' => (bool) env('SCRIPTIVA_SHOW_PRICES', true),

    /*
    | Kalkulator estimasi biaya (Livewire CostEstimator)
    | base: tarif dasar per layanan & jenjang (Rupiah)
    | multipliers: pengali tambahan
    */
    'estimator' => [
        'levels' => [
            's1' => 'S1 / Skripsi',
            's2' => 'S2 / Tesis',
            's3' => 'S3 / Disertasi',
        ],
        'base' => [
            'pendampingan-skripsi' => ['s1' => 1_500_000],
            'pendampingan-tesis-dan-disertasi' => ['s2' => 3_000_000, 's3' => 6_000_000],
            'pendampingan-artikel-jurnal' => ['s1' => 1_500_000, 's2' => 2_000_000, 's3' => 2_500_000],
            'pengolahan-data-statistika' => ['s1' => 500_000, 's2' => 800_000, 's3' => 1_200_000],
        ],
        'scopes' => [
            'konsultasi' => ['label' => 'Konsultasi & review saja', 'factor' => 0.6],
            'sebagian' => ['label' => 'Pendampingan sebagian bab', 'factor' => 1.0],
            'penuh' => ['label' => 'Pendampingan penuh hingga selesai', 'factor' => 1.8],
        ],
        'analyses' => [
            'deskriptif' => ['label' => 'Statistik deskriptif / uji beda', 'add' => 0],
            'regresi' => ['label' => 'Regresi / korelasi', 'add' => 300_000],
            'sem' => ['label' => 'SEM-PLS / CB-SEM', 'add' => 750_000],
            'panel' => ['label' => 'Data panel / ekonometrika', 'add' => 750_000],
            'kualitatif' => ['label' => 'Analisis kualitatif (NVivo/Atlas.ti)', 'add' => 600_000],
        ],
        'urgency' => [
            'normal' => ['label' => 'Normal', 'factor' => 1.0],
            'cepat' => ['label' => 'Prioritas (lebih cepat)', 'factor' => 1.3],
        ],
        // Rentang ditampilkan ±persentase ini dari nilai tengah
        'range' => 0.15,
    ],

];
