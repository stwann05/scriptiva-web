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

### Pembaruan panel admin: klien WhatsApp dan hak akses

- Jalankan `php artisan migrate` untuk mengizinkan email, jenjang, dan kebutuhan klien WhatsApp yang belum diketahui. Form publik tetap menggunakan validasi asalnya.
- Buka **Konsultasi → Tambah / impor klien** untuk mengisi nama dan nomor WhatsApp secara manual, atau unduh template untuk mengimpor hingga 500 klien dari CSV UTF-8 (maks. 2 MB). Excel dapat digunakan untuk menyiapkan file lalu menyimpan sebagai CSV UTF-8. Kolom `nama` dan `whatsapp` wajib; `layanan` menggunakan slug yang ditampilkan di formulir. Jika sebuah baris tidak valid, seluruh impor ditolak. Impor tidak mengubah atau menggabungkan konsultasi sebelumnya dan tidak mengirim pesan otomatis ke WhatsApp/email.
- Semua konsultasi WhatsApp baru berstatus `baru`; status `batal` tidak lagi ditawarkan untuk pembaruan atau filter. Konsultasi lama berstatus batal tetap disimpan dan dapat dilihat dari daftar Semua.
- Super Admin dapat membuat akun dengan role **Operasional**, yang memiliki izin yang sama dengan Supervisor. Profil Saya hanya tersedia untuk Super Admin; pemulihan kata sandi melalui halaman login masih tersedia bagi akun aktif.
- Jalankan `php artisan test --filter='ScriptivaAccessTest|WhatsAppConsultationTest|ScriptivaRecoveryTest|AdminTest'` untuk pengujian fitur panel admin.

### Lampiran dokumen dan tindak lanjut menurut role

- Jalankan migration baru: `php artisan migrate`. Form input manual WhatsApp mendukung hingga 10 dokumen PDF, DOCX, atau XLSX (maksimal 10 MB per dokumen). File disimpan di disk lokal privat, bukan disk public. Dokumen muncul pada detail konsultasi dan dapat diunduh oleh role yang mempunyai akses konsultasi. File tidak dikirim ke WhatsApp/email atau diproses isinya.
- Jika unggahan besar ditolak PHP sebelum masuk ke Laravel, periksa `php --ini` dan konfigurasi PHP aktif: `upload_max_filesize = 10M`, `post_max_size = 110M`, serta `max_file_uploads = 10` atau lebih. Sesuaikan juga batas request web server jika diperlukan. Setelah mengubah php.ini, restart Laragon.
- Status Baru tetap menjadi status awal dan filter daftar. Pada card Tindak lanjut, Telemarketing hanya dapat memilih Sudah dihubungi dan Sepakat; Operasional hanya Berjalan dan Sudah selesai; Supervisor dan Super Admin dapat memilih keempatnya. Memilih "Tidak mengubah status" hanya menyimpan catatan. Pembatasan target status berlaku juga pada request backend.
- Status lama `sepakat` dipertahankan dan ditampilkan sebagai Sepakat. Apabila layanan sebenarnya sudah berjalan, Operasional/Supervisor/Super Admin dapat mengubahnya secara manual ke Berjalan; migration tidak menebak tahap klien lama.
- Uji fitur baru: `php artisan test --filter="ConsultationAttachmentTest|ConsultationFollowUpTest|WhatsAppConsultationTest"`.

### Unduh cepat dokumen dan statistik dashboard

