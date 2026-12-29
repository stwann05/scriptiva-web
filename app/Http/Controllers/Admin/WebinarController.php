<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AdminAccess;
use App\Models\Webinar;
use App\Models\WebinarOrder;
use App\Models\WebinarOrderEvent;
use App\Models\WebinarPackage;
use App\Models\WebinarSession;
use App\Support\WebinarInvoice;
use App\Support\WebinarPaymentConfirmation;
use App\Support\WebinarRejectionNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WebinarController extends Controller
{
    public function index()
    {
        return view('admin.webinars.index', ['webinars' => Webinar::query()->when(AdminAccess::allows(auth()->user()->role, 'admin.webinars.orders.index'), fn ($q) => $q->withCount('orders'))->latest()->paginate(20)]);
    }

    public function create()
    {
        return view('admin.webinars.create');
    }

    public function store(Request $request)
    {
        if (is_string($request->input('slug'))) {
            $request->merge(['slug' => strtolower($request->input('slug'))]);
        }
        $data = $request->validate(['title' => 'required|string|max:200', 'slug' => ['required', 'alpha_dash:ascii', 'max:100', 'unique:webinars,slug'], 'description' => 'nullable|string|max:5000']);
        $data['slug'] = strtolower($data['slug']);
        // Keep draft by default; no public registration or bank info until configured.
        $w = Webinar::create($data);

        return redirect()->route('admin.webinars.show', $w)->with('status', 'Kelas draf dibuat.');
    }

    public function show(Webinar $webinar)
    {
        $webinar->load(['sessions', 'packages']);

        return view('admin.webinars.show', ['webinar' => $webinar]);
    }

    public function update(Request $request, Webinar $webinar)
    {
        $data = $request->validate(['title' => 'required|string|max:200', 'description' => 'nullable|string|max:5000',
            'registration_closes_at' => 'nullable|date', 'is_published' => 'nullable|boolean', 'registration_open' => 'nullable|boolean',
            'banks' => 'nullable|array:bca,mandiri', 'banks.*.number' => 'nullable|string|regex:/^[0-9]{6,25}$/D', 'banks.*.holder' => 'nullable|string|max:150']);
        $methods = [];
        foreach (['bca' => 'Bank BCA', 'mandiri' => 'Bank Mandiri'] as $key => $label) {
            $bank = $data['banks'][$key] ?? [];
            if (! empty($bank['number']) || ! empty($bank['holder'])) {
                if (empty($bank['number']) || empty($bank['holder'])) {
                    throw ValidationException::withMessages(['banks' => 'Nomor dan nama pemilik rekening wajib diisi bersama.']);
                }
                $methods[$key] = ['label' => $label, 'number' => $bank['number'], 'holder' => $bank['holder']];
            }
        }
        DB::transaction(function () use ($request, $webinar, $data, $methods) {
            $w = Webinar::lockForUpdate()->findOrFail($webinar->id);
            $published = $request->boolean('is_published');
            $open = $request->boolean('registration_open');
            if ($open && (! $published || ! $methods || ! $w->packages()->where('is_active', true)->exists())) {
                throw ValidationException::withMessages(['registration_open' => 'Publikasikan kelas, atur rekening dan minimal satu paket aktif sebelum membuka pendaftaran.']);
            }
            $w->update(['title' => $data['title'], 'description' => $data['description'] ?? null, 'registration_closes_at' => $data['registration_closes_at'] ?? null,
                'is_published' => $published, 'registration_open' => $open, 'payment_methods' => $methods]);
        });
        Cache::forget('seo.sitemap');

        return back()->with('status', 'Pengaturan kelas disimpan.');
    }

    private function sessionData(Request $request, Webinar $w, ?WebinarSession $session = null): array
    {
        return $request->validate(['number' => ['required', 'integer', 'min:1', 'max:100', Rule::unique('webinar_sessions', 'number')->where('webinar_id', $w->id)->ignore($session?->id)],
            'title' => 'required|string|max:255', 'mentor' => 'required|string|max:255', 'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at']);
    }

    public function sessionStore(Request $request, Webinar $webinar)
    {
        DB::transaction(function () use ($request, $webinar) {
            $w = Webinar::lockForUpdate()->findOrFail($webinar->id);
            $w->sessions()->create($this->sessionData($request, $w));
        });

        return back()->with('status', 'Sesi ditambahkan.');
    }

    public function sessionUpdate(Request $request, Webinar $webinar, WebinarSession $session)
    {
        DB::transaction(function () use ($request, $webinar, $session) {
            $w = Webinar::lockForUpdate()->findOrFail($webinar->id);
            $s = $w->sessions()->findOrFail($session->id);
            $s->update($this->sessionData($request, $w, $s));
        });

        return back()->with('status', 'Sesi diperbarui; snapshot pesanan lama tidak berubah.');
    }

    private function packageData(Request $request, Webinar $w): array
    {
        $data = $request->validate(['name' => 'required|string|max:200', 'tier' => ['required', Rule::in(array_keys(WebinarPackage::TIERS))],
            'price' => 'required|integer|min:1|max:100000000', 'session_ids' => 'required|array', 'session_ids.*' => 'required|integer|distinct', 'is_active' => 'nullable|boolean']);
        if (count($data['session_ids']) !== WebinarPackage::SESSION_COUNTS[$data['tier']] || $w->sessions()->whereIn('id', $data['session_ids'])->count() !== count($data['session_ids'])) {
            throw ValidationException::withMessages(['session_ids' => 'Jumlah sesi harus sesuai jenis paket dan berasal dari kelas ini.']);
        }
        $data['session_ids'] = array_map('intval', $data['session_ids']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    public function packageStore(Request $request, Webinar $webinar)
    {
        DB::transaction(function () use ($request, $webinar) {
            $w = Webinar::lockForUpdate()->findOrFail($webinar->id);
            $w->packages()->create($this->packageData($request, $w));
        });

        return back()->with('status', 'Paket ditambahkan.');
    }

    public function packageUpdate(Request $request, Webinar $webinar, WebinarPackage $package)
    {
        DB::transaction(function () use ($request, $webinar, $package) {
            $w = Webinar::lockForUpdate()->findOrFail($webinar->id);
            $w->packages()->findOrFail($package->id)->update($this->packageData($request, $w));
        });

        return back()->with('status', 'Paket diperbarui; harga pesanan lama tidak berubah.');
    }

    public function orders(Request $request, Webinar $webinar)
    {
        $query = $webinar->orders();
        $status = $request->string('status')->toString();
        $q = $request->string('q')->trim()->limit(100)->toString();
        $orders = $query->when(isset(WebinarOrder::STATUSES[$status]), fn ($q) => $q->where('status', $status))
            ->when($q !== '', fn ($b) => $b->where(fn ($b) => $b->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%")))
            ->latest()->paginate(25)->withQueryString();

        return view('admin.webinars.orders', compact('webinar', 'orders'));
    }

    public function orderShow(Webinar $webinar, WebinarOrder $order)
    {
        $order = $webinar->orders()->findOrFail($order->id);

        return view('admin.webinars.order', ['webinar' => $webinar, 'order' => $order, 'events' => $order->events()->latest('id')->get()]);
    }

    public function proof(Webinar $webinar, WebinarOrder $order)
    {
        $order = $webinar->orders()->findOrFail($order->id);
        abort_unless($order->proof_path && Storage::disk('local')->exists($order->proof_path), 404);

        return Storage::disk('local')->download($order->proof_path, $order->proof_name, ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function review(Request $request, Webinar $webinar, WebinarOrder $order)
    {
        $data = $request->validate(['decision' => 'required|in:verified,rejected', 'note' => 'nullable|required_if:decision,rejected|string|max:2000', 'proof_version' => 'required|string|size:64']);
        $event = DB::transaction(function () use ($request, $webinar, $order, $data) {
            $o = $webinar->orders()->lockForUpdate()->findOrFail($order->id);
            if ($o->status !== 'submitted' || ! $o->proof_path || ! Storage::disk('local')->exists($o->proof_path) || ! hash_equals(hash('sha256', $o->proof_path), $data['proof_version'])) {
                throw ValidationException::withMessages(['decision' => 'Bukti telah berubah atau tidak lagi menunggu verifikasi. Muat ulang halaman.']);
            }
            $o->update(['status' => $data['decision'], 'verified_by' => $request->user()->id, 'reviewed_at' => now(), 'review_note' => $data['note'] ?? null]);

            return $o->record($data['decision'] === 'verified' ? 'Pembayaran diverifikasi' : 'Bukti ditolak', $request->user(), $data['note'] ?? null);
        });

        if ($data['decision'] === 'rejected') {
            return back()->with('status', 'Bukti ditolak. '.$this->rejectionMailMessage(app(WebinarRejectionNotification::class)->send($order, $event)));
        }

        return back()->with('status', 'Pembayaran terverifikasi. '.$this->confirmationMailMessage(app(WebinarPaymentConfirmation::class)->send($order, $event)));
    }

    public function rejectionEmail(Request $request, Webinar $webinar, WebinarOrder $order, WebinarOrderEvent $event)
    {
        $order = $webinar->orders()->findOrFail($order->id);
        $event = $order->events()->where('event', 'Bukti ditolak')->findOrFail($event->id);
        $request->validate(['confirm_rejection' => 'accepted']);

        return back()->with('status', $this->rejectionMailMessage(app(WebinarRejectionNotification::class)->send($order, $event)));
    }

    private function rejectionMailMessage(string $result): string
    {
        return match ($result) {
            'accepted' => 'Email penolakan diterima server email.',
            'not_configured' => 'Email penolakan belum dikirim. Hubungi Super Admin untuk mengatur SMTP dan akun pengirim.',
            'stale' => 'Penolakan ini tidak lagi berlaku. Periksa status terbaru pesanan.',
            'already_processed' => 'Email penolakan sudah diterima server email atau sedang diproses.',
            default => 'Pengiriman email penolakan belum terkonfirmasi. Periksa riwayat sebelum mencoba kembali.',
        };
    }

    public function confirmationEmail(Request $request, Webinar $webinar, WebinarOrder $order, WebinarOrderEvent $event)
    {
        $order = $webinar->orders()->findOrFail($order->id);
        $event = $order->events()->where('event', 'Pembayaran diverifikasi')->findOrFail($event->id);
        $request->validate(['confirm_payment_email' => 'accepted']);

        return back()->with('status', $this->confirmationMailMessage(app(WebinarPaymentConfirmation::class)->send($order, $event)));
    }

    private function confirmationMailMessage(string $result): string
    {
        return match ($result) {
            'accepted' => 'Email konfirmasi pembayaran diterima server email.',
            'not_configured' => 'Email konfirmasi belum dikirim. Hubungi Super Admin untuk mengatur SMTP dan akun pengirim.',
            'stale' => 'Pesanan tidak memiliki verifikasi pembayaran yang berlaku. Periksa status terbaru.',
            'already_processed' => 'Email konfirmasi sudah diterima server email atau sedang diproses.',
            default => 'Pengiriman email konfirmasi belum terkonfirmasi. Periksa riwayat sebelum mencoba kembali.',
        };
    }

    public function invoice(Request $request, Webinar $webinar, WebinarOrder $order)
    {
        $order = $webinar->orders()->findOrFail($order->id);
        $request->validate(['confirm_invoice' => 'accepted']);
        $result = app(WebinarInvoice::class)->send($order, $request->user());

        return back()->with('status', match ($result) {
            'accepted' => 'Invoice diterima server email.',
            'not_configured' => 'Pengiriman belum aktif. Hubungi Super Admin untuk mengatur akun dan SMTP webinar.',
            'already_processed' => 'Invoice sudah diterima server email atau sedang diproses. Periksa riwayat.',
            default => 'Pengiriman belum terkonfirmasi. Periksa SMTP sebelum mencoba kembali.',
        });
    }

    public function export(Webinar $webinar)
    {
        return response()->streamDownload(function () use ($webinar) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Order ID', 'Nama', 'Email', 'WhatsApp', 'Program Studi', 'Jenjang', 'Semester', 'Paket', 'Total', 'Status'], ';', '"', '');
            foreach ($webinar->orders()->orderBy('id')->lazy(200) as $o) {
                $cells = [$o->code, $o->name, $o->email, $o->whatsapp, $o->study_program, WebinarOrder::LEVELS[$o->education_level], WebinarOrder::SEMESTERS[$o->semester], implode(', ', array_column($o->items, 'name')), $o->total_amount, WebinarOrder::STATUSES[$o->status]];
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[\s]*[=+@-]/u', $v) ? "'".$v : $v, $cells), ';', '"', '');
            } fclose($out);
        }, 'peserta-webinar-'.$webinar->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
