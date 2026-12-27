<?php

namespace App\Support;

use App\Models\Consultation;
use App\Models\Service;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Shared validation for manual and CSV WhatsApp intake. */
class WhatsAppConsultation
{
    public const CSV_COLUMNS = [
        'nama' => 'name',
        'whatsapp' => 'whatsapp',
        'email' => 'email',
        'jenjang' => 'level',
        'institusi' => 'institution',
        'layanan' => 'service_id',
        'topik' => 'topic',
        'kebutuhan' => 'message',
        'tenggat' => 'deadline',
        'catatan' => 'admin_notes',
    ];

    public const MAX_ROWS = 500;

    public static function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) return null;
        $phone = preg_replace('/[\s().-]+/', '', $phone);
        return preg_match('/^(?:\+?62|0)?(8[0-9]{7,12})$/D', $phone, $matches)
            ? '62'.$matches[1] : null;
    }

    public static function validate(array $input): array
    {
        $data = array_intersect_key($input, array_flip(self::CSV_COLUMNS));
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $value = trim($value);
                $data[$key] = $value === '' ? null : $value;
            }
        }

        if (is_string($data['whatsapp'] ?? null)) {
            $data['whatsapp'] = self::normalizePhone($data['whatsapp']) ?? $data['whatsapp'];
        }

        if (is_string($data['level'] ?? null)) {
            $data['level'] = strtolower($data['level']);
        }

        return Validator::make($data, [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'whatsapp' => ['required', 'string', 'regex:/^628[0-9]{7,12}$/D'],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'level' => ['nullable', Rule::in(array_keys(Consultation::LEVELS))],
            'institution' => ['nullable', 'string', 'max:150'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'topic' => ['nullable', 'string', 'max:200'],
            'message' => ['nullable', 'string', 'max:3000'],
            'deadline' => ['nullable', 'string', 'max:100'],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ], [
            'whatsapp.regex' => 'Gunakan nomor WhatsApp Indonesia yang valid, misalnya 081234567890 atau +6281234567890.',
        ], array_flip(self::CSV_COLUMNS))->validate();
    }

    /** Parse and validate the full file before writing anything to the database. */
    public static function rows(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            self::fail('File CSV tidak dapat dibaca.');
        }

        try {
            $first = fgets($handle);
            if ($first === false) {
                self::fail('File CSV kosong.');
            }
            $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
            $header = null;
            $delimiter = ';';

            foreach ([';', ',', "\t"] as $candidate) {
                $columns = array_map(
                    fn ($column) => strtolower(trim((string) $column)),
                    str_getcsv($first, $candidate, '"', ''),
                );
                if (in_array('nama', $columns, true) && in_array('whatsapp', $columns, true)) {
                    $header = $columns;
                    $delimiter = $candidate;
                    break;
                }
            }
            if ($header === null || count($header) !== count(array_unique($header)) ||
                array_diff($header, array_keys(self::CSV_COLUMNS))) {
                self::fail('Header CSV tidak valid. Unduh template dan gunakan kolom nama serta whatsapp.');
            }

            $services = Service::query()
            ->get(['id', 'slug', 'title']);
            $rows = [];
            $errors = [];
            $record = 1;
            while (($fields = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
                $record++;
                if (!array_filter($fields, fn ($value) => trim((string) $value) !== '')) {
                    continue;
                }
                if (count($rows) + count($errors) >= self::MAX_ROWS) {
                    self::fail('Maksimal '.self::MAX_ROWS.' klien per file CSV.');
                }
                if (count($fields) !== count($header) || !mb_check_encoding($fields, 'UTF-8')) {
                    $errors[] = "Baris data {$record}: jumlah kolom salah atau bukan CSV UTF-8.";
                    continue;
                }
                $row = array_combine($header, $fields);
                $input = [];
                foreach ($row as $column => $value) {
                    $input[self::CSV_COLUMNS[$column]] = $value;
                }
                $serviceValue = trim((string) ($input['service_id'] ?? ''));

                if ($serviceValue !== '') {
                    $normalize = fn ($value) => mb_strtolower(
                        preg_replace('/\s+/u', ' ', trim((string) $value))
                    );

                    $searchValue = $normalize($serviceValue);

                    $matchedServices = $services->filter(
                        fn ($service) =>
                            $normalize($service->slug) === $searchValue ||
                            $normalize($service->title) === $searchValue
                    );

                    if ($matchedServices->count() !== 1) {
                        $errors[] = "Baris data {$record}: layanan '{$serviceValue}' tidak ditemukan atau memiliki kecocokan ganda.";
                        continue;
                    }

                    $input['service_id'] = $matchedServices->first()->id;
                }
                try {
                    $rows[] = self::validate($input);
                } catch (ValidationException $e) {
                    $errors[] = "Baris data {$record}: ".implode(' ', array_merge(...array_values($e->errors())));
                }
            }

            if ($errors !== []) {
                self::fail('Tidak ada data yang diimpor. '.implode(' ', array_slice($errors, 0, 10)).
                    (count($errors) > 10 ? ' ('.count($errors).' baris bermasalah.)' : ''));
            }
            if ($rows === []) {
                self::fail('Tidak ada klien dalam file CSV.');
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
