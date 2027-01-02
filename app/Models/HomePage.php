<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Isi halaman utama yang dapat diubah dari panel admin (satu baris di tabel). */
class HomePage extends Model
{
    public const SLIDES = [1, 2, 3];

    /**
     * Kelompok formulir => [kunci => [label, teks bawaan, panjang maksimum, wajib diisi?]].
     * Validasi, formulir admin, dan nilai bawaan semuanya dibaca dari sini.
     */
    public const FIELDS = [
        'Bagian atas' => [
            'hero_badge' => ['Label kecil di atas judul', 'Jasa pendampingan riset di Yogyakarta', 80, false],
            'hero_title_start' => ['Judul: awal (putih)', 'Selesaikan penelitian Anda dengan', 100, true],
            'hero_title_blue' => ['Judul: sorotan biru', 'arah yang jelas', 60, false],
            'hero_title_middle' => ['Judul: penghubung (putih)', 'dan', 60, false],
            'hero_title_yellow' => ['Judul: sorotan kuning', 'data yang tepat', 60, false],
            'hero_title_end' => ['Judul: tanda baca akhir', '.', 5, false],
            'hero_lead' => ['Paragraf', 'Pendampingan skripsi, tesis, disertasi, artikel jurnal, dan pengolahan data statistika dengan menjunjung integritas akademik. Anda tetap penulisnya, kami pendampingnya.', 400, false],
            'hero_button_primary' => ['Tombol kuning (ke formulir konsultasi)', 'Konsultasi Gratis', 40, true],
            'hero_button_secondary' => ['Tombol kedua (ke halaman layanan)', 'Lihat Layanan', 40, true],
        ],
        'Layanan' => [
            'services_eyebrow' => ['Label kecil', 'Layanan', 60, false],
            'services_title' => ['Judul', 'Pendampingan untuk setiap tahap riset', 120, true],
            'services_lead' => ['Paragraf', 'Pilih layanan sesuai kebutuhan, atau konsultasikan dulu agar kami bantu menentukan.', 300, false],
        ],
        'Keunggulan' => [
            'why_eyebrow' => ['Label kecil', 'Mengapa Scriptiva', 60, false],
            'why_title' => ['Judul', 'Pendampingan yang jujur dan terukur', 120, true],
            'why_1_title' => ['Poin 1: judul', 'Integritas akademik', 80, true],
            'why_1_text' => ['Poin 1: isi', 'Kami mendampingi, bukan menggantikan. Karya tetap milik Anda.', 200, true],
            'why_2_title' => ['Poin 2: judul', 'Konsultan sesuai bidang', 80, true],
            'why_2_text' => ['Poin 2: isi', 'Didampingi konsultan berlatar S2/S3 yang relevan dengan topik Anda.', 200, true],
            'why_3_title' => ['Poin 3: judul', 'Kuat di analisis data', 80, true],
            'why_3_text' => ['Poin 3: isi', 'SPSS, SmartPLS, AMOS, EViews, Stata, R, hingga NVivo.', 200, true],
            'why_4_title' => ['Poin 4: judul', 'Rahasia terjaga', 80, true],
            'why_4_text' => ['Poin 4: isi', 'Data dan naskah hanya diakses tim yang menangani.', 200, true],
        ],
        'Alur kerja' => [
            'steps_eyebrow' => ['Label kecil', 'Alur kerja', 60, false],
            'steps_title' => ['Judul', 'Empat langkah sederhana', 120, true],
            'step_1' => ['Langkah 1', 'Konsultasi awal', 80, true],
            'step_2' => ['Langkah 2', 'Kesepakatan cakupan', 80, true],
            'step_3' => ['Langkah 3', 'Proses pendampingan', 80, true],
            'step_4' => ['Langkah 4', 'Revisi & selesai', 80, true],
        ],
        'Testimoni, artikel, dan ajakan penutup' => [
            'testimonials_eyebrow' => ['Testimoni: label kecil', 'Testimoni', 60, false],
            'testimonials_title' => ['Testimoni: judul', 'Kata mereka yang pernah kami dampingi', 120, true],
            'articles_eyebrow' => ['Artikel: label kecil', 'Artikel', 60, false],
            'articles_title' => ['Artikel: judul', 'Belajar metodologi & statistik', 120, true],
            'cta_title' => ['Ajakan penutup: judul', 'Siap memulai penelitian Anda dengan lebih terarah?', 120, true],
            'cta_lead' => ['Ajakan penutup: paragraf', 'Konsultasi awal gratis. Ceritakan kebutuhan Anda, kami bantu petakan langkahnya.', 300, false],
        ],
    ];

    private const SLIDE_DEFAULTS = [
        'slide_seconds' => 5,
        'slide_1_image' => null,
        'slide_1_alt' => 'Mahasiswa mengerjakan penelitian di depan laptop',
        'slide_2_image' => null,
        'slide_2_alt' => 'Konsultan dan mahasiswa berdiskusi tentang penelitian',
        'slide_3_image' => null,
        'slide_3_alt' => 'Mahasiswa merayakan kelulusan dengan toga',
    ];

    protected $fillable = ['content'];

    protected $casts = ['content' => 'array'];

    public static function current(): self
    {
        return static::query()->oldest('id')->first() ?? new self(['content' => []]);
    }

    /** Isi tersimpan, dilengkapi teks bawaan untuk kunci yang belum pernah disimpan. */
    public function values(): array
    {
        $defaults = array_map(fn ($field) => $field[1], array_merge(...array_values(self::FIELDS)));

        return array_merge($defaults, self::SLIDE_DEFAULTS, $this->content ?? []);
    }

    /** @return list<array{url: string, alt: string}> */
    public function slides(): array
    {
        $values = $this->values();

        return array_map(fn ($i) => [
            'url' => asset($values["slide_{$i}_image"] ? 'storage/'.$values["slide_{$i}_image"] : "images/home/slide-{$i}.svg"),
            'alt' => $values["slide_{$i}_alt"],
        ], self::SLIDES);
    }
}