- Pada tabel konsultasi, klien berstatus **Berjalan** dengan dokumen memiliki aksi Unduh file. Jika lebih dari satu dokumen, aksi membuka daftar file untuk diunduh satu per satu. Tidak membuat ZIP. Akses file tetap melalui route admin terautentikasi yang memeriksa hubungan file dengan konsultasi; unduhan pada detail konsultasi tetap tersedia seperti sebelumnya.
- Klien aktif dihitung dari konsultasi dengan status `berjalan` saja, termasuk pada dashboard Telemarketing dan Operasional.
- Pengunjung website hanya tersedia di dashboard Super Admin dan Supervisor. Middleware mencatat satu sesi pengunjung yang berhasil mengakses halaman HTML publik. Refresh atau berpindah halaman dalam sesi yang sama tidak menambah angka. Sesi baru dapat dihitung kembali, sehingga angka bukan jumlah individu unik. Sesi staf yang sudah login, request SEO, HEAD dan prefetch tidak dicatat. Bot yang memakai sesi seperti pengunjung tidak seluruhnya dapat dibedakan. Statistik dimulai setelah migration `2026_12_21_000003_create_website_visits_table` terpasang dan middleware aktif, tanpa data historis atau layanan pelacakan pihak ketiga.
- Jalankan `php artisan migrate` dan `php artisan test --filter="WebsiteVisitorDashboardTest|ConsultationAttachmentTest"` untuk migrasi dan pengujian.

## Client Management V2

Branch pengembangan: `feature/client-management-v2`.

### Instalasi dan keselamatan data

1. Buat backup database **dan** direktori storage privat. Uji pada database staging, bukan database klien produksi.
2. Pastikan PHP 8.3+ memiliki ekstensi DOM, mbstring, fileinfo, XML dan driver database yang sesuai; lingkungan test membutuhkan PDO SQLite.
3. Jalankan `composer install`, `npm ci`, `npm run build`, lalu `php artisan migrate` pada staging.
4. Jalankan `php artisan test` sebelum deployment. Periksa secara manual peran staf, backup, restore, pengiriman SMTP dan unggah dokumen.

Migration V2 menambah `whatsapp_normalized`, `deleted_at`, `consultation_histories` dan mutex intake. Nomor dan status lama tidak ditimpa. Riwayat lama hanya mencatat snapshot saat migrasi, bukan mengarang tanggal atau aktor perubahan sebelumnya. Rollback ditolak apabila ada riwayat baru atau arsip, supaya tidak menghilangkan data.

### Perubahan perilaku

- Di detail, pilih **Edit klien** untuk memperbarui identitas dan kebutuhan. Status dan catatan tidak dapat diubah melalui route edit identitas.
- Manual, edit nomor baru dan CSV memeriksa nomor WhatsApp yang telah dinormalisasi, termasuk arsip dan duplikasi di satu file CSV. Jika ditemukan, operasi ditolak sampai pengguna mengonfirmasi. Unggah kembali file saat validasi meminta konfirmasi. Duplikasi yang disetujui membuat catatan konsultasi terpisah, tidak menggabungkan data lama. Form publik tetap dapat dikirim tanpa membocorkan keberadaan klien lain.
- Tambahkan atau ganti lampiran pada detail klien; batas total 10 dokumen, masing-masing 10 MB. Dokumen tetap privat, penggantian hanya mengganti file yang diperiksa hubungannya. Supervisor, Operasional dan Super Admin juga dapat menghapus dokumen.
- Catatan tindak lanjut kini ditambahkan ke riwayat. Kolom catatan lama tetap menyimpan catatan terkini untuk kompatibilitas daftar dan ekspor CSV.
- Status normal harus berurutan: Baru → Sudah dihubungi → Sepakat → Berjalan → Sudah selesai. Telemarketing mengizinkan dua tahap pertama, Operasional dua tahap terakhir, Supervisor/Super Admin seluruh tahap. Status Batal lama boleh dipulihkan ke Sudah dihubungi oleh Supervisor/Super Admin. Status selesai tidak dapat dikembalikan secara langsung.
- Aksi DELETE konsultasi sekarang mengarsipkan, bukan menghapus permanen. Arsip tidak dihitung di daftar/dasbor/ekspor aktif dan tidak dapat diubah atau diunduh sebelum dipulihkan. Supervisor, Operasional dan Super Admin dapat membuka tab Arsip dan memulihkan konsultasi utuh. Telemarketing tidak dapat membuka arsip, memulihkan, atau menghapus dokumen. Tidak ada penghapusan permanen konsultasi dari UI.
- Isi HTML artikel/layanan dibersihkan ketika ditampilkan. Format teks umum, tabel, tautan HTTP(S)/path lokal dan gambar aman didukung; atribut kustom dan markup aktif seperti script, iframe, SVG dan handler event dihapus. JSON-LD juga meng-escape karakter HTML berisiko.
- Konfigurasi reverse proxy dan SMTP produksi belum diubah. Sesuaikan dengan jaringan hosting yang sebenarnya.

