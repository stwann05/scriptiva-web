<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Consultation;
use App\Models\Faq;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::first();
        $this->admin->forceFill(['role' => 'super_admin', 'is_active' => true])->save();
        $this->withSession(['admin_version' => $this->admin->access_version]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/login')->assertOk()->assertSee('Masuk');
    }

    public function test_login_dan_logout(): void
    {
        $this->post('/admin/login', ['email' => $this->admin->email, 'password' => 'salah'])
            ->assertSessionHasErrors('email');

        $this->post('/admin/login', ['email' => $this->admin->email, 'password' => 'ganti-password-ini'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();

        $this->post('/admin/logout')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_semua_halaman_admin_terbuka(): void
    {
        $consultation = Consultation::create([
            'name' => 'Sari', 'email' => 'sari@example.com', 'whatsapp' => '081234567890',
            'level' => 's1', 'message' => 'Butuh bantuan analisis regresi untuk skripsi.',
        ]);
        $service = Service::first();

        $this->actingAs($this->admin);

        foreach ([
            route('admin.dashboard'),
            route('admin.consultations.index'),
            route('admin.consultations.index', ['status' => 'baru', 'q' => 'Sari']),
            route('admin.consultations.show', $consultation),
            route('admin.articles.index'),
            route('admin.articles.create'),
            route('admin.articles.edit', Article::first()),
            route('admin.services.index'),
            route('admin.services.edit', $service),
            route('admin.testimonials.index'),
            route('admin.testimonials.create'),
            route('admin.faqs.index'),
            route('admin.faqs.create'),
            route('admin.portfolio.index'),
            route('admin.portfolio.create'),
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get(route('admin.consultations.export'))->assertOk()->assertDownload();
    }

    public function test_ubah_status_konsultasi(): void
    {
        $c = Consultation::create([
            'name' => 'Budi', 'email' => 'budi@example.com', 'whatsapp' => '081234567890',
            'level' => 's2', 'message' => 'Pendampingan tesis bab metodologi.',
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.consultations.update', $c), ['status' => 'dihubungi', 'admin_notes' => 'Sudah chat WA'])
            ->assertRedirect();

        $this->assertSame('dihubungi', $c->fresh()->status);
        $this->assertSame('Sudah chat WA', $c->fresh()->admin_notes);
    }

    public function test_buat_artikel_draf_dan_terbitkan(): void
    {
        $this->actingAs($this->admin)->post(route('admin.articles.store'), [
            'title' => 'Uji Normalitas di SPSS',
            'category' => 'uji-statistik',
            'excerpt' => 'Cara melakukan uji normalitas.',
            'body' => '<p>Isi</p>',
            'reading_minutes' => 4,
        ])->assertRedirect();

        $article = Article::where('slug', 'uji-normalitas-di-spss')->firstOrFail();
        $this->assertNull($article->published_at);
        $this->get(route('articles.show', $article))->assertNotFound();

        $this->put(route('admin.articles.update', $article), [
            'title' => $article->title, 'slug' => $article->slug, 'category' => 'uji-statistik',
            'excerpt' => $article->excerpt, 'body' => $article->body, 'reading_minutes' => 4,
            'published_at' => now()->subMinute()->format('Y-m-d\TH:i'),
        ])->assertRedirect();

        $this->get(route('articles.show', $article->fresh()))->assertOk();
    }

    public function test_kelola_paket_dan_faq(): void
    {
        $service = Service::first();
        $this->actingAs($this->admin);

        $this->post(route('admin.packages.store', $service), [
            'name' => 'Paket Kilat', 'price_from' => 2000000, 'features' => "Poin A\nPoin B\n",
        ])->assertRedirect();
        $package = $service->packages()->where('name', 'Paket Kilat')->firstOrFail();
        $this->assertSame(['Poin A', 'Poin B'], $package->features);

        $this->delete(route('admin.packages.destroy', $package))->assertRedirect();
        $this->assertModelMissing($package);

        $this->post(route('admin.faqs.store'), [
            'category' => 'umum', 'question' => 'Apakah bisa luring?', 'answer' => 'Bisa, di kantor Yogyakarta.',
        ])->assertRedirect(route('admin.faqs.index'));
        $this->assertDatabaseHas('faqs', ['question' => 'Apakah bisa luring?']);
        $this->assertTrue(Faq::count() > 0);
    }
}
