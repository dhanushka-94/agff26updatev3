<?php

namespace App\Support;

use App\Models\Contact;
use App\Models\ImportedData;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelImport
{
    public static function sampleDownload(): StreamedResponse
    {
        $headers = [
            'title', 'fullName', 'designation', 'department', 'institute', 'regional/sub-station', 'unit',
            'mobileNo1', 'mobileNo2', 'whatsAppNo', 'officeNo1', 'officeNo2', 'faxNo1', 'faxNo2',
            'personalEmail', 'officialEmail', 'address', 'description', 'contactType', 'contactStatus',
        ];
        $rows = [
            ['Mr.', 'Kamal Perera', 'Agriculture Instructor', 'Extension', 'Department of Agriculture', 'Gannoruwa', 'Administrative', '+94771234567', '', '+94771234567', '+94112345678', '', '', '', 'kamal.perera@example.com', 'kamal.perera@doa.gov.lk', 'No. 1, Sample Road, Peradeniya', 'Sample row — replace with real data', 'Staff', 'On Duty'],
            ['Ms.', 'Nimali Silva', 'Research Officer', 'Research', 'HORDI', 'Gannoruwa', '1920 Call Centre', '+94769876543', '+94771112233', '+94769876543', '', '', '', '', 'nimali.silva@example.com', 'nimali.silva@doa.gov.lk', 'HORDI, Gannoruwa', 'Second sample contact', 'Staff', 'On Duty'],
        ];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        foreach ($headers as $i => $header) {
            $sheet->setCellValue([$i + 1, 1], $header);
        }
        foreach ($rows as $r => $row) {
            foreach ($row as $c => $value) {
                $sheet->setCellValueExplicit([$c + 1, $r + 2], (string) $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'agri-staff-import-sample.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public static function import(string $path, string $originalName): array
    {
        $spreadsheet = IOFactory::load($path);
        $worksheet = $spreadsheet->getActiveSheet();
        $highestRow = $worksheet->getHighestRow();
        $highestColumnIndex = Coordinate::columnIndexFromString($worksheet->getHighestColumn());

        $headers = [];
        for ($col = 1; $col <= $highestColumnIndex; $col++) {
            $headers[] = $worksheet->getCell([$col, 1])->getValue();
        }

        $expectedFields = [
            'title', 'fullName', 'designation', 'department',
            'institute', 'regional/sub-station', 'regionalsubstation', 'regional', 'station', 'unit',
            'mobileNo1', 'mobileNo2', 'whatsAppNo', 'officeNo1', 'officeNo2', 'faxNo1', 'faxNo2',
            'personalEmail', 'officialEmail', 'address', 'description', 'contactType', 'contactStatus',
        ];

        $columnMapping = [];
        foreach ($headers as $index => $header) {
            $cleanHeader = strtolower(trim(str_replace([' ', '-', '/', '_'], '', (string) $header)));
            foreach ($expectedFields as $field) {
                $cleanField = strtolower(str_replace(['-', '/', '_', ' '], '', $field));
                if ($cleanHeader === $cleanField) {
                    $columnMapping[$index] = in_array($field, ['regional/sub-station', 'regionalsubstation', 'regional', 'station'], true)
                        ? 'regional_sub_station'
                        : $field;
                    break;
                }
            }
        }

        $safeBase = preg_replace('/[^A-Za-z0-9._-]+/', '_', pathinfo($originalName, PATHINFO_FILENAME));
        $safeBase = trim((string) $safeBase, '._-') ?: 'import';
        $filename = $safeBase.'_'.date('Ymd_His').'.'.strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        $batch = ImportedData::query()->create([
            'file_name' => $filename,
            'records_imported' => 0,
        ]);

        $imported = 0;
        $skipped = 0;
        $cleaned = 0;
        for ($row = 2; $row <= $highestRow; $row++) {
            $isEmpty = true;
            for ($col = 1; $col <= $highestColumnIndex; $col++) {
                $cellValue = $worksheet->getCell([$col, $row])->getValue();
                if ($cellValue !== null && $cellValue !== '') {
                    $isEmpty = false;
                    break;
                }
            }
            if ($isEmpty) {
                continue;
            }

            $contactData = [
                'title' => '', 'fullName' => '', 'designation' => '', 'department' => '',
                'institute' => '', 'regional_sub_station' => '', 'unit' => '',
                'mobileNo1' => '', 'mobileNo2' => '', 'whatsAppNo' => '',
                'officeNo1' => '', 'officeNo2' => '', 'faxNo1' => '', 'faxNo2' => '',
                'personalEmail' => '', 'officialEmail' => '', 'address' => '', 'description' => '',
                'contactType' => '', 'contactStatus' => '',
            ];

            for ($col = 1; $col <= $highestColumnIndex; $col++) {
                $colIndex = $col - 1;
                if (isset($columnMapping[$colIndex])) {
                    $contactData[$columnMapping[$colIndex]] = trim((string) $worksheet->getCell([$col, $row])->getFormattedValue());
                }
            }

            if ($contactData['fullName'] === '' || mb_strlen($contactData['fullName']) < 2) {
                $skipped++;
                continue;
            }
            $contactData['fullName'] = mb_substr($contactData['fullName'], 0, 255);

            foreach (config('agristaff.phone_fields') as $field) {
                $raw = $contactData[$field];
                $contactData[$field] = Phone::normalize($raw);
                if ($raw !== '' && !Phone::isValid($contactData[$field])) {
                    $contactData[$field] = '';
                    $cleaned++;
                }
            }
            foreach (['personalEmail', 'officialEmail'] as $emailField) {
                if ($contactData[$emailField] !== '' && !filter_var($contactData[$emailField], FILTER_VALIDATE_EMAIL)) {
                    $contactData[$emailField] = '';
                    $cleaned++;
                }
            }

            $unitId = ReferenceCatalog::getOrCreate('units', $contactData['unit']);
            Contact::query()->create([
                'import_id' => $batch->id,
                'display_index' => DisplayOrder::nextForContact($unitId),
                'title' => $contactData['title'],
                'fullName' => $contactData['fullName'],
                'designation' => $contactData['designation'],
                'department' => $contactData['department'],
                'institute' => $contactData['institute'],
                'regional_sub_station' => $contactData['regional_sub_station'],
                'unit' => $contactData['unit'],
                'mobileNo1' => $contactData['mobileNo1'],
                'mobileNo2' => $contactData['mobileNo2'],
                'whatsAppNo' => $contactData['whatsAppNo'],
                'officeNo1' => $contactData['officeNo1'],
                'officeNo2' => $contactData['officeNo2'],
                'faxNo1' => $contactData['faxNo1'],
                'faxNo2' => $contactData['faxNo2'],
                'personalEmail' => $contactData['personalEmail'],
                'officialEmail' => $contactData['officialEmail'],
                'address' => $contactData['address'],
                'description' => $contactData['description'],
                'contactType' => $contactData['contactType'],
                'contactStatus' => $contactData['contactStatus'],
                'title_id' => ReferenceCatalog::getOrCreate('titles', $contactData['title']),
                'designation_id' => ReferenceCatalog::getOrCreate('designations', $contactData['designation']),
                'department_id' => ReferenceCatalog::getOrCreate('departments', $contactData['department']),
                'institute_id' => ReferenceCatalog::getOrCreate('institutes', $contactData['institute']),
                'regional_station_id' => ReferenceCatalog::getOrCreate('regional_stations', $contactData['regional_sub_station']),
                'unit_id' => $unitId,
                'contact_type_id' => ReferenceCatalog::getOrCreate('contact_types', $contactData['contactType']),
                'contact_status_id' => ReferenceCatalog::getOrCreate('contact_statuses', $contactData['contactStatus']),
            ]);
            $imported++;
        }

        $batch->records_imported = $imported;
        $batch->save();

        return ['batch' => $batch, 'imported' => $imported, 'skipped' => $skipped, 'cleaned' => $cleaned, 'file_name' => $filename];
    }
}
