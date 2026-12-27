<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\ConsultationAttachment;
use App\Support\ConsultationAttachments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConsultationAttachmentController extends Controller
{
    public function store(Request $request, Consultation $consultation): RedirectResponse
    {
        $rules = ConsultationAttachments::rules();
        $rules['attachments'][0] = 'required';
        $files = $request->validate($rules)['attachments'];
        $paths = [];
        try {
            DB::transaction(function () use ($request, $consultation, $files, &$paths) {
                $client = Consultation::lockForUpdate()->findOrFail($consultation->id);
                if ($client->attachments()->count() + count($files) > ConsultationAttachments::MAX_FILES) {
                    throw ValidationException::withMessages(['attachments' => 'Maksimal 10 dokumen per klien.']);
                }
                foreach ($files as $file) {
                    ConsultationAttachments::save($client, $file, $paths);
                }
                $client->recordHistory('attachments_added', $request->user(), count($files).' dokumen');
            });
        } catch (\Throwable $e) {
            ConsultationAttachments::cleanup($paths);
            throw $e;
        }
        return back()->with('status', 'Dokumen ditambahkan.');
    }

    public function update(Request $request, Consultation $consultation, ConsultationAttachment $attachment): RedirectResponse
    {
        abort_unless((int) $attachment->consultation_id === (int) $consultation->id, 404);
        $data = $request->validate([
            'attachment' => ConsultationAttachments::rules()['attachments.*'],
        ]);
        $paths = [];
        try {
            $oldPath = DB::transaction(function () use ($request, $consultation, $attachment, $data, &$paths) {
                $client = Consultation::lockForUpdate()->findOrFail($consultation->id);
                $old = $client->attachments()->lockForUpdate()->findOrFail($attachment->id);
                $path = $old->path;
                // Save a temporary new DB record, then preserve the original attachment ID.
                $new = ConsultationAttachments::save($client, $data['attachment'], $paths);
                $attrs = $new->only(['path', 'original_name', 'size']);
                $new->delete();
                $old->update($attrs);
                $client->recordHistory('attachment_replaced', $request->user(), $old->original_name);
                return $path;
            });
        } catch (\Throwable $e) {
            ConsultationAttachments::cleanup($paths);
            throw $e;
        }
        ConsultationAttachments::cleanup([$oldPath]);
        return back()->with('status', 'Dokumen diganti.');
    }

    public function destroy(Request $request, Consultation $consultation, ConsultationAttachment $attachment): RedirectResponse
    {
        abort_unless((int) $attachment->consultation_id === (int) $consultation->id, 404);
        $path = DB::transaction(function () use ($request, $consultation, $attachment) {
            $client = Consultation::lockForUpdate()->findOrFail($consultation->id);
            $file = $client->attachments()->lockForUpdate()->findOrFail($attachment->id);
            $path = $file->path;
            $client->recordHistory('attachment_removed', $request->user(), $file->original_name);
            $file->delete();
            return $path;
        });
        ConsultationAttachments::cleanup([$path]);
        return back()->with('status', 'Dokumen dihapus.');
    }
}
