<?php

namespace App\Http\Controllers;

use App\Models\Webinar;
use App\Models\WebinarOrder;
use App\Models\WebinarPackage;
use App\Support\WebinarInvoice;
use App\Support\WhatsAppConsultation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WebinarController extends Controller
{
    public function index()
    {
        return view('pages.webinars.index', ['webinars' => Webinar::where('is_published', true)->latest()->paginate(12)]);
    }

    public function show(Request $request, string $slug)
    {
        $webinar = Webinar::where('slug', $slug)->where('is_published', true)->firstOrFail();
        // Invalid array payloads must not be rendered as scalar input values.
        $old = $request->session()->getOldInput();
        foreach (['name', 'email', 'whatsapp', 'study_program', 'education_level', 'semester', 'payment', 'code'] as $key) {
            if (isset($old[$key]) && ! is_scalar($old[$key])) {
                unset($old[$key]);
            }
        }
        $request->session()->put('_old_input', $old);
        $webinar->load(['sessions', 'packages' => fn ($q) => $q->where('is_active', true)->orderBy('id')]);

        return response()->view('pages.webinars.show', compact('webinar'))->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, string $slug)
    {
        $request->merge(['whatsapp' => WhatsAppConsultation::normalizePhone(is_string($request->input('whatsapp')) ? $request->input('whatsapp') : null)]);
        $data = $request->validate([
            'name' => 'required|string|max:100', 'email' => 'required|email:rfc|max:150', 'whatsapp' => 'required|string|regex:/^628[0-9]{7,12}$/D',
            'study_program' => 'required|string|max:150', 'education_level' => ['required', Rule::in(array_keys(WebinarOrder::LEVELS))],
            'semester' => ['required', Rule::in(array_keys(WebinarOrder::SEMESTERS))],
            'packages' => 'required|array|min:1|max:8', 'packages.*' => 'required|integer|distinct',
            'payment' => 'required|string|max:30', 'consent' => 'accepted',
        ]);
        $order = DB::transaction(function () use ($data, $slug) {
            $w = Webinar::where('slug', $slug)->where('is_published', true)->lockForUpdate()->firstOrFail();
            if (! $w->isOpen()) {
                throw ValidationException::withMessages(['packages' => 'Pendaftaran sudah ditutup.']);
            }
            $methods = $w->payment_methods ?? [];
            if (! isset($methods[$data['payment']])) {
                throw ValidationException::withMessages(['payment' => 'Metode pembayaran tidak tersedia.']);
            }
            $packages = $w->packages()->where('is_active', true)->whereIn('id', $data['packages'])->get();
            if ($packages->count() !== count($data['packages']) || $packages->pluck('tier')->unique()->count() !== 1) {
                throw ValidationException::withMessages(['packages' => 'Pilih paket aktif dari satu jenis kelas saja.']);
            }
            $allSessions = $w->sessions()->get()->keyBy('id');
            $seen = [];
            $items = [];
            $total = 0;
            foreach ($packages as $package) {
                $sessions = [];
                if (count($package->session_ids) !== WebinarPackage::SESSION_COUNTS[$package->tier]) {
                    throw ValidationException::withMessages(['packages' => 'Konfigurasi paket belum lengkap.']);
                }
                foreach ($package->session_ids as $id) {
                    if (isset($seen[$id]) || ! $allSessions->has($id)) {
                        throw ValidationException::withMessages(['packages' => 'Paket memiliki sesi tumpang tindih atau tidak tersedia.']);
                    }
                    $seen[$id] = true;
                    $s = $allSessions->get($id);
                    $sessions[] = ['number' => $s->number, 'title' => $s->title, 'mentor' => $s->mentor, 'starts_at' => $s->starts_at->format('Y-m-d H:i'), 'ends_at' => $s->ends_at->format('Y-m-d H:i')];
                }
                $items[] = ['package_id' => $package->id, 'name' => $package->name, 'tier' => $package->tier, 'price' => $package->price, 'sessions' => $sessions];
                $total += $package->price;
            }
            $order = $w->orders()->create([
                'code' => 'RC-'.Str::upper(Str::random(32)), 'name' => $data['name'], 'email' => strtolower($data['email']),
                'whatsapp' => $data['whatsapp'], 'study_program' => $data['study_program'], 'education_level' => $data['education_level'], 'semester' => $data['semester'],
                'items' => $items, 'total_amount' => $total, 'payment_method' => $methods[$data['payment']], 'consented_at' => now(),
            ]);
            $order->record('Pesanan dibuat');

            return $order;
        });

        // Registration remains successful even if SMTP is unavailable.
        try {
            $invoiceStatus = app(WebinarInvoice::class)->send($order);
        } catch (\Throwable $error) {
            logger()->warning('Status email invoice belum terkonfirmasi', ['order_id' => $order->id, 'jenis' => get_class($error)]);
            $invoiceStatus = 'failed';
        }

        return redirect()->route('webinars.show', $slug)->with('invoice_status', $invoiceStatus)->with('webinar_order', ['code' => $order->code, 'total' => $order->total_amount, 'payment' => $order->payment_method]);
    }

    public function proof(Request $request)
    {
        $data = $request->validate(['code' => 'required|string|max:48', 'email' => 'required|email:rfc|max:150', 'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'extensions:jpg,jpeg,png,pdf', 'max:5120']]);
        $path = null;
        $old = null;
        try {
            DB::transaction(function () use ($data, &$path, &$old) {
                $order = WebinarOrder::where('code', strtoupper(trim($data['code'])))->where('email', strtolower($data['email']))->lockForUpdate()->first();
                if (! $order || ! in_array($order->status, ['awaiting_payment', 'submitted', 'rejected'], true)) {
                    throw ValidationException::withMessages(['code' => 'Pesanan tidak ditemukan atau tidak dapat menerima bukti baru.']);
                }
                $old = $order->proof_path;
                $path = $data['proof']->store('webinar-proofs', 'local');
                if (! $path) {
                    throw ValidationException::withMessages(['proof' => 'Bukti gagal disimpan.']);
                }
                $original = basename(str_replace(chr(92), '/', $data['proof']->getClientOriginalName()));
                $order->update(['proof_path' => $path, 'proof_name' => Str::limit(preg_replace('/[[:cntrl:]]/u', '_', $original), 200, ''), 'proof_submitted_at' => now(), 'status' => 'submitted', 'verified_by' => null, 'reviewed_at' => null, 'review_note' => null]);
                $order->record('Bukti pembayaran diunggah');
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return back()->with('proof_success', 'Bukti pembayaran diterima untuk verifikasi manual.');
    }
}
