<?php

namespace App\Livewire;

use App\Models\Service;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Kalkulator estimasi biaya. Tarif diatur di config/scriptiva.php → estimator.
 * Hasil berupa rentang (bukan harga final) dan dihitung ulang otomatis.
 */
class CostEstimator extends Component
{
    public string $service = 'pendampingan-skripsi';

    public string $level = 's1';

    public string $scope = 'sebagian';

    public string $analysis = 'regresi';

    public string $urgency = 'normal';

    public function updatedService(): void
    {
        // Pastikan jenjang tersedia untuk layanan terpilih.
        $levels = array_keys($this->availableLevels);
        if (! in_array($this->level, $levels, true)) {
            $this->level = $levels[0] ?? 's1';
        }
    }

    #[Computed]
    public function availableLevels(): array
    {
        $cfg = config('scriptiva.estimator');

        return array_intersect_key($cfg['levels'], $cfg['base'][$this->service] ?? []);
    }

    #[Computed]
    public function estimate(): ?array
    {
        $cfg = config('scriptiva.estimator');
        $base = $cfg['base'][$this->service][$this->level] ?? null;

        if (! $base) {
            return null;
        }

        $isStats = $this->service === 'pengolahan-data-statistika';
        $scope = $isStats ? 1.0 : ($cfg['scopes'][$this->scope]['factor'] ?? 1.0);
        $analysis = $cfg['analyses'][$this->analysis]['add'] ?? 0;
        $urgency = $cfg['urgency'][$this->urgency]['factor'] ?? 1.0;

        $mid = ($base * $scope + $analysis) * $urgency;
        $range = $cfg['range'];

        // Bulatkan ke Rp50.000 terdekat.
        $round = fn (float $v) => (int) (round($v / 50_000) * 50_000);

        return ['min' => $round($mid * (1 - $range)), 'max' => $round($mid * (1 + $range))];
    }

    public function render(): View
    {
        $cfg = config('scriptiva.estimator');

        return view('livewire.cost-estimator', [
            'services' => Service::active()->whereIn('slug', array_keys($cfg['base']))->pluck('title', 'slug'),
            'scopes' => $cfg['scopes'],
            'analyses' => $cfg['analyses'],
            'urgencies' => $cfg['urgency'],
        ]);
    }
}