### Pengujian fokus

```bash
php artisan test --filter='ClientManagementV2Test|ConsultationFollowUpTest|ConsultationAttachmentTest|WhatsAppConsultationTest|ScriptivaAccessTest|SafeContentTest'
php artisan test
```

## Sprint 02: Project Management V1 dan Kelas Webinar

Setelah mencadangkan database dan penyimpanan privat, jalankan:

```bash
php artisan migrate
php artisan db:seed --class=ResearchClassSeeder
php artisan optimize:clear
php artisan test
npm run build
```

Seeder bersifat opsional, idempoten dan tidak menimpa data kelas yang sudah ada.
Research Class by Scriptiva dibuat sebagai **draf** dengan jadwal 8 sesi Februari
2027 dan 7 paket sesuai referensi pendaftaran. Super Admin atau Supervisor
harus memeriksa kembali jadwal, harga, rekening resmi, serta kebijakan
privasi sebelum mencentang Publikasikan kelas dan Buka pendaftaran.

### Proyek

- Super Admin dan Supervisor membuat proyek dari klien aktif berstatus Sepakat atau Berjalan,
  menetapkan petugas operasional aktif, mengatur deadline, membuat tugas,
  serta meninjau riwayat revisi dan aktivitas.
- Satu proyek per klien pada V1. Status proyek terpisah dari status konsultasi.
- Operasional hanya dapat melihat proyek yang menjadi tanggung jawabnya atau
  memiliki tugas yang ditugaskan kepadanya. Petugas mengubah status tugas sendiri;
  penanggung jawab dapat mengubah status proyek dan mengelola revisi.
- Progres dihitung berdasarkan jumlah tugas selesai. Penyelesaian proyek
  memerlukan minimal satu tugas, seluruh tugas selesai dan tidak ada revisi terbuka.
- Pengarsipan klien tidak menghapus proyek atau riwayatnya.

### Webinar

- Menu publik /kelas menampilkan kelas terbit, jadwal, dan formulir pendaftaran.
  Paket dari satu jenis kelas saja, tanpa sesi ganda. Harga dan sesi disalin ke
  pesanan berdasarkan database (bukan harga yang dikirim browser).
- Pembayaran transfer bank manual. Setelah membuat pesanan, peserta menyimpan
  Order ID dan informasi rekening. Bukti JPG, PNG atau PDF (maksimum 5 MB)
  dapat dikirim ulang dengan Order ID dan email, selama belum terverifikasi.
- Hanya Super Admin dan Supervisor yang dapat mengelola kelas, sesi, paket,
  peserta, mengunduh bukti privat, memverifikasi/menolak, dan mengekspor CSV.
- Jika bukti ditolak, pengelola menghubungi peserta melalui kanal komunikasi
  yang tersedia; V1 tidak mengirim notifikasi otomatis atau mengintegrasikan
  payment gateway/QRIS. Jangan meminta PIN atau informasi login pembayaran.
- Bukti transfer berada di disk Laravel `local` (privat), bukan disk public.
  Cadangkan database beserta file privat dan setel HTTPS pada production.
  Tentukan kebijakan retensi peserta/bukti pembayaran sebelum go-live.
- Tidak tersedia penghapusan proyek/pesanan dari panel V1 agar jejak tetap utuh.
  Rollback tabel berisi proyek atau pesanan ditolak; gunakan backup untuk
  pemulihan terencana.

```bash
php artisan test --filter=ProjectManagementTest
php artisan test --filter=WebinarRegistrationTest
```
