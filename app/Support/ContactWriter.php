<?php

namespace App\Support;

use App\Models\Contact;
use Illuminate\Support\Facades\DB;

class ContactWriter
{
    public static function payloadFromInput(array $input, ?int $importId = null): array
    {
        $titleId = ApiResponse::intOrNull($input['title_id'] ?? null);
        $designationId = ApiResponse::intOrNull($input['designation_id'] ?? null);
        $departmentId = ApiResponse::intOrNull($input['department_id'] ?? null);
        $instituteId = ApiResponse::intOrNull($input['institute_id'] ?? null);
        $stationId = ApiResponse::intOrNull($input['regional_station_id'] ?? null);
        $unitId = ApiResponse::intOrNull($input['unit_id'] ?? null);
        $typeId = ApiResponse::intOrNull($input['contact_type_id'] ?? null);
        $statusId = ApiResponse::intOrNull($input['contact_status_id'] ?? null);

        $phones = [];
        foreach (config('agristaff.phone_fields') as $field) {
            $phones[$field] = Phone::normalize($input[$field] ?? '');
        }

        return array_merge($phones, [
            'import_id' => $importId,
            'fullName' => trim((string) ($input['fullName'] ?? '')),
            'title_id' => $titleId,
            'designation_id' => $designationId,
            'department_id' => $departmentId,
            'institute_id' => $instituteId,
            'regional_station_id' => $stationId,
            'unit_id' => $unitId,
            'contact_type_id' => $typeId,
            'contact_status_id' => $statusId,
            'title' => ReferenceCatalog::nameFor('titles', $titleId),
            'designation' => ReferenceCatalog::nameFor('designations', $designationId),
            'department' => ReferenceCatalog::nameFor('departments', $departmentId),
            'institute' => ReferenceCatalog::nameFor('institutes', $instituteId),
            'regional_sub_station' => ReferenceCatalog::nameFor('regional_stations', $stationId),
            'unit' => ReferenceCatalog::nameFor('units', $unitId),
            'contactType' => ReferenceCatalog::nameFor('contact_types', $typeId),
            'contactStatus' => ReferenceCatalog::nameFor('contact_statuses', $statusId),
            'personalEmail' => trim((string) ($input['personalEmail'] ?? '')),
            'officialEmail' => trim((string) ($input['officialEmail'] ?? '')),
            'address' => trim((string) ($input['address'] ?? '')),
            'description' => trim((string) ($input['description'] ?? '')),
        ]);
    }

    public static function validate(array $input): array
    {
        $errors = [];
        $fullName = trim((string) ($input['fullName'] ?? ''));
        if ($fullName === '') {
            $errors['fullName'] = 'Full Name is required.';
        } elseif (mb_strlen($fullName) < 2) {
            $errors['fullName'] = 'Full Name must be at least 2 characters.';
        } elseif (mb_strlen($fullName) > 255) {
            $errors['fullName'] = 'Full Name cannot exceed 255 characters.';
        }

        foreach (['personalEmail', 'officialEmail'] as $emailField) {
            $email = trim((string) ($input[$emailField] ?? ''));
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[$emailField] = 'Invalid email format.';
            } elseif (mb_strlen($email) > 255) {
                $errors[$emailField] = 'Email cannot exceed 255 characters.';
            }
        }

        foreach (config('agristaff.phone_fields') as $field) {
            $normalized = Phone::normalize($input[$field] ?? '');
            if (!Phone::isValid($normalized)) {
                $errors[$field] = Phone::message($normalized) ?: 'Enter a valid number: +94XXXXXXXXX (9 digits).';
            }
        }

        if (mb_strlen(trim((string) ($input['address'] ?? ''))) > 5000) {
            $errors['address'] = 'Address is too long.';
        }
        if (mb_strlen(trim((string) ($input['description'] ?? ''))) > 5000) {
            $errors['description'] = 'Description is too long.';
        }

        $fkMap = [
            'title_id' => 'titles',
            'designation_id' => 'designations',
            'department_id' => 'departments',
            'institute_id' => 'institutes',
            'regional_station_id' => 'regional_stations',
            'unit_id' => 'units',
            'contact_type_id' => 'contact_types',
            'contact_status_id' => 'contact_statuses',
        ];
        foreach ($fkMap as $field => $table) {
            $id = ApiResponse::intOrNull($input[$field] ?? null);
            if ($id && !DB::table($table)->where('id', $id)->exists()) {
                $errors[$field] = 'Selected '.str_replace('_', ' ', $table).' value is invalid.';
            }
        }

        return $errors;
    }

    public static function create(array $input, ?int $importId = null): Contact
    {
        $payload = self::payloadFromInput($input, $importId);
        $payload['display_index'] = DisplayOrder::nextForContact($payload['unit_id']);
        return Contact::query()->create($payload);
    }

    public static function update(Contact $contact, array $input): Contact
    {
        $payload = self::payloadFromInput($input, $contact->import_id);
        unset($payload['import_id']);
        $contact->fill($payload);
        $contact->save();
        return $contact;
    }
}
