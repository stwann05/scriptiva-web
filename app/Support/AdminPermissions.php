<?php

namespace App\Support;

use App\Models\AdminRole;
use Illuminate\Validation\ValidationException;

class AdminPermissions
{
    // Explicit permissions: new routes are denied to non-super-admin roles until mapped.
    public const GROUPS = [
        'Klien' => [
            'clients.view' => ['Lihat daftar dan detail klien', ['admin.consultations.index', 'admin.consultations.show']],
            'clients.intake' => ['Tambah dan impor klien', ['admin.consultations.create', 'admin.consultations.store', 'admin.consultations.import', 'admin.consultations.template']],
            'clients.identity' => ['Ubah identitas klien', ['admin.consultations.edit', 'admin.consultations.identity']],
            'clients.followup' => ['Simpan catatan tindak lanjut', ['admin.consultations.update']],
            'clients.sales' => ['Status Dihubungi dan Sepakat', []],
            'clients.delivery' => ['Status Berjalan dan Selesai', []],
            'clients.legacy' => ['Pulihkan status Batal lama', []],
            'clients.download' => ['Unduh lampiran klien', ['admin.consultations.attachments.download']],
            'clients.attach' => ['Tambah dan ganti lampiran', ['admin.consultations.attachments.store', 'admin.consultations.attachments.update']],
            'clients.remove_attachment' => ['Hapus lampiran', ['admin.consultations.attachments.destroy']],
            'clients.archive' => ['Arsipkan klien', ['admin.consultations.destroy']],
            'clients.restore' => ['Lihat arsip dan pulihkan klien', ['admin.consultations.restore']],
            'clients.export' => ['Ekspor klien', ['admin.consultations.export']],
            'clients.email' => ['Kirim email konsultasi', ['admin.consultations.email']],
        ],
        'Webinar' => [
            'webinar.classes' => ['Kelola kelas, jadwal, paket dan rekening', ['admin.webinars.index', 'admin.webinars.create', 'admin.webinars.store', 'admin.webinars.show', 'admin.webinars.update', 'admin.webinars.sessions.store', 'admin.webinars.sessions.update', 'admin.webinars.packages.store', 'admin.webinars.packages.update']],
            'webinar.participants' => ['Lihat peserta dan pesanan', ['admin.webinars.index', 'admin.webinars.orders.index', 'admin.webinars.orders.show']],
            'webinar.proof' => ['Unduh bukti pembayaran', ['admin.webinars.orders.proof']],
            'webinar.review' => ['Verifikasi atau tolak pembayaran', ['admin.webinars.orders.review', 'admin.webinars.orders.rejection_email', 'admin.webinars.orders.confirmation_email']],
            'webinar.export' => ['Ekspor peserta', ['admin.webinars.orders.export']],
            'webinar.invoice' => ['Kirim ulang invoice yang belum berhasil', ['admin.webinars.orders.invoice']],
        ],
        'Website' => [
            'website.home' => ['Kelola halaman utama', ['admin.home.edit', 'admin.home.update']],
            'website.articles' => ['Kelola artikel', ['admin.articles.index', 'admin.articles.create', 'admin.articles.store', 'admin.articles.edit', 'admin.articles.update', 'admin.articles.destroy']],
            'website.services' => ['Kelola layanan dan harga', ['admin.services.index', 'admin.services.edit', 'admin.services.update', 'admin.packages.store', 'admin.packages.update', 'admin.packages.destroy']],
            'website.testimonials' => ['Kelola testimoni', ['admin.testimonials.index', 'admin.testimonials.create', 'admin.testimonials.store', 'admin.testimonials.edit', 'admin.testimonials.update', 'admin.testimonials.destroy']],
            'website.faqs' => ['Kelola FAQ', ['admin.faqs.index', 'admin.faqs.create', 'admin.faqs.store', 'admin.faqs.edit', 'admin.faqs.update', 'admin.faqs.destroy']],
            'website.portfolio' => ['Kelola portofolio', ['admin.portfolio.index', 'admin.portfolio.create', 'admin.portfolio.store', 'admin.portfolio.edit', 'admin.portfolio.update', 'admin.portfolio.destroy']],
            'website.visitors' => ['Lihat statistik pengunjung', []],
        ],
        'Administrasi' => [
            'admin.users_view' => ['Lihat daftar pengguna (tanpa mengubah akun)', ['admin.users.index']],
            'admin.activities' => ['Lihat log aktivitas', ['admin.activities.index']],
            'admin.profile' => ['Kelola profil sendiri', ['admin.profile.show', 'admin.profile.save', 'admin.profile.verify']],
        ],
    ];

