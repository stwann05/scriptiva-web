<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ConsultationController extends Controller
{
    public function index(Request $request): View
    {
        $consultations = $this->filtered($request)->paginate(20)->withQueryString();

        return view('admin.consultations.index', [
            'consultations' => $consultations,
            'statuses' => Consultation::STATUSES,
            'counts' => Consultation::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(Consultation $consultation): View
    {
        return view('admin.consultations.show', [
            'consultation' => $consultation->load('service'),
            'statuses' => Consultation::STATUSES,
        ]);
    }

    public function update(Request $request, Consultation $consultation): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Consultation::STATUSES))],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $consultation->update($data);

        return back()->with('status', 'Konsultasi diperbarui.');
    }

    public function destroy(Consultation $consultation): RedirectResponse
    {
        $consultation->delete();

        return redirect()->route('admin.consultations.index')->with('status', 'Konsultasi dihapus.');
    }

    /** Unduh CSV (bisa dibuka di Excel) sesuai filter yang sedang aktif. */
    public function export(Request $request): StreamedResponse
    {
        $rows = $this->filtered($request)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['Tanggal', 'Nama', 'Email', 'WhatsApp', 'Jenjang', 'Layanan', 'Institusi', 'Topik', 'Tenggat', 'Kebutuhan', 'Status', 'Catatan'], ';');
            foreach ($rows as $c) {
                fputcsv($out, [
                    $c->created_at->format('Y-m-d H:i'), $c->name, $c->email, $c->whatsapp,
                    Consultation::LEVELS[$c->level] ?? $c->level, $c->service?->title, $c->institution,
                    $c->topic, $c->deadline, $c->message, Consultation::STATUSES[$c->status] ?? $c->status, $c->admin_notes,
                ], ';');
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
