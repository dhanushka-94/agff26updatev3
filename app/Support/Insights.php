<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Insights
{
    public static function payload(): array
    {
        $totalContacts = (int) DB::table('contacts')->count();
        $totalImports = (int) DB::table('imported_data')->count();
        $totalRecordsImported = (int) DB::table('imported_data')->sum('records_imported');

        $refCounts = [];
        $totalReferenceItems = 0;
        foreach (ReferenceCatalog::tables() as $table => $meta) {
            $count = (int) DB::table($table)->count();
            $refCounts[$table] = ['label' => $meta['label'], 'count' => $count];
            $totalReferenceItems += $count;
        }

        $email = DB::selectOne("SELECT
            SUM(CASE WHEN personalEmail IS NOT NULL AND TRIM(personalEmail) <> '' THEN 1 ELSE 0 END) AS personal_filled,
            SUM(CASE WHEN officialEmail IS NOT NULL AND TRIM(officialEmail) <> '' THEN 1 ELSE 0 END) AS official_filled,
            SUM(CASE WHEN (personalEmail IS NULL OR TRIM(personalEmail) = '') AND (officialEmail IS NULL OR TRIM(officialEmail) = '') THEN 1 ELSE 0 END) AS no_email,
            SUM(CASE WHEN (personalEmail IS NOT NULL AND TRIM(personalEmail) <> '') OR (officialEmail IS NOT NULL AND TRIM(officialEmail) <> '') THEN 1 ELSE 0 END) AS any_email
            FROM contacts");

        $phone = DB::selectOne("SELECT
            SUM(CASE WHEN mobileNo1 IS NOT NULL AND TRIM(mobileNo1) <> '' THEN 1 ELSE 0 END) AS mobile1,
            SUM(CASE WHEN mobileNo2 IS NOT NULL AND TRIM(mobileNo2) <> '' THEN 1 ELSE 0 END) AS mobile2,
            SUM(CASE WHEN whatsAppNo IS NOT NULL AND TRIM(whatsAppNo) <> '' THEN 1 ELSE 0 END) AS whatsapp,
            SUM(CASE WHEN officeNo1 IS NOT NULL AND TRIM(officeNo1) <> '' THEN 1 ELSE 0 END) AS office1,
            SUM(CASE WHEN (mobileNo1 IS NULL OR TRIM(mobileNo1) = '') AND (mobileNo2 IS NULL OR TRIM(mobileNo2) = '') AND (whatsAppNo IS NULL OR TRIM(whatsAppNo) = '') THEN 1 ELSE 0 END) AS no_phone
            FROM contacts");

        $withDesignation = (int) DB::table('contacts')->whereNotNull('designation_id')->count();
        $withInstitute = (int) DB::table('contacts')->whereNotNull('institute_id')->count();
        $withDepartment = (int) DB::table('contacts')->whereNotNull('department_id')->count();

        return [
            'generated_at' => now()->toIso8601String(),
            'totals' => [
                'contacts' => $totalContacts,
                'imports' => $totalImports,
                'records_imported' => $totalRecordsImported,
                'reference_items' => $totalReferenceItems,
                'reference_tables' => count($refCounts),
            ],
            'ref_counts' => $refCounts,
            'email' => [
                'personal_filled' => (int) ($email->personal_filled ?? 0),
                'official_filled' => (int) ($email->official_filled ?? 0),
                'any_email' => (int) ($email->any_email ?? 0),
                'no_email' => (int) ($email->no_email ?? 0),
            ],
            'phone' => [
                'mobile1' => (int) ($phone->mobile1 ?? 0),
                'mobile2' => (int) ($phone->mobile2 ?? 0),
                'whatsapp' => (int) ($phone->whatsapp ?? 0),
                'office1' => (int) ($phone->office1 ?? 0),
                'no_phone' => (int) ($phone->no_phone ?? 0),
            ],
            'completeness' => [
                'with_designation' => $withDesignation,
                'with_institute' => $withInstitute,
                'with_department' => $withDepartment,
                'without_designation' => max(0, $totalContacts - $withDesignation),
                'without_institute' => max(0, $totalContacts - $withInstitute),
                'without_department' => max(0, $totalContacts - $withDepartment),
            ],
            'charts' => [
                'by_institute' => self::pairs("SELECT COALESCE(i.name, 'Unassigned') AS label, COUNT(*) AS value FROM contacts c LEFT JOIN institutes i ON c.institute_id = i.id GROUP BY i.id, i.name ORDER BY value DESC LIMIT 10"),
                'by_designation' => self::pairs("SELECT COALESCE(d.name, 'Unassigned') AS label, COUNT(*) AS value FROM contacts c LEFT JOIN designations d ON c.designation_id = d.id GROUP BY d.id, d.name ORDER BY value DESC LIMIT 10"),
                'by_department' => self::pairs("SELECT COALESCE(dp.name, 'Unassigned') AS label, COUNT(*) AS value FROM contacts c LEFT JOIN departments dp ON c.department_id = dp.id GROUP BY dp.id, dp.name ORDER BY value DESC LIMIT 10"),
                'by_type' => self::pairs("SELECT COALESCE(ct.name, 'Unassigned') AS label, COUNT(*) AS value FROM contacts c LEFT JOIN contact_types ct ON c.contact_type_id = ct.id GROUP BY ct.id, ct.name ORDER BY value DESC"),
                'by_status' => self::pairs("SELECT COALESCE(cs.name, 'Unassigned') AS label, COUNT(*) AS value FROM contacts c LEFT JOIN contact_statuses cs ON c.contact_status_id = cs.id GROUP BY cs.id, cs.name ORDER BY value DESC"),
                'import_sessions' => self::pairs("SELECT DATE_FORMAT(import_date, '%Y-%m') AS label, COUNT(*) AS value FROM imported_data GROUP BY DATE_FORMAT(import_date, '%Y-%m') ORDER BY label ASC"),
                'import_records' => self::pairs("SELECT DATE_FORMAT(import_date, '%Y-%m') AS label, COALESCE(SUM(records_imported), 0) AS value FROM imported_data GROUP BY DATE_FORMAT(import_date, '%Y-%m') ORDER BY label ASC"),
                'ref_bars' => [
                    'labels' => array_values(array_map(fn ($r) => $r['label'], $refCounts)),
                    'values' => array_values(array_map(fn ($r) => $r['count'], $refCounts)),
                ],
            ],
            'recent_imports' => DB::table('imported_data')->orderByDesc('import_date')->orderByDesc('id')->limit(8)->get(),
        ];
    }

    private static function pairs(string $sql): array
    {
        $labels = [];
        $values = [];
        foreach (DB::select($sql) as $row) {
            $label = trim((string) ($row->label ?? ''));
            $labels[] = $label !== '' ? $label : 'Unassigned';
            $values[] = (int) ($row->value ?? 0);
        }
        return ['labels' => $labels, 'values' => $values];
    }
}
