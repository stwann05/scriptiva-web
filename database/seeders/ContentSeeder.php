<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Faq;
use App\Models\PortfolioItem;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Konten awal/contoh. Semua angka harga, testimoni, dan portofolio di bawah
 * adalah PLACEHOLDER — ganti dengan data resmi Scriptiva sebelum peluncuran.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            [
                'title' => 'Pendampingan Skripsi',
                'slug' => 'pendampingan-skripsi',
                'icon' => 'graduation',
                'excerpt' => 'Bimbingan terstruktur dari perumusan masalah, metode, hingga siap sidang — Anda tetap menjadi penulis utama.',
                'features' => ['Konsultasi judul & rumusan masalah', 'Review Bab 1–5 dengan catatan perbaikan', 'Pendampingan analisis data', 'Simulasi tanya-jawab sidang'],
                'packages' => [
                    ['name' => 'Konsultasi', 'price_from' => 750_000, 'price_unit' => 'per sesi paket', 'duration' => '2 minggu', 'features' => ['4 sesi daring @60 menit', 'Review 1 bab']],
                    ['name' => 'Reguler', 'price_from' => 1_500_000, 'price_to' => 3_000_000, 'duration' => '1–2 bulan', 'is_featured' => true, 'features' => ['Pendampingan Bab 1–3', 'Review instrumen', 'Revisi sesuai catatan dosen']],
                    ['name' => 'Penuh', 'price_from' => 3_500_000, 'price_to' => 5_000_000, 'duration' => '2–4 bulan', 'features' => ['Pendampingan Bab 1–5', 'Pengolahan data', 'Persiapan sidang']],
                ],
            ],
            [
                'title' => 'Pendampingan Tesis dan Disertasi',
                'slug' => 'pendampingan-tesis-dan-disertasi',
                'icon' => 'book',
                'excerpt' => 'Pendampingan riset pascasarjana: penajaman research gap, kerangka teori, desain metode, dan analisis lanjutan.',
                'features' => ['Pemetaan literatur & research gap', 'Pengembangan hipotesis', 'Desain metode kuantitatif/kualitatif', 'Analisis SEM, data panel, mixed methods'],
                'packages' => [
                    ['name' => 'Tesis (S2)', 'price_from' => 3_000_000, 'price_to' => 7_500_000, 'duration' => '2–4 bulan', 'is_featured' => true, 'features' => ['Pendampingan proposal hingga hasil', 'Analisis data lanjutan']],
                    ['name' => 'Disertasi (S3)', 'price_from' => 6_000_000, 'price_to' => 15_000_000, 'duration' => '3–6 bulan', 'features' => ['Pendampingan bertahap per bab', 'Konsultan bidang S3']],
                ],
            ],
            [
                'title' => 'Pendampingan Artikel Jurnal',
                'slug' => 'pendampingan-artikel-jurnal',
                'icon' => 'document',
                'excerpt' => 'Dari naskah riset menjadi artikel siap submit: pemilihan jurnal, penyesuaian gaya selingkung, hingga respons reviewer.',
                'features' => ['Pemilihan jurnal sesuai scope & indeksasi', 'Penyesuaian author guidelines', 'Proofreading bahasa Inggris akademik', 'Pendampingan respons reviewer'],
                'packages' => [
                    ['name' => 'Review Naskah', 'price_from' => 1_000_000, 'price_unit' => 'per naskah', 'duration' => '1–2 minggu', 'features' => ['Catatan struktur & argumen', 'Rekomendasi jurnal']],
                    ['name' => 'Pendampingan Submit', 'price_from' => 2_000_000, 'price_to' => 4_000_000, 'price_unit' => 'per naskah', 'duration' => '3–6 minggu', 'is_featured' => true, 'features' => ['Penyesuaian template', 'Respons reviewer 1 putaran']],
                ],
            ],
            [
                'title' => 'Pengolahan Data Statistika',
                'slug' => 'pengolahan-data-statistika',
                'icon' => 'chart',
                'excerpt' => 'Analisis data yang benar dan dapat dipertanggungjawabkan: SPSS, SmartPLS, AMOS, EViews, Stata, R, hingga NVivo.',
                'features' => ['Uji validitas & reliabilitas', 'Uji asumsi klasik & regresi', 'SEM-PLS / CB-SEM, moderasi & mediasi', 'Data panel & ekonometrika', 'Interpretasi hasil dalam bahasa akademik'],
                'packages' => [
                    ['name' => 'Dasar', 'price_from' => 500_000, 'price_unit' => 'per analisis', 'duration' => '3–5 hari', 'features' => ['Deskriptif, uji beda, korelasi', 'Output + interpretasi']],
                    ['name' => 'Menengah', 'price_from' => 800_000, 'price_to' => 1_500_000, 'price_unit' => 'per analisis', 'duration' => '5–7 hari', 'is_featured' => true, 'features' => ['Regresi berganda & asumsi klasik', 'Moderasi/mediasi (PROCESS)']],
                    ['name' => 'Lanjutan', 'price_from' => 1_500_000, 'price_to' => 3_000_000, 'price_unit' => 'per analisis', 'duration' => '7–14 hari', 'features' => ['SEM-PLS / CB-SEM', 'Data panel', 'Sesi penjelasan hasil']],
                ],
            ],
        ];

        foreach ($services as $i => $data) {
            $packages = $data['packages'];
            unset($data['packages']);

            $service = Service::updateOrCreate(['slug' => $data['slug']], [
                ...$data,
                'body' => '<p>'.$data['excerpt'].'</p><p>Setiap pendampingan dimulai dengan konsultasi awal gratis untuk memetakan kebutuhan, tenggat, dan ketentuan kampus Anda. Kami menjunjung integritas akademik: klien tetap menjadi penulis dan pemilik karya.</p>',
                'meta_description' => $data['excerpt'],
                'sort_order' => $i,
            ]);

            $service->packages()->delete();
            foreach ($packages as $j => $p) {
                $service->packages()->create([...$p, 'sort_order' => $j]);
            }
        }

        $testimonials = [
            ['name' => 'R. A.', 'role' => 'Mahasiswa S2 Manajemen', 'institution' => 'PTN di Yogyakarta', 'quote' => 'Penjelasan analisis SEM-PLS-nya runtut sehingga saya bisa mempertahankan hasilnya sendiri di depan penguji.'],
            ['name' => 'D. P.', 'role' => 'Mahasiswa S1 Psikologi', 'institution' => 'PTS di Jawa Tengah', 'quote' => 'Dibantu merapikan rumusan masalah dan instrumen. Bimbingan dosen jadi jauh lebih lancar.'],
            ['name' => 'M. S.', 'role' => 'Dosen', 'institution' => 'Universitas di Sumatera', 'quote' => 'Pendampingan submit artikel sangat membantu memahami ekspektasi reviewer jurnal bereputasi.'],
        ];
        foreach ($testimonials as $i => $t) {
            Testimonial::updateOrCreate(['name' => $t['name'], 'role' => $t['role']], [...$t, 'rating' => 5, 'has_consent' => true, 'is_featured' => true, 'sort_order' => $i]);
        }

        $portfolio = [
            ['field' => 'Manajemen SDM', 'level' => 'S2', 'analysis' => 'SEM-PLS'],
            ['field' => 'Akuntansi', 'level' => 'S1', 'analysis' => 'Data panel'],
            ['field' => 'Psikologi', 'level' => 'S1', 'analysis' => 'Regresi & moderasi'],
            ['field' => 'Pendidikan', 'level' => 'S2', 'analysis' => 'Uji beda & ANOVA'],
            ['field' => 'Kesehatan Masyarakat', 'level' => 'S1', 'analysis' => 'Regresi logistik'],
            ['field' => 'Ilmu Ekonomi', 'level' => 'S3', 'analysis' => 'Ekonometrika'],
            ['field' => 'Komunikasi', 'level' => 'Jurnal', 'analysis' => 'Kualitatif (NVivo)'],
            ['field' => 'Sistem Informasi', 'level' => 'S2', 'analysis' => 'CB-SEM (AMOS)'],
        ];
        PortfolioItem::query()->delete();
        foreach ($portfolio as $i => $p) {
            PortfolioItem::create([...$p, 'sort_order' => $i]);
        }

        $faqs = [
            ['biaya', 'Berapa biaya pendampingan?', 'Biaya bergantung pada jenjang, cakupan, dan tingkat analisis. Gunakan kalkulator estimasi di halaman Paket & Harga, lalu konsultasikan untuk penawaran final.'],
            ['biaya', 'Apakah konsultasi awal berbayar?', 'Konsultasi awal untuk memetakan kebutuhan tidak dipungut biaya.'],
            ['durasi', 'Berapa lama proses pendampingan?', 'Rata-rata 2 minggu hingga 4 bulan, tergantung cakupan dan kecepatan umpan balik dari dosen pembimbing.'],
            ['kerahasiaan', 'Apakah data dan naskah saya dirahasiakan?', 'Ya. Data klien hanya diakses konsultan yang menangani dan tidak dibagikan ke pihak lain. Rincian ada di Kebijakan Privasi.'],
            ['revisi', 'Bagaimana jika ada revisi dari dosen?', 'Revisi yang masih dalam cakupan kesepakatan awal kami dampingi tanpa biaya tambahan selama masa layanan.'],
            ['pembayaran', 'Metode pembayaran apa saja yang tersedia?', 'Transfer bank dan dompet digital. Pembayaran dapat dibagi bertahap sesuai termin yang disepakati.'],
            ['umum', 'Apakah Scriptiva mengerjakan skripsi untuk saya?', 'Tidak. Kami mendampingi dan mengajarkan prosesnya; Anda tetap penulis dan pemilik karya, sesuai prinsip integritas akademik.'],
        ];
        Faq::query()->delete();
        foreach ($faqs as $i => [$cat, $q, $a]) {
            Faq::create(['category' => $cat, 'question' => $q, 'answer' => $a, 'sort_order' => $i]);
        }

        $author = User::first();
        $articles = [
            ['Memilih Uji Statistik yang Tepat untuk Penelitian Kuantitatif', 'uji-statistik', 'Panduan ringkas memilih uji berdasarkan skala data, jumlah kelompok, dan tujuan penelitian.'],
            ['Cara Menyusun Research Gap yang Meyakinkan', 'metodologi', 'Langkah praktis memetakan literatur dan merumuskan celah penelitian yang layak diteliti.'],
            ['Uji Asumsi Klasik di SPSS: Langkah dan Interpretasi', 'perangkat-lunak', 'Normalitas, multikolinearitas, heteroskedastisitas, dan autokorelasi — lengkap dengan cara membaca output.'],
            ['7 Kebiasaan Menulis yang Mempercepat Penyelesaian Skripsi', 'tips-menulis', 'Strategi sederhana menjaga ritme menulis tanpa mengorbankan kualitas.'],
        ];
        foreach ($articles as $i => [$title, $cat, $excerpt]) {
            Article::updateOrCreate(['slug' => \Illuminate\Support\Str::slug($title)], [
                'author_id' => $author?->id,
                'title' => $title,
                'category' => $cat,
                'excerpt' => $excerpt,
                'body' => "<p>{$excerpt}</p><h2>Pendahuluan</h2><p>Isi artikel contoh. Ganti dengan konten edukasi asli Scriptiva.</p><h2>Langkah-langkah</h2><ol><li>Langkah pertama.</li><li>Langkah kedua.</li><li>Langkah ketiga.</li></ol><h2>Kesimpulan</h2><p>Ringkasan dan ajakan konsultasi.</p>",
                'reading_minutes' => 5 + $i,
                'published_at' => now()->subDays(($i + 1) * 5),
            ]);
        }
    }
}
