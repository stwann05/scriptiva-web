<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\HomePage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
    }

    private function login(string $role): void
    {
        $user = User::factory()->create(['role' => $role, 'is_active' => true, 'access_version' => 1]);
        $this->actingAs($user)->withSession(['admin_version' => 1]);
    }

    private function form(array $changes = []): array
    {
        return array_merge(Arr::except((new HomePage)->values(), ['slide_1_image', 'slide_2_image', 'slide_3_image']), $changes);
    }

    private function photo(string $name = 'foto.png'): UploadedFile
    {
        // PNG 1x1 agar tes tidak bergantung pada ekstensi GD.
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    public function test_halaman_utama_menampilkan_tiga_gambar_bawaan(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Yang Anda dapatkan')
            ->assertSee('heroSlideshow(3, 5)', false)
            ->assertSee('images/home/slide-1.svg')->assertSee('images/home/slide-2.svg')->assertSee('images/home/slide-3.svg')
            ->assertSee('arah yang jelas')->assertSee('Revisi &amp; selesai', false);
        foreach (HomePage::SLIDES as $i) {
            $this->assertFileExists(public_path("images/home/slide-{$i}.svg"));
        }
    }

    public function test_panel_mengubah_teks_durasi_dan_gambar(): void
    {
        $this->login('super_admin');
        $this->get(route('admin.home.edit'))->assertOk()->assertSee('Gambar slideshow');

        $this->put(route('admin.home.update'), $this->form([
            'hero_title_blue' => '<b>langkah pasti</b>', 'hero_badge' => '', 'step_1' => 'Cerita dulu',
            'slide_seconds' => 8, 'slide_2_alt' => 'Tim Scriptiva', 'slide_2_file' => $this->photo(),
        ]))->assertSessionHasNoErrors()->assertRedirect(route('admin.home.edit'));

        $first = HomePage::sole()->values()['slide_2_image'];
        Storage::disk('public')->assertExists($first);
        $this->get('/')->assertOk()->assertSee('storage/'.$first)->assertSee('Tim Scriptiva')->assertSee('Cerita dulu')
            ->assertSee('heroSlideshow(3, 8)', false)->assertSee('images/home/slide-1.svg')->assertDontSee('images/home/slide-2.svg')
            ->assertSee('&lt;b&gt;langkah pasti&lt;/b&gt;', false)->assertDontSee('Jasa pendampingan riset di Yogyakarta');

        // Menyimpan tanpa unggahan mempertahankan gambar; unggahan baru menggantikan file lama.
        $this->put(route('admin.home.update'), $this->form())->assertSessionHasNoErrors();
        $this->assertSame($first, HomePage::sole()->values()['slide_2_image']);
        $this->put(route('admin.home.update'), $this->form(['slide_2_file' => $this->photo('baru.png')]))->assertSessionHasNoErrors();
        $second = HomePage::sole()->values()['slide_2_image'];
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        $this->put(route('admin.home.update'), $this->form(['slide_2_reset' => '1']))->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($second);
        $this->get('/')->assertSee('images/home/slide-2.svg');
    }

    public function test_isian_tidak_valid_ditolak(): void
    {
        $this->login('super_admin');
        $this->put(route('admin.home.update'), $this->form([
            'hero_title_start' => '', 'slide_seconds' => 0,
            'slide_1_file' => UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
        ]))->assertSessionHasErrors(['hero_title_start', 'slide_seconds', 'slide_1_file']);
        $this->assertSame(0, HomePage::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_role_lain_memerlukan_izin(): void
    {
        $this->login('operasional');
        $this->get(route('admin.home.edit'))->assertForbidden();
        $this->put(route('admin.home.update'), $this->form())->assertForbidden();

        AdminRole::findOrFail('operasional')->update(['permissions' => ['website.home']]);
        $this->get(route('admin.home.edit'))->assertOk();
    }
}
