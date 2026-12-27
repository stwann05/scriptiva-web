<?php

namespace App\Livewire;

use App\Mail\ConsultationReceivedMail;
use App\Mail\NewConsultationMail;
use App\Models\Consultation;
use App\Models\Service;
use App\Support\ConsultationIntake;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Formulir konsultasi awal: simpan ke DB, kirim notifikasi ke tim (antrian)
 * dan email konfirmasi ke klien, tanpa memuat ulang halaman.
 */
class ConsultationForm extends Component
{
    public string $name = '';

    public string $email = '';

    public string $whatsapp = '';

    public string $institution = '';

    public string $level = '';

    /** @var int|string|null dibiarkan tanpa tipe agar opsi kosong ("") dari <select> aman */
    public $service_id = null;

    public string $topic = '';

    public string $message = '';

    public string $deadline = '';

    public bool $consent = false;

    /** Honeypot anti-spam: harus tetap kosong. */
    public string $website = '';

    public bool $sent = false;

    /** Ringkas: dipakai di sidebar halaman layanan. */
    public bool $compact = false;

    public function mount(?string $service = null, bool $compact = false): void
    {
        $this->compact = $compact;

        if ($service) {
            $this->service_id = Service::where('slug', $service)->value('id');
        }
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'whatsapp' => ['required', 'regex:/^(\+?62|0)8[0-9]{7,12}$/'],
            'institution' => ['nullable', 'string', 'max:150'],
            'level' => ['required', 'in:s1,s2,s3,lainnya'],
            'service_id' => ['nullable', 'exists:services,id'],
            'topic' => ['nullable', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:20', 'max:3000'],
            'deadline' => ['nullable', 'string', 'max:100'],
            'consent' => ['accepted'],
        ];
    }

    protected function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'email' => 'Format email tidak valid.',
            'whatsapp.regex' => 'Gunakan nomor WhatsApp Indonesia, mis. 0812xxxxxxx.',
            'message.min' => 'Ceritakan kebutuhan Anda minimal 20 karakter.',
            'consent.accepted' => 'Anda perlu menyetujui Kebijakan Privasi.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'name' => 'Nama',
            'email' => 'Email',
            'whatsapp' => 'Nomor WhatsApp',
            'level' => 'Jenjang',
            'message' => 'Kebutuhan',
        ];
    }

    public function updated(string $property): void
    {
        if (array_key_exists($property, $this->rules())) {
            $this->validateOnly($property);
        }
    }

    public function submit(): void
    {
        if ($this->website !== '') {
            $this->sent = true; // diam-diam abaikan bot

            return;
        }

        $key = 'consultation:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError('form', 'Terlalu banyak pengiriman. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.');

            return;
        }

        $data = $this->validate();
        RateLimiter::hit($key, 600);

        $consultation = DB::transaction(function () use ($data) {
            ConsultationIntake::lock();
            $consultation = Consultation::create([
                ...collect($data)->except('consent')->all(),
                'service_id' => $data['service_id'] ?: null,
                'source' => url()->previous(),
                'ip_address' => request()->ip(),
                'consented_at' => now(),
            ]);
            $consultation->recordHistory('created', to: 'baru');
            return $consultation;
        });

        try {
            Mail::to(config('scriptiva.admin_email'))->queue(new NewConsultationMail($consultation));
            Mail::to($consultation->email)->queue(new ConsultationReceivedMail($consultation));
        } catch (\Throwable $e) {
            Log::error('Gagal mengantrikan email konsultasi', ['id' => $consultation->id, 'error' => $e->getMessage()]);
        }

        $this->reset(['name', 'email', 'whatsapp', 'institution', 'level', 'topic', 'message', 'deadline', 'consent']);
        $this->sent = true;
    }

    public function render(): View
    {
        return view('livewire.consultation-form', [
            'services' => Service::active()->get(['id', 'title']),
            'levels' => ['s1' => 'S1 / Skripsi', 's2' => 'S2 / Tesis', 's3' => 'S3 / Disertasi', 'lainnya' => 'Lainnya (artikel/data)'],
        ]);
    }
}
