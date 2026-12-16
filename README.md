# Website Scriptiva Research Indonesia

Starter project website **PT Scriptiva Research Indonesia** (Yogyakarta).

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel 13 (PHP ≥ 8.3), MySQL / MariaDB |
| Frontend | Blade (server-side rendering, ramah SEO) |
| Interaktif | Livewire (formulir konsultasi, kalkulator estimasi biaya) |
| Interaksi kecil | Alpine.js (menu ponsel, dropdown, FAQ buka-tutup, filter portofolio) — dibundel oleh Livewire |
| Styling | Tailwind CSS v4 + token tema Brand Guideline, dikompilasi Vite |
| Huruf | Montserrat (judul) & Outfit (isi), self-hosted via Fontsource |

## Instalasi

```bash
# 1. Buat database
mysql -u root -p -e "CREATE DATABASE scriptiva CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 2. Siapkan .env lalu sesuaikan DB_* dan SCRIPTIVA_*
cp .env.example .env

# 3. Satu perintah: composer install, key, migrate --seed, storage:link, npm install & build
composer run setup

# 4. Jalankan server + queue worker + log + Vite sekaligus
composer run dev
```

Buka http://localhost:8000. Jalankan tes: `composer test`.

> **Queue wajib berjalan** agar email notifikasi terkirim (`QUEUE_CONNECTION=database`).
> Di produksi jalankan `php artisan queue:work` lewat Supervisor/cron, atau set `QUEUE_CONNECTION=sync` di hosting tanpa worker.

## Peta halaman → route

| Halaman | URL | View |
|---|---|---|
| Beranda | `/` | `pages/home` |
| Tentang Kami | `/tentang-kami` | `pages/about` |
| Layanan (induk) | `/layanan` | `pages/services/index` |
| ├ Pendampingan Skripsi | `/layanan/pendampingan-skripsi` | `pages/services/show` |
| ├ Pendampingan Tesis dan Disertasi | `/layanan/pendampingan-tesis-dan-disertasi` | 〃 |
| ├ Pendampingan Artikel Jurnal | `/layanan/pendampingan-artikel-jurnal` | 〃 |
| └ Pengolahan Data Statistika | `/layanan/pengolahan-data-statistika` | 〃 |
| Alur Layanan | `/alur-layanan` | `pages/process` |
| Paket dan Harga | `/paket-harga` | `pages/pricing` (+ kalkulator Livewire) |
| Portofolio dan Testimoni | `/portofolio` | `pages/portfolio` |
| Artikel/Blog | `/artikel`, `/artikel/{slug}` | `pages/articles/*` |
| FAQ | `/faq` | `pages/faq` |
| Kontak | `/kontak` | `pages/contact` (+ formulir Livewire) |
| Kebijakan Privasi / Ketentuan | `/kebijakan-privasi`, `/ketentuan-layanan` | `pages/legal/*` |
| Sitemap / robots | `/sitemap.xml`, `/robots.txt` | `SeoController` |

## Fitur backend

- **Formulir konsultasi** (`app/Livewire/ConsultationForm.php`): validasi realtime, honeypot + rate limit anti-spam, persetujuan kebijakan privasi, simpan ke tabel `consultations`.
- **Notifikasi email** (`app/Mail`): ke tim (`SCRIPTIVA_ADMIN_EMAIL`, reply-to langsung ke klien + tombol WhatsApp) dan email konfirmasi ke klien. Keduanya diantrikan (queue).
- **Artikel**: kategori (metodologi, uji statistik, tips menulis, perangkat lunak), jadwal terbit (`published_at`), paginasi, artikel terkait.
- **Testimoni**: hanya tampil jika `has_consent = true` (sesuai catatan "dengan izin").
- **Harga**: tabel `packages` per layanan. Flag **`SCRIPTIVA_SHOW_PRICES`** menjawab catatan *"dikonfirmasi apakah harga ditampilkan"* — `false` menyembunyikan harga & kalkulator dan menggantinya dengan "Hubungi kami".
- **Kalkulator estimasi** (`app/Livewire/CostEstimator.php`): tarif diatur di `config/scriptiva.php → estimator`.
- **SEO**: title/description/canonical, Open Graph & Twitter Card, JSON-LD (EducationalOrganization, BreadcrumbList, Service, Article, FAQPage, HowTo), `sitemap.xml` otomatis (cache 1 jam, dibersihkan saat konten berubah), `robots.txt` dinamis (non-production = `noindex`).

## Tema & brand

Semua token ada di `resources/css/app.css` dalam blok `@theme`:

| Token | Hex | Kelas contoh |
|---|---|---|
| `navy` | #233657 | `bg-navy`, `text-navy` |
| `royal` | #012FA7 | `bg-royal` (primer) |
| `ocean` | #066DBC | `text-ocean` (tautan) |
| `sky` | #00B1EC | `text-sky` (aksen) |
| `mist` | #A4C5F2 | `border-mist`, `bg-mist-50` |
| `sun` | #FDBF0F | `bg-sun` (CTA) |
| `font-heading` | Montserrat | judul h1–h4 otomatis |
| `font-sans` | Outfit | teks isi (default body) |

Kelas komponen siap pakai: `container-page`, `btn-primary`, `btn-accent`, `btn-outline`, `card`, `eyebrow`, `form-input`, `form-label`, `prose-scriptiva`.

## Yang perlu dilengkapi sebelum peluncuran

- [ ] Data kontak, alamat, legalitas PT di `.env` & `config/scriptiva.php`
- [ ] Harga & tarif kalkulator resmi (seeder & config masih **contoh**)
- [ ] Testimoni & portofolio asli (dengan izin klien)
- [ ] Profil tim, visi-misi final, logo resmi (`public/favicon.svg`) dan `public/images/og-default.png`
- [ ] Review hukum Kebijakan Privasi (UU PDP No. 27/2022) & Ketentuan Layanan
- [ ] Panel admin untuk mengelola konten (disarankan: Filament)

## Panel admin (`/admin`)

Panel admin dibuat dengan Laravel bawaan, tanpa paket tambahan.

```bash
php artisan migrate                                  # menambah kolom catatan admin
php artisan scriptiva:admin admin@scriptiva.co.id    # buat akun / ganti password
```

Login di `/admin/login`. Menu: Dashboard, Konsultasi (filter status, cari, catatan internal, ekspor CSV), Artikel (draf/terjadwal/terbit, gambar sampul), Layanan & Harga (isi halaman + paket), Testimoni, FAQ, Portofolio.
