<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AdminAccess;
use App\Models\Consultation;
use App\Models\ConsultationAttachment;
use App\Models\Service;
use App\Support\ConsultationAttachments;
use App\Support\WhatsAppConsultation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ConsultationController extends Controller
{
    public function index(Request $request): View
    {
        $consultations = $this->filtered($request)
            ->with('attachments:id,consultation_id,original_name')
            ->paginate(20)->withQueryString();

        return view('admin.consultations.index', [
            'consultations' => $consultations,
            'statuses' => Consultation::STATUSES,
            'counts' => Consultation::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function create(): View
    {
        return view('admin.consultations.create', [
            'services' => Service::active()->get(['id', 'slug', 'title']),
            'levels' => Consultation::LEVELS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = WhatsAppConsultation::validate($request->all());
        $files = $request->validate(ConsultationAttachments::rules())['attachments'] ?? [];
        $storedPaths = [];

        try {
            $consultation = DB::transaction(function () use ($request, $data, $files, &$storedPaths) {
                $consultation = Consultation::create($data + ['status' => 'baru', 'source' => 'whatsapp']);

                foreach ($files as $file) {
                    ConsultationAttachments::save($consultation, $file, $storedPaths);
                }
                AdminAccess::record($request->user()->id, 'consultation.whatsapp.created', (string) $consultation->id);

                return $consultation;
            });
        } catch (\Throwable $exception) {
            ConsultationAttachments::cleanup($storedPaths);
            throw $exception;
        }

        return redirect()->route('admin.consultations.show', $consultation)
            ->with('status', 'Klien WhatsApp berhasil ditambahkan.');
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_keys(WhatsAppConsultation::CSV_COLUMNS), ';', '"', '');
            fclose($out);
        }, 'template-klien-whatsapp.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:2048', 'extensions:csv']]);
        $rows = WhatsAppConsultation::rows($request->file('file')->getRealPath());

        DB::transaction(function () use ($request, $rows) {
            foreach ($rows as $data) {
                $consultation = Consultation::create($data + ['status' => 'baru', 'source' => 'whatsapp']);
                AdminAccess::record($request->user()->id, 'consultation.whatsapp.created', (string) $consultation->id);
            }
        });

        return redirect()->route('admin.consultations.index')
            ->with('status', count($rows).' klien WhatsApp berhasil diimpor.');
    }

    public function show(Request $request, Consultation $consultation): View
    {
        return view('admin.consultations.show', [
            'consultation' => $consultation->load('service', 'attachments'),
            'statuses' => Consultation::followUpStatuses($request->user()->role),
        ]);
    }

    public function downloadAttachment(Consultation $consultation, ConsultationAttachment $attachment): StreamedResponse
    {
        abort_unless((int) $attachment->consultation_id === (int) $consultation->id, 404);

        $disk = Storage::disk(ConsultationAttachments::DISK);
        abort_unless($disk->exists($attachment->path), 404);

        return $disk->download($attachment->path, $attachment->original_name, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function update(Request $request, Consultation $consultation): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(Consultation::followUpStatuses($request->user()->role)))],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        // An empty selection means save the notes without changing the current status.
        if (empty($data['status'])) {
            unset($data['status']);
        }
        $consultation->update($data);

        return back()->with('status', 'Konsultasi diperbarui.');
    }

    public function destroy(Consultation $consultation): RedirectResponse
    {
        $paths = DB::transaction(function () use ($consultation) {
            $paths = $consultation->attachments()->pluck('path')->all();
            $consultation->delete();

            return $paths;
        });
        ConsultationAttachments::cleanup($paths);

        return redirect()->route('admin.consultations.index')->with('status', 'Konsultasi dihapus.');
    }

    /** Unduh CSV (bisa dibuka di Excel) sesuai filter yang sedang aktif. */
    public function export(Request $request): StreamedResponse
    {
        $rows = $this->filtered($request)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['Tanggal', 'Nama', 'Email', 'WhatsApp', 'Jenjang', 'Layanan', 'Institusi', 'Topik', 'Tenggat', 'Kebutuhan', 'Status', 'Catatan'], ';', '"', '');
            foreach ($rows as $c) {
                $cells = [
                    $c->created_at->format('Y-m-d H:i'), $c->name, $c->email, $c->whatsapp,
                    Consultation::LEVELS[$c->level] ?? $c->level, $c->service?->title, $c->institution,
                    $c->topic, $c->deadline, $c->message, Consultation::statusLabel($c->status), $c->admin_notes,
                ];
                fputcsv($out, array_map(fn ($cell) => is_string($cell) && preg_match('/^[\s]*[=+@-]/u', $cell) ? "'".$cell : $cell, $cells), ';', '"', '');
            }
            fclose($out);
        }, 'konsultasi-scriptiva-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtered(Request $request)
    {
        $search = trim((string) $request->query('q'));
        $status = $request->query('status');

        return Consultation::with('service')
            ->when(array_key_exists((string) $status, Consultation::STATUSES), fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('whatsapp', 'like', "%{$search}%")
                ->orWhere('topic', 'like', "%{$search}%")
                ->orWhere('institution', 'like', "%{$search}%")))
            ->latest();
    }
}
