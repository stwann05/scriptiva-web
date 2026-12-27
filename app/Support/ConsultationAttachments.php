<?php

namespace App\Support;

use App\Models\Consultation;
use App\Models\ConsultationAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ConsultationAttachments
{
    public const DISK = 'local';

    public const MAX_FILES = 10;

    public const MAX_KILOBYTES = 10240;

    public static function rules(): array
    {
        return [
            'attachments' => ['nullable', 'array', 'max:'.self::MAX_FILES],
            'attachments.*' => [
                'required', 'file', 'extensions:docx,xlsx,pdf',
                'mimes:docx,xlsx,pdf', 'max:'.self::MAX_KILOBYTES,
            ],
        ];
    }

    /** Record each successfully stored path so the caller can clean up if the DB transaction fails. */
    public static function save(Consultation $consultation, UploadedFile $file, array &$storedPaths): ConsultationAttachment
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $filename = Str::uuid().'.'.$extension;
        $path = 'consultation-attachments/'.$consultation->id.'/'.$filename;

        // Register the generated path even if writing fails partway through.
        $storedPaths[] = $path;
        $saved = $file->storeAs('consultation-attachments/'.$consultation->id, $filename, self::DISK);
        if ($saved === false) {
            throw ValidationException::withMessages(['attachments' => 'Dokumen gagal disimpan. Silakan coba lagi.']);
        }

        $original = preg_replace('/[[:cntrl:]]/u', '_', $file->getClientOriginalName());
        $original = trim(str_replace(['/', chr(92)], '_', (string) $original));
        $basename = pathinfo($original, PATHINFO_FILENAME);
        $originalName = mb_substr($basename ?: 'dokumen', 0, 240).'.'.$extension;

        return $consultation->attachments()->create([
            'original_name' => $originalName,
            'path' => $path,
            'size' => $file->getSize(),
        ]);
    }

    public static function cleanup(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        try {
            if (!Storage::disk(self::DISK)->delete($paths)) {
                logger()->warning('Pembersihan lampiran konsultasi belum tuntas.', ['count' => count($paths)]);
            }
        } catch (\Throwable $exception) {
            report($exception);
        }
    }
}
