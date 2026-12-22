<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WebsiteVisitorDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function login(string $role): void
    {
        $user = User::factory()->create(['role' => $role, 'is_active' => true, 'access_version' => 1]);
        $this->actingAs($user)->withSession(['admin_version' => 1]);
    }

    public function test_each_public_visitor_session_is_counted_only_once(): void
    {
        $this->get('/tentang-kami')->assertOk();
        $this->assertDatabaseCount('website_visits', 1);
        $firstSession = app('session')->driver()->getId();
        $visit = DB::table('website_visits')->first();
        $this->assertSame(hash_hmac('sha256', $firstSession, (string) config('app.key')), $visit->session_hash);
        $this->assertNotSame($firstSession, $visit->session_hash);

        // Reproduce the same browser cookie, including Laravel's cookie encryption in the test.
        $this->withCookie(config('session.cookie'), $firstSession)
            ->get('/kontak')->assertOk();
        $this->get('/tentang-kami')->assertOk();
        $this->assertDatabaseCount('website_visits', 1);

        // A different valid session ID represents a new visitor session.
        $this->withCookie(config('session.cookie'), \Illuminate\Support\Str::random(40))
            ->get('/kontak')->assertOk();
        $this->assertDatabaseCount('website_visits', 2);
    }

    public function test_admin_seo_failed_and_prefetch_requests_are_not_counted(): void
    {
        $this->get('/admin/login')->assertOk();
        $this->get('/sitemap.xml')->assertOk();
        $this->get('/robots.txt')->assertOk();
        $this->get('/halaman-tidak-ada')->assertNotFound();
        $this->get('/tentang-kami', ['Sec-Purpose' => 'prefetch'])->assertOk();
        $this->call('HEAD', '/tentang-kami')->assertOk();
        $this->assertDatabaseCount('website_visits', 0);

        $this->login('supervisor');
        $this->get('/tentang-kami')->assertOk();
        $this->get('/admin')->assertOk();
        $this->assertDatabaseCount('website_visits', 0);
    }

    public static function roles(): array
    {
        return [
            ['super_admin', true],
            ['supervisor', true],
            ['operasional', false],
            ['telemarketing', false],
        ];
    }

    #[DataProvider('roles')]
    public function test_dashboard_active_clients_and_visitor_visibility(string $role, bool $canViewVisitors): void
    {
        $this->login($role);

        foreach (['baru', 'sepakat', 'berjalan', 'berjalan', 'selesai', 'batal'] as $i => $status) {
            Consultation::create(['name' => 'Klien '.$i, 'whatsapp' => '6281234567890', 'status' => $status]);
        }
        for ($i = 0; $i < 3; $i++) {
            DB::table('website_visits')->insert([
                'session_hash' => hash('sha256', 'session-'.$i),
                'visited_at' => now(),
            ]);
        }

        $response = $this->get('/admin')->assertOk()->assertSee('Klien aktif')
            ->assertDontSee('Artikel terbit')->assertDontSee('Testimoni tampil');

        if ($role === 'telemarketing') {
            $response->assertViewHas('active', 2)->assertViewMissing('stats')
                ->assertDontSee('Pengunjung website');
            return;
        }

        $response->assertViewHas('stats', function (array $stats) use ($canViewVisitors) {
            $byLabel = array_column($stats, 'value', 'label');
            return ($byLabel['Klien aktif'] ?? null) === 2
                && ($canViewVisitors ? ($byLabel['Pengunjung website'] ?? null) === 3 : !array_key_exists('Pengunjung website', $byLabel));
        });

        if ($canViewVisitors) {
            $response->assertSee('Pengunjung website')->assertSee('Total sesi kunjungan tercatat');
        } else {
            $response->assertDontSee('Pengunjung website')->assertDontSee('Total sesi kunjungan tercatat');
        }
    }
}
