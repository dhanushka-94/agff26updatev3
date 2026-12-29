<?php

namespace App\Support;

use App\Models\Contact;

class ContactApiSerializer
{
    public static function one(Contact $contact): array
    {
        return [
            'id' => (int) $contact->id,
            'fullName' => $contact->fullName,
            'title' => self::ref($contact->title_id, $contact->titleRef?->display_index, $contact->titleRef?->name),
            'designation' => self::ref($contact->designation_id, $contact->designationRef?->display_index, $contact->designationRef?->name),
            'department' => self::ref($contact->department_id, $contact->departmentRef?->display_index, $contact->departmentRef?->name),
            'institute' => self::ref($contact->institute_id, $contact->instituteRef?->display_index, $contact->instituteRef?->name),
            'regional_station' => self::ref($contact->regional_station_id, $contact->regionalStation?->display_index, $contact->regionalStation?->name),
            'regional_sub_station' => $contact->regional_sub_station,
            'unit' => self::ref($contact->unit_id, $contact->unitRef?->display_index, $contact->unitRef?->name),
            'contact_type' => self::ref($contact->contact_type_id, $contact->contactTypeRef?->display_index, $contact->contactTypeRef?->name),
            'contact_status' => self::ref($contact->contact_status_id, $contact->contactStatusRef?->display_index, $contact->contactStatusRef?->name),
            'contact_info' => [
                'mobile' => [
                    'primary' => $contact->mobileNo1,
                    'secondary' => $contact->mobileNo2,
                    'whatsapp' => $contact->whatsAppNo,
                ],
                'office' => [
                    'primary' => $contact->officeNo1,
                    'secondary' => $contact->officeNo2,
                ],
                'fax' => [
                    'primary' => $contact->faxNo1,
                    'secondary' => $contact->faxNo2,
                ],
                'email' => [
                    'personal' => $contact->personalEmail,
                    'official' => $contact->officialEmail,
                ],
            ],
            'address' => $contact->address,
            'description' => $contact->description,
            'created_at' => optional($contact->created_at)->format('Y-m-d H:i:s') ?? (string) $contact->created_at,
        ];
    }

    private static function ref(mixed $id, mixed $displayId, mixed $name): array
    {
        return [
            'id' => ApiResponse::intOrNull($id),
            'display_id' => ApiResponse::intOrNull($displayId),
            'name' => $name,
        ];
    }
}