    public static function catalog(): array
    {
        return array_merge(...array_values(self::GROUPS));
    }

    public static function normalize(array $permissions): array
    {
        $p = array_values(array_intersect(array_keys(self::catalog()), $permissions));
        foreach ($p as $key) {
            if (str_starts_with($key, 'clients.')) {
                $p[] = 'clients.view';
            }
            if (in_array($key, ['clients.sales', 'clients.delivery', 'clients.legacy'], true)) {
                $p[] = 'clients.followup';
            }
            if ($key === 'clients.legacy') {
                $p[] = 'clients.sales';
            }
            if (str_starts_with($key, 'webinar.') && $key !== 'webinar.classes') {
                $p[] = 'webinar.participants';
            }
            if ($key === 'webinar.review') {
                $p[] = 'webinar.proof';
            }
        }

        return array_values(array_unique($p));
    }

    public static function defaults(): array
    {
        $catalog = array_keys(self::catalog());
        $supervisor = array_values(array_diff($catalog, ['admin.profile']));
        $ops = array_values(array_filter($supervisor, fn ($key) => ! str_starts_with($key, 'webinar.') && ! in_array($key, ['website.visitors', 'clients.sales', 'clients.legacy'], true)));

        return [
            'supervisor' => ['Supervisor', $supervisor],
            'operasional' => ['Operasional', $ops],
            'telemarketing' => ['Telemarketing', ['clients.view', 'clients.intake', 'clients.identity', 'clients.followup', 'clients.sales', 'clients.download', 'clients.attach', 'clients.email']],
            'admin_webinar' => ['Admin Webinar', ['webinar.classes', 'webinar.participants', 'webinar.proof', 'webinar.review', 'webinar.export', 'webinar.invoice']],
        ];
    }

    public static function roles(): array
    {
        return ['super_admin' => 'Super Admin'] + AdminRole::orderBy('name')->pluck('name', 'key')->all();
    }

    public static function known(string $role): bool
    {
        return $role === 'super_admin' || self::role($role) !== null;
    }

    private static function role(string $role): ?AdminRole
    {
        // Request-local memoization only; no persisted permission cache.
        $request = app('request');
        $key = 'scriptiva.role.'.$role;
        if (! $request->attributes->has($key)) {
            $request->attributes->set($key, AdminRole::find($role));
        }

        return $request->attributes->get($key);
    }

    public static function granted(string $role): array
    {
        return $role === 'super_admin' ? array_keys(self::catalog()) : (self::role($role)?->permissions ?? []);
    }

    public static function has(string $role, string $permission): bool
    {
        return in_array($permission, self::granted($role), true);
    }

    public static function createCustom(string $name): AdminRole
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name));
        $normalized = mb_strtolower($name);
        if (in_array($normalized, ['super admin', 'super_admin', 'lainnya', 'other'], true) ||
            AdminRole::all()->contains(fn ($r) => mb_strtolower($r->name) === $normalized)) {
            throw ValidationException::withMessages(['custom_role' => 'Nama role sudah digunakan atau dicadangkan. Pilih role yang tersedia.']);
        }

        return AdminRole::create(['key' => 'custom_'.substr(hash('sha256', $normalized), 0, 24), 'name' => $name, 'permissions' => []]);
    }
}
