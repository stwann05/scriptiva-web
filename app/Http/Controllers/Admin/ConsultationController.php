<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AdminAccess;
use App\Models\Consultation;
use App\Models\ConsultationAttachment;
use App\Models\Service;
use App\Support\ConsultationAttachments;
use App\Support\ConsultationIntake;
use App\Support\WhatsAppConsultation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ConsultationController extends Controller
{
    public function index(Request $request): View
    {
        $archived = $request->boolean('archived');
        abort_if($archived && ! AdminAccess::allows($request->user()->role, 'admin.consultations.restore'), 403);
        $consultations = $this->filtered($request, $archived)
            ->with('attachments:id,consultation_id,original_name')
            ->paginate(20)->withQueryString();

        return view('admin.consultations.index', [
            'consultations' => $consultations,
            'archived' => $archived,
            'statuses' => Consultation::STATUSES,
            'counts' => Consultation::query()->when($archived, fn ($q) => $q->onlyTrashed())->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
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
        $request->validate(['confirm_duplicate' => ['nullable', 'boolean']]);
        $files = $request->validate(ConsultationAttachments::rules())['attachments'] ?? [];
        abort_if($files && ! AdminAccess::allows($request->user()->role, 'admin.consultations.attachments.store'), 403);
        $storedPaths = [];

        try {
            $consultation = DB::transaction(function () use ($request, $data, $files, &$storedPaths) {
                ConsultationIntake::lock();
                ConsultationIntake::check([$data], $request->boolean('confirm_duplicate'));
                $consultation = Consultation::create($data + ['status' => 'baru', 'source' => 'whatsapp']);
                $consultation->recordHistory('created', $request->user(), $consultation->admin_notes, to: 'baru');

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
        $request->validate(['file' => ['required', 'file', 'max:2048', 'extensions:csv'], 'confirm_import_duplicates' => ['nullable', 'boolean']]);
        $rows = WhatsAppConsultation::rows($request->file('file')->getRealPath());

        DB::transaction(function () use ($request, $rows) {
            ConsultationIntake::lock();
            ConsultationIntake::check($rows, $request->boolean('confirm_import_duplicates'), errorKey: 'file');
            foreach ($rows as $data) {
                $consultation = Consultation::create($data + ['status' => 'baru', 'source' => 'whatsapp']);
                $consultation->recordHistory('created', $request->user(), $consultation->admin_notes, to: 'baru');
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
            'statuses' => $consultation->nextStatuses($request->user()->role),
            'histories' => $consultation->histories()->latest('id')->paginate(15, ['*'], 'riwayat'),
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

    public function edit(Consultation $consultation): View
    {
        return view('admin.consultations.edit', [
            'consultation' => $consultation,
            'services' => Service::orderBy('title')->get(['id', 'title']),
            'levels' => Consultation::LEVELS,
        ]);
    }

    public function updateIdentity(Request $request, Consultation $consultation): RedirectResponse
    {
        $data = WhatsAppConsultation::validate($request->except('admin_notes'));
        unset($data['admin_notes']);
        $request->validate(['confirm_duplicate' => ['nullable', 'boolean']]);

        DB::transaction(function () use ($request, $consultation, $data) {
            ConsultationIntake::lock();
            $client = Consultation::lockForUpdate()->findOrFail($consultation->id);
            if ($client->whatsapp_normalized !== $data['whatsapp']) {
                ConsultationIntake::check([$data], $request->boolean('confirm_duplicate'), $client->id);
            }
            $client->fill($data);
            if ($client->isDirty()) {
                $changed = array_keys($client->getDirty());
                $client->save();
                $client->recordHistory('identity_updated', $request->user(), implode(', ', $changed));
            }
        });

        return redirect()->route('admin.consultations.show', $consultation)->with('status', 'Identitas klien diperbarui.');
    }

    public function update(Request $request, Consultation $consultation): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(Consultation::followUpStatuses($request->user()->role)))],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($request, $consultation, $data) {
            $client = Consultation::lockForUpdate()->findOrFail($consultation->id);
            $target = $data['status'] ?? null;
            if ($target && ! array_key_exists($target, $client->nextStatuses($request->user()->role))) {
                throw ValidationException::withMessages(['status' => 'Perubahan status tidak sesuai urutan atau hak akses. Muat ulang detail klien.']);
            }
            if ($target) {
                $from = $client->status;
                $client->status = $target;
                $client->recordHistory('status_changed', $request->user(), from: $from, to: $target);
            }
            $note = trim((string) ($data['admin_notes'] ?? ''));
            if ($note !== '') {
                $client->admin_notes = $note; // latest note remains available to existing listings/exports
                $client->recordHistory('note_added', $request->user(), $note);
            }
            $client->save();
        });

        return back()->with('status', 'Tindak lanjut disimpan.');
    }

    /** The old DELETE endpoint now archives rather than permanently deleting client records. */
    public function destroy(Request $request, Consultation $consultation): RedirectResponse
    {
        DB::transaction(function () use ($request, $consultation) {
            $client = Consultation::lockForUpdate()->findOrFail($consultation->id);
            $client->recordHistory('archived', $request->user());
            $client->delete();
        });

        return redirect()->route('admin.consultations.index')->with('status', 'Konsultasi diarsipkan.');
    }

    public function restore(Request $request, int $consultation): RedirectResponse
    {
        DB::transaction(function () use ($request, $consultation) {
            ConsultationIntake::lock();
            $client = Consultation::onlyTrashed()->lockForUpdate()->findOrFail($consultation);
            $client->restore();
            $client->recordHistory('restored', $request->user());
        });

        return redirect()->route('admin.consultations.show', $consultation)->with('status', 'Konsultasi dipulihkan.');
    }

    /** Unduh CSV (bisa dibuka di Excel) sesuai filter yang sedang aktif. */
    public function export(Request $request): StreamedResponse
    {
        $rows = $this->filtered($request)->lazy(200);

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

    private function filtered(Request $request, bool $archived = false)
    {
        $search = trim((string) $request->query('q'));
        $status = $request->query('status');

        return Consultation::with('service')
            ->when($archived, fn ($q) => $q->onlyTrashed())
            ->when(array_key_exists((string) $status, Consultation::STATUSES), fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('whatsapp', 'like', "%{$search}%")
                ->when(WhatsAppConsultation::normalizePhone($search), fn ($q, $phone) => $q->orWhere('whatsapp_normalized', $phone))
                ->orWhere('topic', 'like', "%{$search}%")
                ->orWhere('institution', 'like', "%{$search}%")))
            ->latest()->orderByDesc('id');
    }
}
