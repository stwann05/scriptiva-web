<?php

namespace Database\Seeders;

use App\Models\Webinar;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ResearchClassSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            if (Webinar::where('slug', 'research-class-by-scriptiva')->exists()) {
                return;
            }
            $w = Webinar::create([
                'title' => 'Research Class by Scriptiva',
                'slug' => 'research-class-by-scriptiva',
                'description' => 'Kelas riset kualitatif dan kuantitatif dalam delapan sesi bersama mentor Scriptiva.',
                'is_published' => false, 'registration_open' => false,
                'payment_methods' => [
                    'bca' => ['label' => 'Bank BCA', 'number' => '3570862013', 'holder' => 'PT Scriptiva Research Indonesia'],
                    'mandiri' => ['label' => 'Bank Mandiri', 'number' => '1800008886667', 'holder' => 'PT Scriptiva Research Indonesia'],
                ],
            ]);
            $aditya = 'Aditya Wicaksono, S.S., M.A.';
            $abdurrahman = 'Abdurrahman Alauddin, S.E., M.A.';
            $dyah = 'Dyah Fitri Hapsari, S.I.P., M.P.A.';
            $schedule = [
                [6, 'Menggali Fenomena Penelitian: Menemukan Masalah dan Fokus Penelitian Kualitatif', $aditya],
                [7, 'Menjelajahi Proses Penelitian: Pendekatan, Informan, dan Teknik Pengumpulan Data', $aditya],
                [13, 'Menemukan Gap Research: Dari Fenomena hingga Rumusan Masalah', $abdurrahman],
                [14, 'Membangun Kerangka Penelitian: Variabel, Hipotesis, dan Kerangka Konseptual', $abdurrahman],
                [20, 'Membongkar Data Kualitatif: Teknik Pengkodean, Kategorisasi, dan Analisis Tema', $dyah],
                [21, 'Merangkai Temuan Penelitian: Interpretasi, Validitas, dan Pembahasan Hasil', $dyah],
                [27, 'Mengukur Variabel Penelitian: Indikator, Instrumen, dan Teknik Sampling', $abdurrahman],
                [28, 'Mengungkap Makna di Balik Angka: Pemilihan Teknik Analisis dan Interpretasi Data', $abdurrahman],
            ];
            $ids = [];
            foreach ($schedule as $i => [$day,$title,$mentor]) {
                $date = sprintf('2027-02-%02d', $day);
                $session = $w->sessions()->create(['number' => $i + 1, 'title' => $title, 'mentor' => $mentor, 'starts_at' => $date.' 10:00:00', 'ends_at' => $date.' 12:00:00']);
                $ids[$i + 1] = $session->id;
            }
            foreach ([
                ['single', 'Single Class: Sesi 1 & 2', 100000, [1, 2]],
                ['single', 'Single Class: Sesi 3 & 4', 100000, [3, 4]],
                ['single', 'Single Class: Sesi 5 & 6', 100000, [5, 6]],
                ['single', 'Single Class: Sesi 7 & 8', 100000, [7, 8]],
                ['track', 'Research Track: Kualitatif', 180000, [1, 2, 5, 6]],
                ['track', 'Research Track: Kuantitatif', 180000, [3, 4, 7, 8]],
                ['full', 'Full Access', 350000, range(1, 8)],
            ] as [$tier,$name,$price,$numbers]) {
                $w->packages()->create(['tier' => $tier, 'name' => $name, 'price' => $price, 'session_ids' => array_map(fn ($n) => $ids[$n], $numbers), 'is_active' => true]);
            }
        });
    }
}
