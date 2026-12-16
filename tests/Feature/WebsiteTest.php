<?php

namespace Tests\Feature;

use App\Livewire\ConsultationForm;
use App\Livewire\CostEstimator;
use App\Mail\ConsultationReceivedMail;
use App\Mail\NewConsultationMail;
use App\Models\Article;
use App\Models\Consultation;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WebsiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
    }

    public static function pages(): array
    {
        return [
            ['/'], ['/tentang-kami'], ['/layanan'], ['/layanan/pendampingan-skripsi'],
            ['/layanan/pendampingan-tesis-dan-disertasi'], ['/layanan/pendampingan-artikel-jurnal'],
            ['/layanan/pengolahan-data-statistika'], ['/alur-layanan'], ['/paket-harga'],
            ['/portofolio'], ['/artikel'], ['/faq'], ['/kontak'],
            ['/kebijakan-privasi'], ['/ketentuan-layanan'],
        ];
    }

    #[DataProvider('pages')]
    public function test_halaman_publik_tampil_dengan_meta_seo(string $uri): void
    {
        $this->get($uri)
            ->assertOk()
            ->assertSee('<meta name="description"', false)
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('application/ld+json', false);
    }

    public function test_artikel_terbit_tampil_dan_draf_404(): void
    {
        $article = Article::published()->first();
        $this->get(route('articles.show', $article))->assertOk()->assertSee($article->title);

        $draft = Article::factory()->draft()->create();
        $this->get(route('articles.show', $draft))->assertNotFound();
    }

    public function test_sitemap_dan_robots(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('services.show', 'pendampingan-skripsi'), false);

        $this->get('/robots.txt')->assertOk()->assertSee('User-agent: *');
    }

    public function test_formulir_konsultasi_tersimpan_dan_mengirim_email(): void
    {
        Mail::fake();

        Livewire::test(ConsultationForm::class)
            ->set('name', 'Budi Santoso')
            ->set('email', 'budi@example.com')
            ->set('whatsapp', '081234567890')
            ->set('level', 's2')
            ->set('message', 'Saya butuh pendampingan analisis SEM-PLS untuk tesis saya.')
            ->set('consent', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('sent', true);

        $this->assertDatabaseHas('consultations', ['email' => 'budi@example.com', 'level' => 's2']);
        Mail::assertQueued(NewConsultationMail::class, fn ($m) => $m->hasTo(config('scriptiva.admin_email')));
        Mail::assertQueued(ConsultationReceivedMail::class, fn ($m) => $m->hasTo('budi@example.com'));
    }

    public function test_formulir_konsultasi_validasi(): void
    {
        Livewire::test(ConsultationForm::class)
            ->set('whatsapp', '12345')
            ->call('submit')
            ->assertHasErrors(['name', 'email', 'whatsapp', 'level', 'message', 'consent']);

        $this->assertSame(0, Consultation::count());
    }

    public function test_kalkulator_estimasi_menghasilkan_rentang(): void
    {
        $component = Livewire::test(CostEstimator::class)
            ->set('service', 'pengolahan-data-statistika')
            ->set('level', 's2')
            ->set('analysis', 'sem');

        $estimate = $component->instance()->estimate;
        $this->assertNotNull($estimate);
        $this->assertGreaterThan(0, $estimate['min']);
        $this->assertGreaterThan($estimate['min'], $estimate['max']);
    }
}
